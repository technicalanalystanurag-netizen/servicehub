<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminOperatorController extends Controller
{
    private const ASSIGNMENT_ACTIVE_STATUSES = ['pending', 'accepted', 'in_progress', 'needs_info'];

    public function __construct(protected AuditLogger $audit) {}

    public function index(): View
    {
        $operators = Operator::latest()->paginate(15)->withQueryString();

        return view('admin.operators.index', compact('operators'));
    }

    public function pending(): View
    {
        $pending = Operator::pending()->latest()->paginate(15)->withQueryString();

        return view('admin.operators.pending', compact('pending'));
    }

    public function approve(Request $request, Operator $operator): RedirectResponse
    {
        $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $operator): void {
            $fresh = Operator::whereKey($operator->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->is_approved) {
                throw ValidationException::withMessages([
                    'operator' => 'This operator is already approved.',
                ]);
            }

            $fresh->update([
                'is_approved' => true,
                'is_active' => true,
                'approved_at' => now(),
                'approved_by' => auth()->id(),
                'approval_notes' => $request->input('approval_notes'),
            ]);

            $this->audit->log(
                'operator.approved',
                $fresh,
                "Operator {$fresh->name} approved.",
                ['notes' => $request->input('approval_notes')]
            );
        });

        return back()->with('success', 'Operator '.$operator->name.' approved successfully.');
    }

    public function reject(Request $request, Operator $operator): RedirectResponse
    {
        $request->validate([
            'approval_notes' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $operator): void {
            $fresh = Operator::whereKey($operator->getKey())->lockForUpdate()->firstOrFail();

            if (! $fresh->is_approved && ! $fresh->is_active && $fresh->approved_at !== null) {
                throw ValidationException::withMessages([
                    'operator' => 'This operator has already been rejected.',
                ]);
            }

            $fresh->update([
                'is_approved' => false,
                'is_active' => false,
                'approved_at' => now(),
                'approved_by' => auth()->id(),
                'approval_notes' => $request->input('approval_notes'),
            ]);

            $this->audit->log(
                'operator.rejected',
                $fresh,
                "Operator {$fresh->name} rejected.",
                ['reason' => $request->input('approval_notes')]
            );
        });

        return back()->with('success', 'Operator application rejected.');
    }

    public function toggleActive(Request $request, Operator $operator): RedirectResponse
    {
        DB::transaction(function () use ($operator): void {
            $fresh = Operator::whereKey($operator->getKey())->lockForUpdate()->firstOrFail();

            if (! $fresh->is_approved) {
                throw ValidationException::withMessages([
                    'operator' => 'Only approved operators can be activated.',
                ]);
            }

            $newState = ! $fresh->is_active;
            $fresh->update(['is_active' => $newState]);

            $this->audit->log(
                $newState ? 'operator.reactivated' : 'operator.suspended',
                $fresh,
                "Operator {$fresh->name} ".($newState ? 'reactivated' : 'suspended').'.'
            );
        });

        return back()->with('success', 'Operator status updated.');
    }

    // Task assignment - admin assigns booking to operator
    public function assignTask(Request $request, Booking $booking): RedirectResponse
    {
        $request->validate([
            'operator_id' => ['required', 'exists:operators,id', function ($attribute, $value, $fail) {
                $operator = Operator::find($value);
                if ($operator && ! $operator->is_approved) {
                    $fail('The operator is not approved.');
                }
            }],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $operator = Operator::approved()->findOrFail($request->input('operator_id'));

        DB::transaction(function () use ($booking, $operator, $request): void {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($fresh->status, ['completed', 'rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'operator_id' => 'Archived bookings cannot be reassigned.',
                ]);
            }

            $existing = OperatorBooking::where('booking_id', $fresh->id)
                ->where('operator_id', $operator->id)
                ->first();

            if ($existing && in_array($existing->status, self::ASSIGNMENT_ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'operator_id' => 'This operator already has an active assignment for this booking.',
                ]);
            }

            // Close other active assignments without deleting their history.
            OperatorBooking::where('booking_id', $fresh->id)
                ->where('operator_id', '!=', $operator->id)
                ->whereIn('status', self::ASSIGNMENT_ACTIVE_STATUSES)
                ->update(['status' => 'rejected', 'completed_at' => now()]);

            $remarks = $request->input('notes');

            if ($existing) {
                $existing->update([
                    'status' => 'accepted',
                    'operator_remarks' => $remarks ?: $existing->operator_remarks,
                    'accepted_at' => $existing->accepted_at ?? now(),
                    'completed_at' => null,
                ]);
            } else {
                OperatorBooking::create([
                    'booking_id' => $fresh->id,
                    'operator_id' => $operator->id,
                    'status' => 'accepted',
                    'operator_remarks' => $remarks,
                    'accepted_at' => now(),
                ]);
            }

            $fresh->update([
                'status' => 'approved',
                'admin_notes' => $remarks ?: $fresh->admin_notes,
            ]);

            $this->audit->log(
                'booking.assigned',
                $fresh,
                "Booking {$fresh->tracking_code} assigned to operator {$operator->name}.",
                [
                    'operator_id' => $operator->id,
                    'operator' => $operator->name,
                    'notes' => $remarks,
                ]
            );
        });

        return back()->with('success', 'Task assigned to '.$operator->name.'.');
    }

    // Admin view all bookings with assignment
    public function bookings(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('q');

        $bookings = Booking::with(['service', 'user', 'operatorAssignments.operator'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('tracking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhereHas('service', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $operators = Operator::approved()->get();

        return view('admin.bookings.index', compact('bookings', 'operators', 'status', 'search') + [
            'statuses' => ['pending', 'approved', 'in_progress', 'completion_review', 'rejected', 'completed', 'cancelled'],
        ]);
    }

    // Document inspection
    public function inspectDocument(BookingDocument $document): View
    {
        $document->load('booking.service', 'booking.user');

        return view('admin.operators.document-inspect', compact('document'));
    }

    public function verifyDocument(Request $request, BookingDocument $document): RedirectResponse
    {
        $request->validate([
            'is_verified' => ['required', 'boolean'],
            'verification_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $document->update([
            'is_verified' => $request->boolean('is_verified'),
            'verification_note' => $request->input('verification_note'),
        ]);

        $this->audit->log(
            $request->boolean('is_verified') ? 'document.verified' : 'document.rejected',
            $document,
            ($request->boolean('is_verified') ? 'Document verified' : 'Document rejected').' for booking '.($document->booking?->tracking_code ?? '#'.$document->booking_id).'.',
            [
                'document_type' => $document->document_type ?? $document->type ?? null,
                'note' => $request->input('verification_note'),
            ]
        );

        return back()->with('success', 'Document verification updated.');
    }
}

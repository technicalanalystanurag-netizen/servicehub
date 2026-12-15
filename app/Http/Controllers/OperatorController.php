<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\DocumentReplacement;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Services\BookingAttachmentService;
use App\Services\BookingNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperatorController extends Controller
{
    public function __construct(
        protected BookingNotificationService $notificationService,
        protected BookingAttachmentService $attachmentService,
    ) {}

    // Show login form
    public function login(): View
    {
        return view('operator.auth.login');
    }

    // Handle login
    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $operator = Operator::where('email', $credentials['email'])->first();

        if (! $operator || ! Hash::check($credentials['password'], $operator->password)) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
        }

        if (! $operator->is_approved) {
            return back()->withErrors(['email' => 'Your account is pending admin approval.'])->withInput();
        }

        if (! $operator->is_active) {
            return back()->withErrors(['email' => 'Your account is deactivated.'])->withInput();
        }

        Session::put('operator_id', $operator->id);
        Session::put('operator_name', $operator->name);

        return redirect()->route('operator.dashboard')->with('success', 'Welcome back, '.$operator->name);
    }

    // Show registration page
    public function register(): View
    {
        return view('operator.auth.register');
    }

    // Handle registration
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:operators,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_number' => ['required', 'string', 'max:20'],
            'specialization' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        Operator::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'whatsapp_number' => $validated['whatsapp_number'],
            'specialization' => $validated['specialization'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'is_approved' => false,
        ]);

        return redirect()->route('operator.login')
            ->with('success', 'Registration submitted. Please wait for admin approval.');
    }

    // Operator dashboard
    public function dashboard(Request $request): View|RedirectResponse
    {
        $operator = $this->currentOperator($request);
        $operatorId = $operator->id;

        $stats = [
            'assigned' => OperatorBooking::where('operator_id', $operatorId)->where('status', 'accepted')->count(),
            'in_progress' => OperatorBooking::where('operator_id', $operatorId)->where('status', 'in_progress')->count(),
            'pending' => OperatorBooking::where('operator_id', $operatorId)->where('status', 'needs_info')->count(),
            'completed_today' => OperatorBooking::where('operator_id', $operatorId)->where('status', 'completed')->whereDate('completed_at', today())->count(),
        ];

        $recentTasks = OperatorBooking::with('booking.service', 'booking.user')
            ->where('operator_id', $operatorId)
            ->latest()
            ->limit(10)
            ->get();

        // Pending document replacements for this operator to review. The queue
        // is limited to the bookings this operator currently works, so no
        // other customer's documents or notes leak into the dashboard.
        $pendingReplacements = DocumentReplacement::with(['booking', 'originalDocument', 'booking.service', 'booking.user'])
            ->whereIn('status', ['staged', 'under_review'])
            ->whereHas('booking.operatorAssignments', function ($assignments) use ($operatorId): void {
                $assignments->live()->where('operator_id', $operatorId);
            })
            ->orderBy('created_at')
            ->get();

        return view('operator.dashboard', compact('operator', 'stats', 'recentTasks', 'pendingReplacements'));
    }

    // Available unassigned bookings
    public function availableTasks(Request $request): View|RedirectResponse
    {
        $this->currentOperator($request);

        $unassigned = Booking::whereDoesntHave('operatorAssignments')
            ->where('status', 'pending')
            ->with('service', 'user')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('operator.available', compact('unassigned'));
    }

    // Assign task to self
    public function assign(Request $request, Booking $booking): RedirectResponse
    {
        $operator = $this->currentOperator($request);
        $operatorId = $operator->id;

        try {
            DB::transaction(function () use ($booking, $operatorId): void {
                $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($lockedBooking->operatorAssignments()->exists()) {
                    throw ValidationException::withMessages([
                        'booking_id' => 'This task has already been assigned.',
                    ]);
                }

                OperatorBooking::create([
                    'booking_id' => $lockedBooking->id,
                    'operator_id' => $operatorId,
                    'status' => 'accepted',
                ]);

                $lockedBooking->update(['status' => 'approved']);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (QueryException $e) {
            return back()->withErrors(['booking_id' => 'This task has already been assigned.']);
        }

        return redirect()->route('operator.dashboard')->with('success', 'Task assigned to you.');
    }

    // Task detail
    public function task(Request $request, Booking $booking): View|RedirectResponse
    {
        $operator = $this->currentOperator($request);
        $operatorId = $operator->id;

        $assignment = OperatorBooking::where('booking_id', $booking->id)->where('operator_id', $operatorId)->first();

        if (! $assignment) {
            abort(403);
        }

        $booking->load(['service', 'user', 'documents', 'operatorAssignments.operator']);

        return view('operator.task', compact('booking', 'assignment'));
    }

    // Update task status
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $operator = $this->currentOperator($request);
        $operatorId = $operator->id;

        $assignment = OperatorBooking::where('booking_id', $booking->id)->where('operator_id', $operatorId)->first();
        if (! $assignment) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'in_progress', 'needs_info', 'completed', 'rejected'])],
            'operator_remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $bookingStatus = match ($validated['status']) {
            'accepted', 'in_progress' => 'in_progress',
            'needs_info' => 'pending',
            'completed' => 'completion_review',
            'rejected' => 'rejected',
        };

        $assignment->update([
            'status' => $validated['status'],
            'operator_remarks' => $validated['operator_remarks'] ?? null,
            'accepted_at' => $validated['status'] === 'accepted' && ! $assignment->accepted_at ? now() : $assignment->accepted_at,
            'completed_at' => $validated['status'] === 'completed' ? now() : $assignment->completed_at,
        ]);

        // Sync booking status to admin/customer workflow statuses
        $oldStatus = $booking->status;
        $booking->update(['status' => $bookingStatus]);
        $booking->refresh();
        if ($oldStatus !== $booking->status) {
            $this->notificationService->sendCustomerStatusUpdate(
                $booking,
                $oldStatus,
                $booking->status,
                (string) ($validated['operator_remarks'] ?? '')
            );
        }

        if ($validated['status'] === 'completed' && $booking->whatsapp_number) {
            $booking->update(['whatsapp_notified' => true]);
            $whatsappMessage = "Update: Your application is ready for review.\n\nTracking Code: {$booking->tracking_code}\nReceipt Number: {$booking->receipt_number}\nService: {$booking->service->name}\nStatus: Completion Review\n\nTrack your order: ".route('orders.track', ['code' => $booking->tracking_code], false);
            $whatsappUrl = 'https://wa.me/'.$booking->whatsapp_number.'?text='.urlencode($whatsappMessage);

            return back()->with('success', 'Task status updated.')
                ->with('whatsapp_url', $whatsappUrl)
                ->with('tracking_code', $booking->tracking_code);
        }

        return back()->with('success', 'Task status updated.');
    }

    // Upload completion proof
    public function uploadProof(Request $request, Booking $booking): RedirectResponse
    {
        $operator = $this->currentOperator($request);
        $operatorId = $operator->id;

        $assignment = OperatorBooking::where('booking_id', $booking->id)->where('operator_id', $operatorId)->first();
        if (! $assignment) {
            abort(403);
        }

        $validated = $request->validate([
            'proof_image' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        // The proof is encrypted at rest and bound to the booking as a
        // document, so it is only reachable through an authorized, signed
        // download route.
        $this->attachmentService->storeProofOfWork($booking, $validated['proof_image']);

        $booking->update([
            'proof_status' => 'pending',
            'proof_submitted_at' => now(),
            'status' => 'completion_review',
        ]);

        $assignment->update([
            'status' => 'completed',
            'completed_at' => $assignment->completed_at ?? now(),
        ]);

        return back()->with('success', 'Completion proof uploaded for admin review.');
    }

    public function logout(): RedirectResponse
    {
        Session::forget(['operator_id', 'operator_name']);

        return redirect()->route('operator.login')->with('success', 'Logged out successfully.');
    }

    private function currentOperator(Request $request): Operator
    {
        $operator = $request->attributes->get('operator');

        if ($operator instanceof Operator) {
            return $operator;
        }

        $operatorId = Session::get('operator_id');
        $operator = $operatorId ? Operator::query()->find($operatorId) : null;

        abort_unless($operator && $operator->is_active && $operator->is_approved, 403);

        return $operator;
    }
}

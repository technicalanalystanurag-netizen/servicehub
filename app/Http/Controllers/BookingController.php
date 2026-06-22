<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectAdminFromCustomerBookings($request)) {
            return $redirect;
        }

        $status = $request->query('status');
        $search = $request->query('q');

        $bookings = $request->user()
            ->bookings()
            ->with(['service', 'provider'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search, fn ($query) => $query->whereHas('service', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('bookings.index', [
            'bookings' => $bookings,
            'status' => $status,
            'search' => $search,
            'statuses' => $this->statuses(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectAdminFromCustomerBookings($request)) {
            return $redirect;
        }

        $selectedService = $request->query('service_id')
            ? Service::with('provider')->find($request->query('service_id'))
            : null;

        return view('bookings.create', [
            'services' => Service::with('provider')->orderBy('name')->get(),
            'selectedService' => $request->query('service_id'),
            'selectedServiceModel' => $selectedService,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->redirectAdminFromCustomerBookings($request)) {
            return $redirect;
        }

        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'booking_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:1024'],
        ]);

        $service = Service::findOrFail($validated['service_id']);
        $receiptPath = $request->file('receipt')->store('receipts', 'public');

        $request->user()->bookings()->create([
            'service_id' => $validated['service_id'],
            'provider_id' => $service->provider_id,
            'booking_date' => $validated['booking_date'],
            'booking_time' => $validated['booking_time'],
            'notes' => $validated['notes'] ?? null,
            'receipt_path' => $receiptPath,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        return redirect()->route('bookings.index')->with('success', 'Booking submitted with receipt for payment review.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Booking $booking): View|RedirectResponse
    {
        if ($redirect = $this->redirectAdminFromCustomerBookings($request)) {
            return $redirect;
        }

        abort_unless($booking->user_id === $request->user()->id, 403);

        $booking->load(['service', 'user', 'provider']);

        return view('bookings.show', compact('booking'));
    }

    public function reuploadReceipt(Request $request, Booking $booking): RedirectResponse
    {
        if ($redirect = $this->redirectAdminFromCustomerBookings($request)) {
            return $redirect;
        }

        abort_unless($booking->user_id === $request->user()->id, 403);

        if ($booking->payment_status !== 'rejected') {
            return back()->with('error', 'Receipts can only be re-uploaded after payment rejection.');
        }

        $validated = $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:1024'],
        ]);

        if ($booking->receipt_path) {
            Storage::disk('public')->delete($booking->receipt_path);
        }

        $booking->update([
            'receipt_path' => $validated['receipt']->store('receipts', 'public'),
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'payment_reviewed_at' => null,
            'payment_review_note' => null,
        ]);

        return back()->with('success', 'Receipt re-uploaded for payment review.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Booking $booking)
    {
        abort(404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Booking $booking)
    {
        abort(404);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Booking $booking)
    {
        abort(404);
    }

    public function adminDestroy(Booking $booking): RedirectResponse
    {
        if ($booking->receipt_path) {
            Storage::disk('public')->delete($booking->receipt_path);
        }

        if ($booking->proof_image) {
            Storage::disk('public')->delete($booking->proof_image);
        }

        $booking->delete();

        return redirect()->route('admin.bookings.index')->with('success', 'Booking deleted successfully.');
    }

    public function adminIndex(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('q');

        $bookings = Booking::with(['user', 'service', 'provider'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->whereHas('service', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'status' => $status,
            'search' => $search,
            'statuses' => $this->statuses(),
        ]);
    }

    public function adminShow(Booking $booking): View
    {
        $booking->load(['service', 'user', 'provider']);

        return view('bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in($this->statuses())],
        ]);

        $booking->update($validated);

        return back()->with('success', 'Booking status updated successfully.');
    }

    public function reviewPayment(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'payment_review_note' => [
                Rule::requiredIf($request->input('decision') === 'rejected'),
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        if ($validated['decision'] === 'approved') {
            $booking->update([
                'payment_status' => 'approved',
                'status' => 'approved',
                'payment_reviewed_at' => now(),
                'payment_review_note' => null,
            ]);

            return back()->with('success', 'Payment approved and booking approved.');
        }

        $booking->update([
            'payment_status' => 'rejected',
            'status' => 'rejected',
            'payment_reviewed_at' => now(),
            'payment_review_note' => $validated['payment_review_note'],
        ]);

        return back()->with('success', 'Payment rejected and the user can re-upload a receipt.');
    }

    public function reviewProof(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== 'completion_review' || $booking->proof_status !== 'pending') {
            return back()->with('error', 'Only proof submissions waiting for review can be reviewed.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'proof_review_note' => [
                Rule::requiredIf($request->input('decision') === 'rejected'),
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        if ($validated['decision'] === 'approved') {
            $booking->update([
                'status' => 'completed',
                'proof_status' => 'approved',
                'proof_review_note' => null,
                'proof_reviewed_at' => now(),
                'completed_at' => now(),
            ]);

            return back()->with('success', 'Proof approved and booking marked completed.');
        }

        $booking->update([
            'status' => 'in_progress',
            'proof_status' => 'rejected',
            'proof_review_note' => $validated['proof_review_note'],
            'proof_reviewed_at' => now(),
            'completed_at' => null,
        ]);

        return back()->with('success', 'Proof sent back to provider for resubmission.');
    }

    private function statuses(): array
    {
        return ['pending', 'approved', 'in_progress', 'completion_review', 'rejected', 'completed', 'cancelled'];
    }

    private function redirectAdminFromCustomerBookings(Request $request): ?RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            return null;
        }

        return redirect()
            ->route('dashboard')
            ->with('error', 'Admins manage bookings from the admin dashboard and cannot create user bookings.');
    }
}

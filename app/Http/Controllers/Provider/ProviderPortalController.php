<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Provider;
use App\Services\BookingAttachmentService;
use App\Services\BookingNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProviderPortalController extends Controller
{
    private const WORK_STATUSES = ['approved', 'in_progress', 'completed'];

    public function __construct(
        protected BookingNotificationService $notificationService,
        protected BookingAttachmentService $attachmentService,
    ) {}

    public function dashboard(): View
    {
        $provider = $this->provider();
        $bookingCounts = $provider->bookings()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($count) => (int) $count);

        return view('provider.dashboard', [
            'provider' => $provider,
            'totalBookings' => $bookingCounts->sum(),
            'pendingBookings' => $bookingCounts->get('pending', 0),
            'activeBookings' => $bookingCounts->only(['approved', 'in_progress', 'completion_review'])->sum(),
            'completedBookings' => $bookingCounts->get('completed', 0),
            'totalEarnings' => $provider->bookings()
                ->where('status', 'completed')
                ->sum('bookings.total_amount'),
            'recentBookings' => $provider->bookings()->with(['service', 'user'])->latest()->take(5)->get(),
        ]);
    }

    public function bookings(Request $request): View
    {
        $provider = $this->provider();
        $status = $request->query('status');

        $bookings = $provider->bookings()
            ->with(['service', 'user'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('provider.bookings.index', [
            'provider' => $provider,
            'bookings' => $bookings,
            'status' => $status,
            'statuses' => ['pending', 'approved', 'in_progress', 'completion_review', 'completed', 'rejected'],
        ]);
    }

    public function show(Booking $booking): View
    {
        $this->authorizeBooking($booking);
        $booking->load(['service', 'user', 'provider']);

        return view('provider.bookings.show', compact('booking'));
    }

    public function accept(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($booking);

        if ($booking->payment_status !== Booking::PAYMENT_STATUS_APPROVED) {
            return back()->with('error', 'Payment must be approved by admin before you can accept this booking.');
        }

        if ($booking->status !== 'approved' || $booking->provider_responded_at) {
            return back()->with('error', 'Only approved bookings awaiting provider response can be accepted.');
        }

        $oldStatus = $booking->status;
        $booking->update([
            'status' => 'approved',
            'provider_note' => $request->input('provider_note'),
            'provider_responded_at' => now(),
        ]);
        $booking->refresh();
        if ($oldStatus !== $booking->status) {
            $this->notificationService->sendCustomerStatusUpdate($booking, $oldStatus, $booking->status, (string) ($booking->provider_note ?? ''));
        }

        return back()->with('success', 'Booking accepted successfully.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($booking);

        if ($booking->payment_status !== Booking::PAYMENT_STATUS_APPROVED) {
            return back()->with('error', 'Payment must be approved by admin before you can reject this booking.');
        }

        if ($booking->status !== 'approved' || $booking->provider_responded_at) {
            return back()->with('error', 'Only approved bookings awaiting provider response can be rejected.');
        }

        $validated = $request->validate([
            'provider_note' => ['required', 'string', 'max:2000'],
        ]);

        $oldStatus = $booking->status;
        $booking->update([
            'status' => 'rejected',
            'provider_note' => $validated['provider_note'],
            'provider_responded_at' => now(),
        ]);
        $booking->refresh();
        if ($oldStatus !== $booking->status) {
            $this->notificationService->sendCustomerStatusUpdate($booking, $oldStatus, $booking->status, (string) ($booking->provider_note ?? ''));
        }

        return redirect()->route('provider.bookings.index')->with('success', 'Booking rejected.');
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($booking);

        if ($booking->payment_status !== Booking::PAYMENT_STATUS_APPROVED) {
            return back()->with('error', 'Payment must be approved by admin before you can update this job.');
        }

        if (! $booking->provider_responded_at) {
            return back()->with('error', 'Accept the booking before updating the job status.');
        }

        if ($booking->status === 'completion_review') {
            return back()->with('error', 'This job is already waiting for admin proof review.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(self::WORK_STATUSES)],
            'proof_image' => [
                Rule::requiredIf($request->input('status') === 'completed' && (! $booking->proof_image || $booking->proof_status === 'rejected')),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'provider_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['status'] === 'completed' && $request->hasFile('proof_image')) {
            // The proof is encrypted at rest and bound to the booking as a
            // document, so it is only reachable through an authorized, signed
            // download route. The rejected proof stays persisted as evidence.
            $this->attachmentService->storeProofOfWork($booking, $request->file('proof_image'));
        }

        $status = $validated['status'];

        if ($status === 'completed') {
            $status = 'completion_review';
        }

        $oldStatus = $booking->status;
        $booking->update([
            'status' => $status,
            'provider_note' => $validated['provider_note'] ?? $booking->provider_note,
            'proof_status' => $validated['status'] === 'completed' ? 'pending' : $booking->proof_status,
            'proof_review_note' => $validated['status'] === 'completed' ? null : $booking->proof_review_note,
            'proof_submitted_at' => $validated['status'] === 'completed' ? now() : $booking->proof_submitted_at,
            'proof_reviewed_at' => $validated['status'] === 'completed' ? null : $booking->proof_reviewed_at,
            'completed_at' => $validated['status'] === 'completed' ? null : $booking->completed_at,
        ]);
        $booking->refresh();
        if ($oldStatus !== $booking->status) {
            $this->notificationService->sendCustomerStatusUpdate($booking, $oldStatus, $booking->status, (string) ($booking->provider_note ?? ''));
        }

        return back()->with('success', $validated['status'] === 'completed'
            ? 'Proof submitted for admin review.'
            : 'Booking status updated successfully.');
    }

    public function updateAvailability(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Provider::STATUSES)],
        ]);

        $this->provider()->update($validated);

        return back()->with('success', 'Availability updated successfully.');
    }

    private function provider(): Provider
    {
        return Auth::guard('provider')->user();
    }

    private function authorizeBooking(Booking $booking): void
    {
        abort_unless($booking->provider_id === $this->provider()->id, 403);
    }
}

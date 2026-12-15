<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\MailSetting;
use App\Models\Service;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BookingAttachmentService;
use App\Services\BookingNotificationService;
use App\Services\DocumentDeletionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(
        protected BookingNotificationService $notificationService,
        protected AuditLogger $audit,
        protected BookingAttachmentService $attachmentService,
        protected DocumentDeletionService $deletionService,
    ) {}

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
            ->with(['service', 'provider', 'documents'])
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
            ? Service::active()
                ->with('provider')
                ->whereNotNull('cafe_service_charge')
                ->whereNotNull('cafe_charge_approved_at')
                ->find($request->query('service_id'))
            : null;

        return view('bookings.create', [
            'services' => Service::active()
                ->with('provider')
                ->whereNotNull('cafe_service_charge')
                ->whereNotNull('cafe_charge_approved_at')
                ->orderBy('name')
                ->get(),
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

        $service = Service::with('category')->findOrFail($validated['service_id']);
        if (! $service->isPubliclyAvailable() || ! $service->hasApprovedCafeCharge() || $service->requiresManualQuote()) {
            return back()->withInput()->with('error', 'This service cannot be booked until its charge is approved.');
        }

        $booking = $request->user()->bookings()->create([
            'service_id' => $validated['service_id'],
            'provider_id' => $service->provider_id,
            'booking_date' => $validated['booking_date'],
            'booking_time' => $validated['booking_time'],
            'total_amount' => $service->cafe_service_charge,
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        try {
            // The receipt is encrypted at rest and bound to the booking as a
            // document, so it is only reachable through an authorized,
            // signed download route.
            $this->attachmentService->storeReceipt($booking, $request->file('receipt'));
        } catch (\Throwable $exception) {
            $booking->delete();

            throw $exception;
        }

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

        return view('bookings.show', [
            'booking' => $booking,
            'receiptUrl' => $this->receiptUrl($booking),
            'isReceiptImage' => $this->isReceiptImage($booking),
            'setting' => null,
        ]);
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

        // The rejected receipt stays persisted as an auditable document; only
        // the booking pointer moves to the newly encrypted replacement.
        $this->attachmentService->storeReceipt($booking, $validated['receipt']);

        $booking->update([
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
        // The document bytes are removed and every deletion is recorded in
        // the audit trail. The audit rows outlive the booking (the foreign
        // key is nulled), so the evidence survives the cascade.
        foreach ($booking->documents()->get() as $document) {
            $this->deletionService->deleteBookingDocument(
                $document,
                auth()->user(),
                'booking_deleted'
            );
        }

        // Attachments written before encryption-at-rest existed are still on
        // the web-served public disk and must be removed with the booking.
        $this->attachmentService->retireLegacyPublicFile($booking->receipt_path);
        $this->attachmentService->retireLegacyPublicFile($booking->proof_image);

        $booking->delete();

        return redirect()->route('admin.bookings.index')->with('success', 'Booking deleted successfully.');
    }

    public function adminIndex(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('q');

        $bookings = Booking::with(['user', 'service', 'provider', 'documents'])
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
        $booking->load(['service', 'user', 'provider', 'documents']);

        return view('bookings.show', [
            'booking' => $booking,
            'receiptUrl' => $this->receiptUrl($booking),
            'isReceiptImage' => $this->isReceiptImage($booking),
            'setting' => MailSetting::query()->where('activeyn', true)->latest('id')->first(),
        ]);
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in($this->statuses())],
        ]);

        $oldStatus = $booking->status;
        $booking->update($validated);
        $booking->refresh();

        if ($oldStatus !== $booking->status) {
            $this->notificationService->sendCustomerStatusUpdate($booking, $oldStatus, $booking->status);
        }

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

        // A settled payment outcome is never downgraded by a manual review.
        // The money state has already been decided by the gateway, a verified
        // refund, or a reconciliation hold, so the review is refused without
        // touching either the payment or the workflow status.
        if (in_array($booking->payment_status, [
            Booking::PAYMENT_STATUS_PAID,
            Booking::PAYMENT_STATUS_PARTIALLY_REFUNDED,
            Booking::PAYMENT_STATUS_REFUNDED,
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
        ], true)) {
            return back()->with(
                'error',
                'This payment is already settled and cannot be changed by review.'
            );
        }

        $oldStatus = $booking->status;

        if ($validated['decision'] === 'approved') {
            $booking->update([
                'payment_status' => 'approved',
                'status' => 'approved',
                'payment_reviewed_at' => now(),
                'payment_review_note' => null,
            ]);
        } else {
            $booking->update([
                'payment_status' => 'rejected',
                'status' => 'rejected',
                'payment_reviewed_at' => now(),
                'payment_review_note' => $validated['payment_review_note'],
            ]);
        }

        $booking->refresh();
        if ($oldStatus !== $booking->status) {
            $this->notificationService->sendCustomerStatusUpdate(
                $booking,
                $oldStatus,
                $booking->status,
                (string) ($booking->payment_review_note ?? '')
            );
        }

        return back()->with('success', $validated['decision'] === 'approved'
            ? 'Payment approved and booking approved.'
            : 'Payment rejected and the user can re-upload a receipt.');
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

        $oldStatus = $booking->status;

        if ($validated['decision'] === 'approved') {
            $booking->update([
                'status' => 'completed',
                'proof_status' => 'approved',
                'proof_review_note' => null,
                'proof_reviewed_at' => now(),
                'completed_at' => now(),
            ]);
        } else {
            $booking->update([
                'status' => 'in_progress',
                'proof_status' => 'rejected',
                'proof_review_note' => $validated['proof_review_note'],
                'proof_reviewed_at' => now(),
                'completed_at' => null,
            ]);
        }

        $booking->refresh();
        if ($oldStatus !== $booking->status) {
            $this->notificationService->sendCustomerStatusUpdate(
                $booking,
                $oldStatus,
                $booking->status,
                (string) ($booking->proof_review_note ?? '')
            );
        }

        return back()->with('success', $validated['decision'] === 'approved'
            ? 'Proof approved and booking marked completed.'
            : 'Proof sent back to provider for resubmission.');
    }

    /**
     * Admin: List bookings pending processing.
     */
    public function adminProcess(Request $request): View
    {
        $bookings = Booking::with(['service', 'user', 'user.bookings'])
            ->whereIn('status', ['pending', 'in_progress', 'completion_review'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('q'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('tracking_code', 'like', "%{$search}%")
                        ->orWhereHas('service', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings.process', [
            'bookings' => $bookings,
            'status' => $request->query('status'),
            'search' => $request->query('q'),
            'statuses' => $this->statuses(),
        ]);
    }

    /**
     * Admin: Show booking for processing/working.
     */
    public function processShow(Request $request, Booking $booking): View
    {
        $booking->load(['service', 'user', 'documents', 'documents.booking']);

        return view('admin.bookings.process-show', [
            'booking' => $booking,
        ]);
    }

    /**
     * Admin: Update estimated completion time for a booking.
     */
    public function processUpdate(Request $request, Booking $booking): RedirectResponse
    {
        $request->validate([
            'estimated_completion_at' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $booking->update([
            'estimated_completion_at' => $request->input('estimated_completion_at'),
        ]);

        return back()->with('success', 'Estimated completion time updated successfully.');
    }

    /**
     * Admin: Complete booking and notify customer.
     */
    public function processComplete(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'completion_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $actor = $request->user();
        if (! $actor instanceof User || ! $actor->isAdmin()) {
            abort(403);
        }

        $completionNote = trim((string) ($validated['completion_notes'] ?? ''));

        $completed = DB::transaction(function () use ($booking, $actor, $completionNote): bool {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->status !== 'completion_review') {
                return false;
            }

            $existingNote = trim((string) ($fresh->admin_notes ?? ''));
            $adminNotes = match (true) {
                $completionNote === '' => $existingNote,
                $existingNote === '' => $completionNote,
                default => $existingNote."\n".$completionNote,
            };

            $fresh->update([
                'status' => Booking::STATUS_COMPLETED,
                'completed_at' => now(),
                'admin_notes' => $adminNotes,
            ]);

            BookingStatusHistory::create([
                'booking_id' => $fresh->id,
                'from_status' => 'completion_review',
                'to_status' => Booking::STATUS_COMPLETED,
                'actor_type' => 'admin',
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'note' => $completionNote !== '' ? $completionNote : null,
            ]);

            $this->audit->log(
                'booking.completed',
                $fresh,
                "Booking {$fresh->tracking_code} marked as completed by administrator.",
                [
                    'from_status' => 'completion_review',
                    'to_status' => Booking::STATUS_COMPLETED,
                    'note' => $completionNote,
                ],
                $actor
            );

            return true;
        });

        if (! $completed) {
            return back()->with('error', 'Only bookings awaiting completion review can be completed.');
        }

        $booking->refresh();

        if ($booking->customer_email || $booking->user?->email) {
            $notification = $this->notificationService->sendBookingCompleted($booking, $completionNote);

            if (($notification['customer_email']['status'] ?? null) === 'failed') {
                return back()
                    ->with('success', 'Booking marked as completed.')
                    ->with('error', 'The booking was completed, but the customer notification could not be sent.');
            }

            return back()->with('success', 'Booking marked as completed and customer notified.');
        }

        return back()->with('success', 'Booking marked as completed.');
    }

    /**
     * The signed, authorized URL for the customer receipt.
     *
     * Receipts are served through the signed document route so a stored
     * receipt can never fall back to a publicly reachable asset URL.
     */
    private function receiptUrl(Booking $booking): ?string
    {
        $document = $booking->receiptDocument();

        if (! $document) {
            return null;
        }

        return $document->url();
    }

    private function isReceiptImage(Booking $booking): bool
    {
        $document = $booking->receiptDocument();

        if (! $document) {
            return false;
        }

        if ($document->mime_type) {
            return str_starts_with($document->mime_type, 'image/');
        }

        return in_array(
            strtolower(pathinfo((string) $document->original_name, PATHINFO_EXTENSION)),
            ['jpg', 'jpeg', 'png'],
            true
        );
    }

    private function statuses(): array
    {
        return [
            'pending',
            'quotation_sent',
            'quotation_accepted',
            'quotation_declined',
            'quotation_expired',
            'payment_pending',
            'paid',
            'assigned',
            'approved',
            'in_progress',
            'needs_info',
            'completion_review',
            'rejected',
            'completed',
            'cancelled',
        ];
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

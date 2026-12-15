<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\OperatorBooking;
use App\Services\ReceiptService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class ReceiptController extends Controller
{
    public function __construct(
        protected ReceiptService $receiptService
    ) {}

    /**
     * Preview receipt HTML (for tracking page modal).
     */
    public function preview(Booking $booking): View
    {
        // Verify access - citizen owner, operator, or admin
        if (! $this->authorizeReceiptAccess($booking)) {
            abort(403, 'Unauthorized to view this receipt');
        }

        if ($booking->status !== 'completed') {
            abort(404, 'Receipt only available for completed applications');
        }

        return view('receipts.official', [
            'booking' => $booking->load(['service', 'documents', 'currentOperator', 'operatorAssignments.operator']),
            'generatedAt' => now(),
            'breakdown' => $this->receiptService->paymentBreakdown($booking),
            'preview' => true,
        ]);
    }

    /**
     * Download official PDF receipt.
     *
     * The receipt bytes are never served straight from this route. A
     * short-lived signed document URL is issued instead, so the receipt
     * inherits the 15-minute TTL, the revocation check and the access
     * audit that every other encrypted document already has.
     */
    public function download(Booking $booking): RedirectResponse
    {
        // Verify access
        if (! $this->authorizeReceiptAccess($booking)) {
            abort(403, 'Unauthorized to download this receipt');
        }

        if ($booking->status !== 'completed') {
            abort(404, 'Receipt only available for completed applications');
        }

        $document = $this->officialReceipt($booking);

        if (! $document) {
            abort(404, 'Receipt is not available yet');
        }

        Log::info('Receipt download requested', [
            'booking_id' => $booking->id,
            'tracking_code' => $booking->tracking_code,
            'user_id' => auth()->id() ?? 'guest',
        ]);

        return redirect()->away($document->url());
    }

    /**
     * Stream receipt inline (for preview in browser).
     *
     * Like the download route, this issues a short-lived signed document URL
     * rather than serving the receipt bytes directly.
     */
    public function stream(Booking $booking): RedirectResponse
    {
        if (! $this->authorizeReceiptAccess($booking)) {
            abort(403);
        }

        if ($booking->status !== 'completed') {
            abort(404);
        }

        $document = $this->officialReceipt($booking);

        if (! $document) {
            abort(404, 'Receipt is not available yet');
        }

        return redirect()->away($document->streamUrl());
    }

    /**
     * Resolve the stored official receipt for a booking.
     *
     * The receipt is generated once and reused, so the signed URL always
     * points at the same persisted, encrypted artifact.
     */
    protected function officialReceipt(Booking $booking): ?BookingDocument
    {
        $document = BookingDocument::query()
            ->where('booking_id', $booking->id)
            ->where('document_type', 'receipt')
            ->latest('id')
            ->first();

        if ($document && $document->file_path) {
            return $document;
        }

        return $this->receiptService->generateAndStoreReceipt($booking);
    }

    /**
     * Generate and store receipt (called when booking is completed).
     */
    public function generate(Booking $booking): JsonResponse
    {
        // Only an administrator or the assigned operator can trigger generation.
        if (! $this->authorizeReceiptManagement($booking)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($booking->status !== 'completed') {
            return response()->json(['error' => 'Booking not completed'], 400);
        }

        $document = $this->receiptService->generateAndStoreReceipt($booking);

        if ($document) {
            return response()->json([
                'success' => true,
                'message' => 'Receipt generated and stored',
                'document' => [
                    'id' => $document->id,
                    'url' => $document->url(),
                    'stream_url' => $document->streamUrl(),
                ],
            ]);
        }

        return response()->json(['error' => 'Failed to generate receipt'], 500);
    }

    /**
     * Check if current user has access to receipt.
     */
    protected function authorizeReceiptAccess(Booking $booking): bool
    {
        // Admin has full access
        if (auth()->check() && auth()->user()->isAdmin()) {
            return true;
        }

        // Operator assigned to this booking with a live assignment
        if (session('operator_id')) {
            $assignment = OperatorBooking::query()
                ->live()
                ->where('booking_id', $booking->id)
                ->where('operator_id', session('operator_id'))
                ->first();
            if ($assignment) {
                return true;
            }
        }

        // Citizen who owns the booking
        if (auth()->check() && $booking->user_id === auth()->id()) {
            return true;
        }

        // Provider access
        if (auth()->guard('provider')->check()) {
            if ($booking->provider_id === auth()->guard('provider')->id()) {
                return true;
            }
        }

        // Public access via signed URL (handled by DocumentController)
        // For direct route access, require authentication
        return false;
    }

    protected function authorizeReceiptManagement(Booking $booking): bool
    {
        if (auth()->check() && auth()->user()->isAdmin()) {
            return true;
        }

        if (! session('operator_id')) {
            return false;
        }

        return OperatorBooking::query()
            ->live()
            ->where('booking_id', $booking->id)
            ->where('operator_id', session('operator_id'))
            ->exists();
    }
}

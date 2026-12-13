<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\OperatorBooking;
use App\Services\ReceiptService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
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
            'preview' => true,
        ]);
    }

    /**
     * Download official PDF receipt.
     */
    public function download(Booking $booking): Response
    {
        // Verify access
        if (! $this->authorizeReceiptAccess($booking)) {
            abort(403, 'Unauthorized to download this receipt');
        }

        if ($booking->status !== 'completed') {
            abort(404, 'Receipt only available for completed applications');
        }

        $pdfContent = $this->receiptService->generateReceipt(
            $booking->load(['service', 'documents', 'currentOperator', 'operatorAssignments.operator'])
        );

        $filename = "Digital-Cafe-Receipt-{$booking->tracking_code}-{$booking->receipt_number}.pdf";

        Log::info('Receipt downloaded', [
            'booking_id' => $booking->id,
            'tracking_code' => $booking->tracking_code,
            'user_id' => auth()->id() ?? 'guest',
        ]);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length' => strlen($pdfContent),
        ]);
    }

    /**
     * Stream receipt inline (for preview in browser).
     */
    public function stream(Booking $booking): Response
    {
        if (! $this->authorizeReceiptAccess($booking)) {
            abort(403);
        }

        if ($booking->status !== 'completed') {
            abort(404);
        }

        $pdfContent = $this->receiptService->generateReceipt(
            $booking->load(['service', 'documents', 'currentOperator', 'operatorAssignments.operator'])
        );

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
            'Content-Length' => strlen($pdfContent),
        ]);
    }

    /**
     * Generate and store receipt (called when booking is completed).
     */
    public function generate(Booking $booking): JsonResponse
    {
        // Only operator/admin can trigger generation
        if (! session('operator_id') && ! auth()->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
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

        // Operator assigned to this booking
        if (session('operator_id')) {
            $assignment = OperatorBooking::where('booking_id', $booking->id)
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
}

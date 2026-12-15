<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\DocumentReplacement;
use App\Services\DocumentReplacementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DocumentReplacementController extends Controller
{
    public function __construct(
        protected DocumentReplacementService $replacementService
    ) {}

    /**
     * Citizen stages a document replacement via tracking modal.
     */
    public function store(Request $request, Booking $booking): JsonResponse
    {
        $request->validate([
            'original_document_id' => ['required', 'exists:booking_documents,id'],
            'replacement_file' => ['required', 'file', 'max:25600', 'mimes:jpg,jpeg,png,pdf'],
            'citizen_notes' => ['required', 'string', 'max:1000'],
        ]);

        if (! $this->bookingBelongsToCustomer($request, $booking)) {
            abort(403, 'Unauthorized to replace documents for this booking');
        }

        $originalDocument = BookingDocument::findOrFail($request->input('original_document_id'));

        // Verify document belongs to this booking
        if ($originalDocument->booking_id !== $booking->id) {
            return response()->json(['error' => 'Document not found for this booking'], 404);
        }

        try {
            $replacement = $this->replacementService->stageReplacement(
                $booking,
                $originalDocument,
                $request->file('replacement_file'),
                $request->input('citizen_notes'),
                $request->user()
            );

            return response()->json([
                'success' => true,
                'message' => 'Replacement document staged for operator review',
                'replacement' => [
                    'id' => $replacement->id,
                    'original_document_id' => $replacement->original_document_id,
                    'status' => $replacement->status,
                    'created_at' => $replacement->created_at->toISOString(),
                ],
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        } catch (\Exception $e) {
            Log::error('Document replacement staging failed', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Failed to stage replacement'], 500);
        }
    }

    /**
     * Get pending replacements for a booking (for tracking modal).
     */
    public function index(Request $request, Booking $booking): JsonResponse
    {
        if (! $this->bookingBelongsToCustomer($request, $booking)) {
            abort(403, 'Unauthorized to view replacements for this booking');
        }

        $replacements = $this->replacementService->getPendingReplacementsForBooking($booking);

        return response()->json([
            'replacements' => $replacements->map(function ($r) {
                return [
                    'id' => $r->id,
                    'original_document_id' => $r->original_document_id,
                    'original_document_label' => $r->originalDocument->document_label ?? 'Document',
                    'original_name' => $r->original_name,
                    'status' => $r->status,
                    'citizen_notes' => $r->citizen_notes,
                    'operator_notes' => $r->operator_notes,
                    'created_at' => $r->created_at->toISOString(),
                    'reviewed_at' => $r->reviewed_at?->toISOString(),
                    'stream_url' => $r->stream_url,
                ];
            }),
        ]);
    }

    /**
     * Citizen cancels a staged replacement before review.
     */
    public function cancel(Request $request, Booking $booking, DocumentReplacement $replacement): JsonResponse
    {
        if (! $this->bookingBelongsToCustomer($request, $booking)) {
            abort(403, 'Unauthorized to cancel replacements for this booking');
        }

        if ($replacement->booking_id !== $booking->id) {
            return response()->json(['error' => 'Replacement not found for this booking'], 404);
        }

        try {
            $this->replacementService->cancelReplacement($replacement);

            return response()->json([
                'success' => true,
                'message' => 'Replacement cancelled successfully',
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }
    }

    /**
     * Operator reviews a staged replacement (approve/reject).
     */
    public function review(Request $request, DocumentReplacement $replacement): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'operator_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $operatorId = session('operator_id');

        if (! $operatorId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $replacement = $this->replacementService->reviewReplacement(
                $replacement,
                $request->input('status'),
                $request->input('operator_notes'),
                $operatorId
            );

            return response()->json([
                'success' => true,
                'message' => 'Replacement '.$request->input('status'),
                'replacement' => [
                    'id' => $replacement->id,
                    'status' => $replacement->status,
                    'reviewed_at' => $replacement->reviewed_at?->toISOString(),
                ],
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }
    }

    /**
     * Admin/Operator commits an approved replacement (replaces original document).
     */
    public function commit(DocumentReplacement $replacement): JsonResponse
    {
        $operatorId = session('operator_id');

        if (! $operatorId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $document = $this->replacementService->commitReplacement($replacement);

            return response()->json([
                'success' => true,
                'message' => 'Replacement committed successfully',
                'document' => [
                    'id' => $document->id,
                    'file_path' => $document->file_path,
                    'original_name' => $document->original_name,
                ],
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }
    }

    /**
     * Get all pending replacements for operator dashboard.
     */
    public function pending(): JsonResponse
    {
        $operatorId = session('operator_id');

        if (! $operatorId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $replacements = $this->replacementService
            ->getPendingReplacementsForOperator((int) $operatorId);

        return response()->json([
            'replacements' => $replacements->map(function ($r) {
                return [
                    'id' => $r->id,
                    'booking_id' => $r->booking_id,
                    'tracking_code' => $r->booking->tracking_code,
                    'service_name' => $r->booking->service->name ?? 'Unknown',
                    'applicant_name' => $r->booking->customer_name,
                    'original_document_label' => $r->originalDocument->document_label ?? 'Document',
                    'replacement_name' => $r->original_name,
                    'citizen_notes' => $r->citizen_notes,
                    'status' => $r->status,
                    'created_at' => $r->created_at->toISOString(),
                    'stream_url' => $r->stream_url,
                ];
            }),
        ]);
    }

    private function bookingBelongsToCustomer(Request $request, Booking $booking): bool
    {
        return $request->user() !== null && $booking->user_id === $request->user()->id;
    }
}

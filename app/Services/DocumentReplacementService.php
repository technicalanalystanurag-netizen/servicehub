<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\DocumentReplacement;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DocumentReplacementService
{
    public function __construct(
        protected DocumentService $documentService,
        protected DocumentDeletionService $deletionService,
    ) {}

    /**
     * Citizen stages a document replacement.
     */
    public function stageReplacement(Booking $booking, BookingDocument $originalDocument, UploadedFile $file, string $citizenNotes, ?User $user = null): DocumentReplacement
    {
        // Verify the original document belongs to this booking
        if ($originalDocument->booking_id !== $booking->id) {
            throw new \InvalidArgumentException('Document does not belong to this booking');
        }

        // Check if there's already a pending replacement for this document
        $existing = DocumentReplacement::where('original_document_id', $originalDocument->id)
            ->whereIn('status', ['staged', 'under_review'])
            ->first();

        if ($existing) {
            throw new \RuntimeException('A replacement for this document is already pending review');
        }

        // Store the replacement file with encryption
        $stored = $this->documentService->storeEncrypted($file, $booking->id, 'replacement');

        return DB::transaction(function () use ($booking, $originalDocument, $stored, $citizenNotes, $user) {
            $replacement = DocumentReplacement::create([
                'booking_id' => $booking->id,
                'original_document_id' => $originalDocument->id,
                'submitted_by_user_id' => $user?->id,
                'encrypted_path' => $stored['encrypted_path'],
                'original_name' => $stored['original_name'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['file_size'],
                'status' => 'staged',
                'citizen_notes' => $citizenNotes,
            ]);

            Log::info('Document replacement staged by citizen', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'original_document_id' => $originalDocument->id,
                'replacement_id' => $replacement->id,
                'citizen_notes' => $citizenNotes,
            ]);

            return $replacement;
        });
    }

    /**
     * Operator reviews a staged replacement.
     *
     * @param  string  $status  'approved' or 'rejected'
     */
    public function reviewReplacement(DocumentReplacement $replacement, string $status, ?string $operatorNotes, int $operatorId): DocumentReplacement
    {
        if (! in_array($status, ['approved', 'rejected'])) {
            throw new \InvalidArgumentException('Status must be approved or rejected');
        }

        if (! $replacement->isPending()) {
            throw new \RuntimeException('Replacement is not pending review');
        }

        $replacement->update([
            'status' => $status,
            'operator_notes' => $operatorNotes,
            'reviewed_by_operator_id' => $status === 'approved' ? $operatorId : null,
            'reviewed_at' => now(),
        ]);

        Log::info('Document replacement reviewed by operator', [
            'replacement_id' => $replacement->id,
            'booking_id' => $replacement->booking_id,
            'status' => $status,
            'operator_id' => $operatorId,
            'operator_notes' => $operatorNotes,
        ]);

        return $replacement;
    }

    /**
     * Commit an approved replacement (replace original document).
     */
    public function commitReplacement(DocumentReplacement $replacement): BookingDocument
    {
        if ($replacement->status !== 'approved') {
            throw new \RuntimeException('Only approved replacements can be committed');
        }

        return DB::transaction(function () use ($replacement) {
            $originalDocument = $replacement->originalDocument;

            // Delete the old encrypted file and record the deletion evidence
            // before the row is repointed at the replacement bytes.
            if ($this->documentService->exists($originalDocument->file_path)) {
                $this->documentService->delete($originalDocument->file_path);
            }

            $this->deletionService->recordReplacement($originalDocument, $replacement);

            // Update original document with new file info
            $originalDocument->update([
                'file_path' => $replacement->encrypted_path,
                'original_name' => $replacement->original_name,
                'mime_type' => $replacement->mime_type,
                'file_size' => $replacement->file_size,
                'is_verified' => false, // Reset verification
                'verification_note' => null,
            ]);

            // Update replacement status
            $replacement->update([
                'status' => 'committed',
                'committed_at' => now(),
            ]);

            Log::info('Document replacement committed', [
                'replacement_id' => $replacement->id,
                'booking_id' => $replacement->booking_id,
                'original_document_id' => $replacement->original_document_id,
                'new_file_path' => $replacement->encrypted_path,
            ]);

            return $originalDocument->fresh();
        });
    }

    /**
     * Get all pending replacements for a booking (for tracking modal).
     */
    public function getPendingReplacementsForBooking(Booking $booking): Collection
    {
        return DocumentReplacement::with('originalDocument')
            ->where('booking_id', $booking->id)
            ->whereIn('status', ['staged', 'under_review'])
            ->get();
    }

    /**
     * Get the pending replacements an operator is responsible for.
     *
     * The queue is scoped to bookings the operator currently holds a live
     * assignment for, so one operator can never enumerate another operator's
     * customers, tracking codes or citizen notes.
     */
    public function getPendingReplacementsForOperator(?int $operatorId = null): Collection
    {
        $query = DocumentReplacement::with(['booking', 'originalDocument', 'booking.service', 'booking.user'])
            ->whereIn('status', ['staged', 'under_review']);

        if ($operatorId !== null) {
            $query->whereHas('booking.operatorAssignments', function ($assignments) use ($operatorId): void {
                $assignments->live()->where('operator_id', $operatorId);
            });
        }

        return $query
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Cancel a staged replacement (by citizen before review).
     *
     * The staged bytes are removed, the row is kept as a tombstone, and the
     * deletion is recorded in the audit trail.
     */
    public function cancelReplacement(DocumentReplacement $replacement, ?User $actor = null): bool
    {
        if (! $replacement->isPending()) {
            throw new \RuntimeException('Cannot cancel a reviewed replacement');
        }

        $this->deletionService->deleteReplacement(
            $replacement,
            $actor,
            'customer_erasure'
        );

        Log::info('Document replacement cancelled by citizen', [
            'replacement_id' => $replacement->id,
            'booking_id' => $replacement->booking_id,
        ]);

        return true;
    }
}

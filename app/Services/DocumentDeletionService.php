<?php

namespace App\Services;

use App\Models\BookingDocument;
use App\Models\DocumentReplacement;
use App\Models\Operator;
use App\Models\Provider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Deletes documents while leaving durable evidence that the deletion
 * happened.
 *
 * A deleted document used to leave no trace at all: the encrypted bytes were
 * unlinked and the database row was hard-deleted, so it was impossible to
 * distinguish "erased per request" from "never existed" from "orphaned on
 * disk". Every deletion now writes a tombstone on the record and an audit
 * entry that stores a hash of the path rather than the raw path, so the
 * evidence never re-exposes where a customer file lived.
 *
 * The audit write is deliberately not fail-open: if the evidence cannot be
 * recorded, the deletion must not be reported as complete.
 */
class DocumentDeletionService
{
    public const AUDIT_ACTION_DELETED = 'document.deleted';

    public const AUDIT_ACTION_REPLACED = 'document.replaced';

    public function __construct(
        protected DocumentService $documentService,
        protected AuditLogger $audit,
    ) {}

    /**
     * Soft-delete a booking document and record the deletion.
     *
     * The encrypted bytes are removed, the row is kept as a tombstone, and a
     * `document.deleted` audit entry is written in the same transaction.
     */
    public function deleteBookingDocument(
        BookingDocument $document,
        ?Model $actor = null,
        ?string $reason = null
    ): BookingDocument {
        return DB::transaction(function () use ($document, $actor, $reason): BookingDocument {
            $path = $document->file_path;

            if ($path && $this->documentService->exists($path)) {
                $this->documentService->delete($path);
            }

            $document->forceFill([
                'deleted_at' => now(),
                'deleted_by_type' => $this->actorType($actor),
                'deleted_by_id' => $actor?->getKey(),
                'deletion_reason' => $reason,
            ])->save();

            $this->writeAudit(
                self::AUDIT_ACTION_DELETED,
                $document,
                $actor,
                $reason,
                $path,
                'Document deleted'
            );

            return $document;
        });
    }

    /**
     * Soft-delete a staged replacement and record the deletion.
     *
     * The row is kept as a tombstone so the cancellation remains provable
     * after the staged bytes are gone.
     */
    public function deleteReplacement(
        DocumentReplacement $replacement,
        ?Model $actor = null,
        ?string $reason = null
    ): DocumentReplacement {
        return DB::transaction(function () use ($replacement, $actor, $reason): DocumentReplacement {
            $path = $replacement->encrypted_path;

            if ($path && $this->documentService->exists($path)) {
                $this->documentService->delete($path);
            }

            $replacement->forceFill([
                'deleted_at' => now(),
                'deleted_by_type' => $this->actorType($actor),
                'deleted_by_id' => $actor?->getKey(),
                'deletion_reason' => $reason,
            ])->save();

            $this->writeAudit(
                self::AUDIT_ACTION_DELETED,
                $replacement,
                $actor,
                $reason,
                $path,
                'Document replacement deleted'
            );

            return $replacement;
        });
    }

    /**
     * Record that a document file was superseded by a replacement.
     *
     * The original document row is reused for the replacement bytes, so the
     * superseded file is recorded here rather than tombstoned on the row.
     */
    public function recordReplacement(
        BookingDocument $document,
        DocumentReplacement $replacement,
        ?Model $actor = null
    ): void {
        $this->writeAudit(
            self::AUDIT_ACTION_REPLACED,
            $document,
            $actor,
            'Superseded by an approved replacement',
            $document->file_path,
            'Document file replaced',
            [
                'replacement_id' => $replacement->getKey(),
            ]
        );
    }

    /**
     * Write the audit evidence for a deletion.
     *
     * The raw storage path is never written to the audit trail; only a
     * salted-by-content hash is stored, which is enough to prove that the
     * same file was removed without re-exposing where it lived.
     */
    protected function writeAudit(
        string $action,
        Model $subject,
        ?Model $actor,
        ?string $reason,
        ?string $path,
        string $description,
        array $extraMeta = []
    ): void {
        $meta = array_merge([
            'subject_id' => $subject->getKey(),
            'subject_type' => class_basename($subject),
            'path_hash' => $path ? hash('sha256', $path) : null,
            'deleted_at' => now()->toISOString(),
            'reason' => $reason,
        ], $extraMeta);

        try {
            $this->audit->logStrict($action, $subject, $description, $meta, $actor);
        } catch (\Throwable $exception) {
            Log::error('Document deletion audit write failed', [
                'action' => $action,
                'subject_id' => $subject->getKey(),
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /**
     * Resolve the actor type recorded on the tombstone.
     */
    protected function actorType(?Model $actor): ?string
    {
        if (! $actor) {
            return 'system';
        }

        return match (true) {
            $actor instanceof Operator => 'operator',
            $actor instanceof Provider => 'provider',
            default => strtolower(class_basename($actor)),
        };
    }
}

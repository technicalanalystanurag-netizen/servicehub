<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Stores customer receipts and proof-of-work files as encrypted booking
 * documents.
 *
 * Both attachments used to be written to the web-served `public` disk. Every
 * file below `storage/app/public` is reachable through the `public/storage`
 * symlink without a login, a signature, an expiry or a revocation, so a
 * customer payment receipt stored there was effectively a permanent bearer
 * URL that could be shared, indexed or guessed from a leaked path.
 *
 * The encrypted document disk plus the persisted `booking_documents` row is
 * the single source of truth: the signed download/stream routes can only
 * serve a path that is bound to a booking, which is what makes authorization
 * and revocation possible at all.
 */
class BookingAttachmentService
{
    /**
     * The document type of the customer payment receipt.
     *
     * The official platform receipt uses the `receipt` document type, so the
     * customer upload keeps its own type to avoid the two being confused
     * with each other.
     */
    public const RECEIPT_DOCUMENT_TYPE = 'payment_receipt';

    public const PROOF_DOCUMENT_TYPE = 'proof_of_work';

    public function __construct(
        protected DocumentService $documentService
    ) {}

    /**
     * Encrypt and persist a customer payment receipt.
     *
     * The booking keeps a pointer in `receipt_path`; the document row owns
     * the metadata and the authoritative encrypted path.
     */
    public function storeReceipt(Booking $booking, UploadedFile $file): BookingDocument
    {
        $previousPath = $booking->receipt_path;

        $document = $this->store(
            $booking,
            $file,
            self::RECEIPT_DOCUMENT_TYPE,
            'Payment Receipt',
            'receipt_path'
        );

        $this->retireLegacyPublicFile($previousPath);

        return $document;
    }

    /**
     * Encrypt and persist a proof-of-work file.
     */
    public function storeProofOfWork(Booking $booking, UploadedFile $file): BookingDocument
    {
        $previousPath = $booking->proof_image;

        $document = $this->store(
            $booking,
            $file,
            self::PROOF_DOCUMENT_TYPE,
            'Proof of Completed Work',
            'proof_image'
        );

        $this->retireLegacyPublicFile($previousPath);

        return $document;
    }

    /**
     * Remove a legacy attachment that was written to the web-served public
     * disk.
     *
     * Attachments created before encryption-at-rest existed live under
     * `storage/app/public`, where they stay reachable through the public
     * storage symlink without a login or a signature. Replacing or deleting
     * such an attachment must also remove the publicly reachable original.
     *
     * Encrypted attachments are never touched here: they are bound to a
     * booking document row and remain available through the authorized,
     * signed download route.
     */
    public function retireLegacyPublicFile(?string $path): void
    {
        if (! $path || str_ends_with($path, '.enc')) {
            return;
        }

        if (str_contains($path, '..')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * Store an attachment and bind it to the booking.
     *
     * A failed write must never leave a document row pointing at bytes that
     * were never stored, so the encrypted file is removed when the
     * transaction does not complete.
     */
    protected function store(
        Booking $booking,
        UploadedFile $file,
        string $documentType,
        string $documentLabel,
        string $bookingColumn
    ): BookingDocument {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($booking, $file, $documentType, $documentLabel, $bookingColumn, &$storedPath): BookingDocument {
                $lockedBooking = Booking::query()
                    ->lockForUpdate()
                    ->findOrFail($booking->id);

                $stored = $this->documentService->storeEncrypted(
                    $file,
                    (string) $lockedBooking->id,
                    $documentType
                );
                $storedPath = $stored['encrypted_path'];

                $document = $lockedBooking->documents()->create([
                    'document_type' => $documentType,
                    'document_label' => $documentLabel,
                    'file_path' => $stored['encrypted_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'is_verified' => false,
                ]);

                $lockedBooking->update([
                    $bookingColumn => $stored['encrypted_path'],
                ]);

                return $document;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                $this->documentService->delete($storedPath);
            }

            throw $exception;
        }
    }
}

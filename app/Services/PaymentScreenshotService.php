<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDocument;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class PaymentScreenshotService
{
    public const DOCUMENT_TYPE = 'payment_screenshot';

    /**
     * Payment states in which a customer may still submit new evidence.
     *
     * Settled, refunded, cancelled, and reconciliation-required bookings are
     * deliberately excluded so an evidence upload can never downgrade or
     * overwrite a verified financial state.
     *
     * @var list<string>
     */
    private const UPLOADABLE_PAYMENT_STATUSES = [
        Booking::PAYMENT_STATUS_CREATED,
        Booking::PAYMENT_STATUS_PENDING,
        Booking::PAYMENT_STATUS_PENDING_REVIEW,
        Booking::PAYMENT_STATUS_FAILED,
        'rejected',
    ];

    public function __construct(
        protected DocumentService $documentService
    ) {}

    /**
     * Determine whether the booking can currently accept payment evidence.
     */
    public function canUpload(Booking $booking): bool
    {
        if (! in_array($booking->payment_status, self::UPLOADABLE_PAYMENT_STATUSES, true)) {
            return false;
        }

        if (! $this->hasConfirmedCharge($booking)) {
            return false;
        }

        return ! $booking->payment_screenshot_path || $booking->payment_status === 'rejected';
    }

    /**
     * Whether the booking has a confirmed amount the customer can actually pay.
     *
     * A manual-quote booking (or any booking without a confirmed total) has no
     * payable amount, so payment evidence would be meaningless and the desk
     * must not be asked to review it.
     */
    private function hasConfirmedCharge(Booking $booking): bool
    {
        if ($booking->total_amount === null) {
            return false;
        }

        return ! $booking->service?->requiresManualQuote();
    }

    /**
     * Encrypt and persist an immutable payment-evidence document.
     *
     * A rejected payment may submit a replacement, but the prior encrypted
     * evidence remains persisted. Other states cannot replace evidence that
     * is already awaiting review.
     */
    public function store(Booking $booking, UploadedFile $file): BookingDocument
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($booking, $file, &$storedPath): BookingDocument {
                $lockedBooking = Booking::query()
                    ->lockForUpdate()
                    ->findOrFail($booking->id);

                if (! in_array($lockedBooking->payment_status, self::UPLOADABLE_PAYMENT_STATUSES, true)) {
                    throw new DomainException('Payment evidence cannot be uploaded after this payment state has been reached.');
                }

                if (! $this->hasConfirmedCharge($lockedBooking)) {
                    throw new DomainException('Payment evidence cannot be uploaded until the charge is confirmed.');
                }

                if ($lockedBooking->payment_screenshot_path && $lockedBooking->payment_status !== 'rejected') {
                    throw new DomainException('A payment screenshot has already been submitted and is awaiting review.');
                }

                $stored = $this->documentService->storeEncrypted(
                    $file,
                    (string) $lockedBooking->id,
                    self::DOCUMENT_TYPE
                );
                $storedPath = $stored['encrypted_path'];

                $document = $lockedBooking->documents()->create([
                    'document_type' => self::DOCUMENT_TYPE,
                    'document_label' => 'Payment Screenshot',
                    'file_path' => $stored['encrypted_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'is_verified' => false,
                ]);

                $lockedBooking->update([
                    'payment_screenshot_path' => $stored['encrypted_path'],
                    'payment_screenshot_submitted_at' => now(),
                    'payment_status' => Booking::PAYMENT_STATUS_PENDING_REVIEW,
                    'payment_reviewed_at' => null,
                    'payment_review_note' => null,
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

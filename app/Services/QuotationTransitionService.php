<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Quotation lifecycle state machine.
 *
 * Valid statuses:
 *   not_required  - Fixed-price service, no quotation needed
 *   draft         - Admin created quotation, not yet sent
 *   sent          - Quotation sent to customer for review
 *   accepted      - Customer accepted the quotation
 *   declined      - Customer declined the quotation
 *   expired       - Quotation validity period expired
 *   cancelled     - Admin cancelled the quotation
 *
 * Revision rules:
 *   - Every revision creates a new version
 *   - Previous versions remain available
 *   - Customer must approve the latest version
 *   - Acceptance locks the accepted quotation version and financial snapshot
 *   - No silent amount changes
 */
class QuotationTransitionService
{
    public const STATUS_NOT_REQUIRED = 'not_required';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SENT = 'sent';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const ALL_STATUSES = [
        self::STATUS_NOT_REQUIRED,
        self::STATUS_DRAFT,
        self::STATUS_SENT,
        self::STATUS_ACCEPTED,
        self::STATUS_DECLINED,
        self::STATUS_EXPIRED,
        self::STATUS_CANCELLED,
    ];

    /**
     * Valid transitions: from -> [allowed tos]
     */
    protected const TRANSITIONS = [
        self::STATUS_NOT_REQUIRED => [self::STATUS_DRAFT],
        self::STATUS_DRAFT => [self::STATUS_SENT, self::STATUS_CANCELLED],
        self::STATUS_SENT => [self::STATUS_ACCEPTED, self::STATUS_DECLINED, self::STATUS_EXPIRED, self::STATUS_CANCELLED],
        self::STATUS_ACCEPTED => [], // Terminal - locked version
        self::STATUS_DECLINED => [self::STATUS_DRAFT], // Can submit new draft
        self::STATUS_EXPIRED => [self::STATUS_DRAFT], // Can submit new draft
        self::STATUS_CANCELLED => [self::STATUS_DRAFT], // Can submit new draft
    ];

    public function __construct(
        protected AuditLogger $audit,
        protected BookingNotificationService $notificationService
    ) {}

    public function canTransition(Quotation $quotation, string $toStatus, ?User $actor = null): bool
    {
        $fromStatus = $quotation->status;

        if (! in_array($toStatus, self::ALL_STATUSES, true)) {
            return false;
        }

        if ($fromStatus === $toStatus) {
            return false;
        }

        $allowed = self::TRANSITIONS[$fromStatus] ?? [];

        if (! in_array($toStatus, $allowed, true)) {
            return false;
        }

        return $this->validateBusinessConditions($quotation, $fromStatus, $toStatus, $actor);
    }

    /**
     * Perform a status transition on the quotation.
     */
    public function transition(
        Quotation $quotation,
        string $toStatus,
        ?User $actor = null,
        ?string $reason = null,
        ?string $note = null
    ): Quotation {
        if (! $this->canTransition($quotation, $toStatus, $actor)) {
            throw new \InvalidArgumentException(
                "Invalid quotation transition from '{$quotation->status}' to '{$toStatus}' for quotation {$quotation->reference_number}."
            );
        }

        return DB::transaction(function () use ($quotation, $toStatus, $actor, $reason, $note): Quotation {
            $fromStatus = $quotation->status;

            // Re-fetch with lock
            $lockedQuotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();

            if ($lockedQuotation->status !== $fromStatus) {
                throw new \InvalidArgumentException(
                    "Quotation status changed concurrently from '{$fromStatus}' to '{$lockedQuotation->status}'."
                );
            }

            if (! $this->canTransition($lockedQuotation, $toStatus, $actor)) {
                throw new \InvalidArgumentException(
                    "Invalid quotation transition from '{$lockedQuotation->status}' to '{$toStatus}'."
                );
            }

            $lockedQuotation->update(['status' => $toStatus]);

            // Set timestamps based on transition
            $timestampUpdates = [];
            switch ($toStatus) {
                case self::STATUS_SENT:
                    $timestampUpdates['sent_at'] = now();
                    break;
                case self::STATUS_ACCEPTED:
                    $timestampUpdates['accepted_at'] = now();
                    break;
                case self::STATUS_DECLINED:
                    $timestampUpdates['declined_at'] = now();
                    break;
                case self::STATUS_EXPIRED:
                    $timestampUpdates['expired_at'] = now();
                    break;
            }

            if ($timestampUpdates) {
                $lockedQuotation->update($timestampUpdates);
            }

            // Record in booking status history for cross-reference
            $booking = $lockedQuotation->booking;
            if ($booking) {
                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'from_status' => $booking->status,
                    'to_status' => $this->mapQuotationToBookingStatus($toStatus),
                    'actor_type' => $actor ? $this->actorType($actor) : 'system',
                    'actor_id' => $actor?->id,
                    'actor_name' => $actor?->name ?? 'System',
                    'note' => $note ?? $reason ?? null,
                ]);

                // Update booking status if needed
                $this->syncBookingStatus($booking, $toStatus, $actor);
            }

            // Audit log
            $this->audit->log(
                'quotation.transitioned',
                $lockedQuotation,
                "Quotation {$lockedQuotation->reference_number} transitioned from '{$fromStatus}' to '{$toStatus}'.",
                [
                    'quotation_id' => $lockedQuotation->id,
                    'reference_number' => $lockedQuotation->reference_number,
                    'booking_id' => $lockedQuotation->booking_id,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'actor' => $actor?->name ?? 'system',
                    'actor_id' => $actor?->id,
                    'reason' => $reason,
                    'note' => $note,
                ]
            );

            $this->notifyTransition($lockedQuotation, $fromStatus, $toStatus, $actor, $reason, $note);

            Log::info('Quotation transitioned', [
                'quotation_id' => $lockedQuotation->id,
                'reference_number' => $lockedQuotation->reference_number,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor' => $actor?->name ?? 'system',
            ]);

            return $lockedQuotation->fresh();
        });
    }

    protected function validateBusinessConditions(Quotation $quotation, string $fromStatus, string $toStatus, ?User $actor): bool
    {
        $booking = $quotation->booking;

        switch ($toStatus) {
            case self::STATUS_DRAFT:
                // Admin creates draft
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }

                return true;

            case self::STATUS_SENT:
                // Only admin can send; must be draft
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                if ($fromStatus !== self::STATUS_DRAFT) {
                    return false;
                }
                // Must have valid total
                if ($quotation->total_payable <= 0) {
                    return false;
                }

                return true;

            case self::STATUS_ACCEPTED:
                // Only customer (booking owner) can accept
                if ($actor && $booking && $booking->user_id !== $actor->id) {
                    return false;
                }
                // Must be sent and not expired
                if ($fromStatus !== self::STATUS_SENT) {
                    return false;
                }
                if ($quotation->isExpired()) {
                    return false;
                }

                return true;

            case self::STATUS_DECLINED:
                // Only customer (booking owner) can decline
                if ($actor && $booking && $booking->user_id !== $actor->id) {
                    return false;
                }
                if ($fromStatus !== self::STATUS_SENT) {
                    return false;
                }

                return true;

            case self::STATUS_EXPIRED:
                // System or admin can expire
                return true;

            case self::STATUS_CANCELLED:
                // Admin can cancel
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }

                return true;

            default:
                return true;
        }
    }

    protected function notifyTransition(
        Quotation $quotation,
        string $fromStatus,
        string $toStatus,
        ?User $actor,
        ?string $reason,
        ?string $note
    ): void {
        $booking = $quotation->booking;

        switch ($toStatus) {
            case self::STATUS_SENT:
                if ($booking && $booking->customer_email) {
                    $this->notificationService->sendQuotationPrepared($booking, $quotation);
                }
                break;

            case self::STATUS_ACCEPTED:
                if ($booking) {
                    $this->notificationService->sendQuotationAccepted($booking, $quotation);
                }
                break;

            case self::STATUS_DECLINED:
                if ($booking) {
                    $this->notificationService->sendQuotationDeclined($booking, $quotation);
                }
                break;

            case self::STATUS_EXPIRED:
                Log::info('Quotation expired', [
                    'quotation_id' => $quotation->id,
                    'reference_number' => $quotation->reference_number,
                ]);
                break;

            default:
                break;
        }
    }

    /**
     * Map quotation status to the closest booking status for history tracking.
     */
    protected function mapQuotationToBookingStatus(string $quotationStatus): string
    {
        return match ($quotationStatus) {
            self::STATUS_SENT => 'quotation_sent',
            self::STATUS_ACCEPTED => 'quotation_accepted',
            self::STATUS_DECLINED => 'quotation_declined',
            self::STATUS_EXPIRED => 'quotation_expired',
            self::STATUS_DRAFT => 'pending',
            self::STATUS_CANCELLED => 'cancelled',
            self::STATUS_NOT_REQUIRED => 'pending',
            default => 'pending',
        };
    }

    /**
     * Sync booking status when quotation changes.
     */
    protected function syncBookingStatus(Booking $booking, string $quotationStatus, ?User $actor): void
    {
        $newBookingStatus = $this->mapQuotationToBookingStatus($quotationStatus);

        if ($booking->status !== $newBookingStatus) {
            $oldStatus = $booking->status;
            $booking->update(['status' => $newBookingStatus]);

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => $oldStatus,
                'to_status' => $newBookingStatus,
                'actor_type' => $actor ? $this->actorType($actor) : 'system',
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'System',
                'note' => 'Booking status synced from quotation transition.',
            ]);
        }
    }

    protected function actorType(?User $actor): string
    {
        if (! $actor) {
            return 'system';
        }

        if ($actor->isAdmin()) {
            return 'admin';
        }

        return 'customer';
    }
}

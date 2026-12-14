<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Refund lifecycle state machine.
 *
 * Valid statuses:
 *   not_applicable      - No refund applicable (e.g., service not paid)
 *   requested           - Customer requested refund, awaiting review
 *   under_review        - Admin reviewing the refund request
 *   approved            - Admin approved the refund
 *   processing          - Refund being processed via gateway
 *   partially_refunded  - Partial refund issued
 *   refunded            - Full refund completed
 *   rejected            - Refund request rejected
 *   failed              - Refund processing failed
 *
 * Rules:
 *   - Refund must always reference an original payment
 *   - Refund amount cannot exceed eligible captured amount
 *   - Duplicate refunds must be prevented
 *   - Every refund must have a reason
 *   - Every refund decision must be auditable
 *   - Gateway refund confirmation must be reconciled
 *   - Reversals require correction records, not silent edits
 */
class RefundTransitionService
{
    public const STATUS_NOT_APPLICABLE = 'not_applicable';

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_FAILED = 'failed';

    public const ALL_STATUSES = [
        self::STATUS_NOT_APPLICABLE,
        self::STATUS_REQUESTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_PROCESSING,
        self::STATUS_PARTIALLY_REFUNDED,
        self::STATUS_REFUNDED,
        self::STATUS_REJECTED,
        self::STATUS_FAILED,
    ];

    /**
     * Valid transitions: from -> [allowed tos]
     */
    protected const TRANSITIONS = [
        self::STATUS_NOT_APPLICABLE => [self::STATUS_REQUESTED],
        self::STATUS_REQUESTED => [self::STATUS_UNDER_REVIEW, self::STATUS_REJECTED],
        self::STATUS_UNDER_REVIEW => [self::STATUS_APPROVED, self::STATUS_REJECTED],
        self::STATUS_APPROVED => [self::STATUS_PROCESSING, self::STATUS_REJECTED],
        self::STATUS_PROCESSING => [self::STATUS_PARTIALLY_REFUNDED, self::STATUS_REFUNDED, self::STATUS_FAILED],
        self::STATUS_PARTIALLY_REFUNDED => [self::STATUS_REFUNDED, self::STATUS_FAILED],
        self::STATUS_REFUNDED => [], // Terminal
        self::STATUS_REJECTED => [self::STATUS_REQUESTED], // Can re-request
        self::STATUS_FAILED => [self::STATUS_PROCESSING, self::STATUS_REJECTED], // Retry
    ];

    public function __construct(
        protected AuditLogger $audit,
        protected BookingNotificationService $notificationService
    ) {}

    public function canTransition(Refund $refund, string $toStatus, ?User $actor = null, ?string $reason = null): bool
    {
        $fromStatus = $refund->status;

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

        return $this->validateBusinessConditions($refund, $fromStatus, $toStatus, $actor, $reason);
    }

    public function transition(
        Refund $refund,
        string $toStatus,
        ?User $actor = null,
        ?string $reason = null,
        ?string $note = null
    ): Refund {
        if (! $this->canTransition($refund, $toStatus, $actor, $reason)) {
            throw new \InvalidArgumentException(
                "Invalid refund transition from '{$refund->status}' to '{$toStatus}' for refund #{$refund->id}."
            );
        }

        return DB::transaction(function () use ($refund, $toStatus, $actor, $reason, $note): Refund {
            $fromStatus = $refund->status;

            $lockedRefund = Refund::whereKey($refund->id)->lockForUpdate()->firstOrFail();

            if ($lockedRefund->status !== $fromStatus) {
                throw new \InvalidArgumentException(
                    "Refund status changed concurrently from '{$fromStatus}' to '{$lockedRefund->status}'."
                );
            }

            if (! $this->canTransition($lockedRefund, $toStatus, $actor, $reason)) {
                throw new \InvalidArgumentException(
                    "Invalid refund transition from '{$lockedRefund->status}' to '{$toStatus}'."
                );
            }

            $lockedRefund->update(['status' => $toStatus]);

            // Set timestamps
            $timestampUpdates = [];
            switch ($toStatus) {
                case self::STATUS_UNDER_REVIEW:
                    break;
                case self::STATUS_APPROVED:
                    $timestampUpdates['approved_at'] = now();
                    $timestampUpdates['approved_by'] = $actor?->id;
                    break;
                case self::STATUS_PROCESSING:
                    break;
                case self::STATUS_REFUNDED:
                case self::STATUS_PARTIALLY_REFUNDED:
                    $timestampUpdates['completed_at'] = now();
                    break;
                case self::STATUS_REJECTED:
                    $timestampUpdates['approved_by'] = $actor?->id;
                    $timestampUpdates['approved_at'] = now();
                    break;
                case self::STATUS_FAILED:
                    break;
            }

            if ($timestampUpdates) {
                $lockedRefund->update($timestampUpdates);
            }

            // Update booking refund_status for cross-reference
            $booking = $lockedRefund->booking;
            if ($booking) {
                $bookingStatus = $this->mapRefundToBookingStatus($toStatus);
                $booking->update(['refund_status' => $bookingStatus]);

                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'from_status' => $booking->status,
                    'to_status' => $bookingStatus,
                    'actor_type' => $actor ? $this->actorType($actor) : 'system',
                    'actor_id' => $actor?->id,
                    'actor_name' => $actor?->name ?? 'System',
                    'note' => $note ?? $reason ?? null,
                ]);
            }

            // Audit log
            $this->audit->log(
                'refund.transitioned',
                $lockedRefund,
                "Refund #{$lockedRefund->id} transitioned from '{$fromStatus}' to '{$toStatus}'.",
                [
                    'refund_id' => $lockedRefund->id,
                    'booking_id' => $lockedRefund->booking_id,
                    'tracking_code' => $booking?->tracking_code,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'actor' => $actor?->name ?? 'system',
                    'actor_id' => $actor?->id,
                    'reason' => $reason,
                    'note' => $note,
                    'amount' => $lockedRefund->refund_amount,
                ]
            );

            $this->notifyTransition($lockedRefund, $fromStatus, $toStatus, $actor, $reason, $note);

            Log::info('Refund transitioned', [
                'refund_id' => $lockedRefund->id,
                'booking_id' => $lockedRefund->booking_id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor' => $actor?->name ?? 'system',
            ]);

            return $lockedRefund->fresh();
        });
    }

    protected function validateBusinessConditions(Refund $refund, string $fromStatus, string $toStatus, ?User $actor, ?string $reason = null): bool
    {
        $booking = $refund->booking;

        switch ($toStatus) {
            case self::STATUS_UNDER_REVIEW:
                // Admin picks up a requested refund for review
                return true;

            case self::STATUS_APPROVED:
                // Only admin can approve
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                // Must have a valid refund amount
                if ($refund->refund_amount <= 0) {
                    return false;
                }
                // Cannot exceed captured amount
                $capturedAmount = $booking?->total_amount ?? 0;
                if ($refund->refund_amount > $capturedAmount) {
                    return false;
                }

                return true;

            case self::STATUS_REJECTED:
                // Only admin can reject; requires reason
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                if (! $reason) {
                    return false;
                }

                return true;

            case self::STATUS_PROCESSING:
                // Only after approval or retry after failure
                if (! in_array($fromStatus, [self::STATUS_APPROVED, self::STATUS_FAILED], true)) {
                    return false;
                }

                return true;

            case self::STATUS_REFUNDED:
            case self::STATUS_PARTIALLY_REFUNDED:
                // Only after processing
                if (! in_array($fromStatus, [self::STATUS_PROCESSING], true)) {
                    return false;
                }

                return true;

            case self::STATUS_FAILED:
                // Can fail from processing
                return true;

            default:
                return true;
        }
    }

    protected function notifyTransition(
        Refund $refund,
        string $fromStatus,
        string $toStatus,
        ?User $actor,
        ?string $reason,
        ?string $note
    ): void {
        $booking = $refund->booking;

        switch ($toStatus) {
            case self::STATUS_APPROVED:
                if ($booking && $booking->customer_email) {
                    $this->notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $note ?? 'Your refund request has been approved.'
                    );
                }
                break;

            case self::STATUS_REJECTED:
                if ($booking && $booking->customer_email) {
                    $this->notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $reason ?? 'Your refund request was rejected.'
                    );
                }
                break;

            case self::STATUS_REFUNDED:
            case self::STATUS_PARTIALLY_REFUNDED:
                if ($booking && $booking->customer_email) {
                    $this->notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $note ?? 'Your refund has been processed.'
                    );
                }
                break;

            case self::STATUS_FAILED:
                if ($booking && $booking->customer_email) {
                    $this->notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $reason ?? 'Your refund could not be processed.'
                    );
                }
                break;

            default:
                break;
        }
    }

    protected function mapRefundToBookingStatus(string $refundStatus): string
    {
        return match ($refundStatus) {
            self::STATUS_REQUESTED => 'refund_requested',
            self::STATUS_UNDER_REVIEW => 'refund_under_review',
            self::STATUS_APPROVED => 'refund_approved',
            self::STATUS_PROCESSING => 'refund_processing',
            self::STATUS_REFUNDED => 'refund_completed',
            self::STATUS_PARTIALLY_REFUNDED => 'refund_partially_refunded',
            self::STATUS_REJECTED => 'refund_rejected',
            self::STATUS_FAILED => 'refund_failed',
            self::STATUS_NOT_APPLICABLE => 'refund_not_applicable',
            default => 'pending',
        };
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

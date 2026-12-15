<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Payment lifecycle state machine.
 *
 * Valid statuses:
 *   not_required          - No payment needed (e.g., free service)
 *   created               - Payment order created in gateway
 *   pending               - Payment awaiting customer action
 *   pending_review        - Payment evidence waiting for review
 *   approved              - Payment evidence approved, awaiting settlement
 *   processing            - Payment being processed by gateway
 *   paid                  - Payment confirmed and settled
 *   failed                - Payment failed
 *   cancelled             - Payment cancelled by customer or system
 *   partially_refunded    - Partial refund issued
 *   refunded              - Full refund issued
 *   reconciliation_required - Gateway and internal records disagree
 *
 * Every transition is validated, recorded, audited, and transaction-safe.
 */
class PaymentTransitionService
{
    public const STATUS_NOT_REQUIRED = 'not_required';

    public const STATUS_CREATED = 'created';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_RECONCILIATION_REQUIRED = 'reconciliation_required';

    public const ALL_STATUSES = [
        self::STATUS_NOT_REQUIRED,
        self::STATUS_CREATED,
        self::STATUS_PENDING,
        self::STATUS_PENDING_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_PROCESSING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_EXPIRED,
        self::STATUS_CANCELLED,
        self::STATUS_PARTIALLY_REFUNDED,
        self::STATUS_REFUNDED,
        self::STATUS_RECONCILIATION_REQUIRED,
    ];

    /**
     * Valid transitions: from -> [allowed tos]
     */
    protected const TRANSITIONS = [
        self::STATUS_NOT_REQUIRED => [self::STATUS_CREATED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_CREATED => [self::STATUS_PENDING, self::STATUS_CANCELLED, self::STATUS_FAILED, self::STATUS_EXPIRED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_PENDING => [self::STATUS_PROCESSING, self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_CANCELLED, self::STATUS_EXPIRED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_PENDING_REVIEW => [self::STATUS_PROCESSING, self::STATUS_APPROVED, self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_CANCELLED, self::STATUS_EXPIRED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_APPROVED => [self::STATUS_PROCESSING, self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_CANCELLED, self::STATUS_EXPIRED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_PROCESSING => [self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_CANCELLED, self::STATUS_EXPIRED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_PAID => [self::STATUS_PARTIALLY_REFUNDED, self::STATUS_REFUNDED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_FAILED => [self::STATUS_CREATED, self::STATUS_CANCELLED, self::STATUS_RECONCILIATION_REQUIRED], // Retry
        // An expired gateway order may be paid by a late confirmation, may be
        // retried with a fresh order, or may be held for reconciliation. It
        // may never silently become "failed": the expiry is the recorded
        // cause of the gateway outcome.
        self::STATUS_EXPIRED => [self::STATUS_CREATED, self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_CANCELLED => [self::STATUS_CREATED, self::STATUS_RECONCILIATION_REQUIRED], // Retry
        self::STATUS_PARTIALLY_REFUNDED => [self::STATUS_REFUNDED, self::STATUS_RECONCILIATION_REQUIRED],
        self::STATUS_REFUNDED => [self::STATUS_RECONCILIATION_REQUIRED],
        // Reconciliation is sticky: only a verified refund, or an explicit
        // operator resolution, may move a booking out of this hold.
        self::STATUS_RECONCILIATION_REQUIRED => [self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_PARTIALLY_REFUNDED, self::STATUS_REFUNDED],
    ];

    public function __construct(
        protected AuditLogger $audit
    ) {}

    public function canTransition(Booking $booking, string $toStatus, ?User $actor = null, ?string $reason = null): bool
    {
        $fromStatus = $booking->payment_status;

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

        return $this->validateBusinessConditions($booking, $fromStatus, $toStatus, $actor, $reason);
    }

    public function transition(
        Booking $booking,
        string $toStatus,
        ?User $actor = null,
        ?string $reason = null,
        ?string $note = null
    ): Booking {
        if (! $this->canTransition($booking, $toStatus, $actor, $reason)) {
            throw new \InvalidArgumentException(
                "Invalid payment transition from '{$booking->payment_status}' to '{$toStatus}' for booking {$booking->tracking_code}."
            );
        }

        return DB::transaction(function () use ($booking, $toStatus, $actor, $reason, $note): Booking {
            $fromStatus = $booking->payment_status;

            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($lockedBooking->payment_status !== $fromStatus) {
                throw new \InvalidArgumentException(
                    "Payment status changed concurrently from '{$fromStatus}' to '{$lockedBooking->payment_status}'."
                );
            }

            if (! $this->canTransition($lockedBooking, $toStatus, $actor)) {
                throw new \InvalidArgumentException(
                    "Invalid payment transition from '{$lockedBooking->payment_status}' to '{$toStatus}'."
                );
            }

            $lockedBooking->update(['payment_status' => $toStatus]);

            // Record in booking status history as well for cross-reference
            BookingStatusHistory::create([
                'booking_id' => $lockedBooking->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor_type' => $actor ? $this->actorType($actor) : 'system',
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'System',
                'note' => $note ?? $reason ?? null,
            ]);

            // Audit log
            $this->audit->log(
                'payment.transitioned',
                $lockedBooking,
                "Payment for booking {$lockedBooking->tracking_code} transitioned from '{$fromStatus}' to '{$toStatus}'.",
                [
                    'booking_id' => $lockedBooking->id,
                    'tracking_code' => $lockedBooking->tracking_code,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'actor' => $actor?->name ?? 'system',
                    'actor_id' => $actor?->id,
                    'reason' => $reason,
                    'note' => $note,
                ]
            );

            $this->notifyTransition($lockedBooking, $fromStatus, $toStatus, $actor, $reason, $note);

            Log::info('Payment transitioned', [
                'booking_id' => $lockedBooking->id,
                'tracking_code' => $lockedBooking->tracking_code,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor' => $actor?->name ?? 'system',
            ]);

            return $lockedBooking->fresh();
        });
    }

    protected function validateBusinessConditions(Booking $booking, string $fromStatus, string $toStatus, ?User $actor, ?string $reason = null): bool
    {
        switch ($toStatus) {
            case self::STATUS_CREATED:
                // Only system or admin can create a payment order
                if ($actor && ! $actor->isAdmin() && $actor !== $booking->user) {
                    return false;
                }
                // Requires a quotation if it's a manual-quote service
                if ($booking->service?->requiresManualQuote() && ! $booking->quotation?->isAccepted()) {
                    return false;
                }

                return true;

            case self::STATUS_PENDING:
                return true; // System creates pending when order is placed

            case self::STATUS_PROCESSING:
                return true; // Gateway is processing

            case self::STATUS_PAID:
                // Payment must be verified via gateway webhook, not frontend
                // Actor should typically be 'system' (webhook)
                if ($fromStatus === self::STATUS_RECONCILIATION_REQUIRED) {
                    // A reconciliation hold is never cleared by an ordinary
                    // gateway event. Only an explicit operator resolution
                    // (an admin acting on the mismatch) may close it.
                    return $actor !== null && $actor->isAdmin();
                }

                return true;

            case self::STATUS_FAILED:
                if ($fromStatus === self::STATUS_RECONCILIATION_REQUIRED) {
                    // Same rule as the paid transition: a late failure event
                    // must not downgrade an unresolved mismatch.
                    return $actor !== null && $actor->isAdmin();
                }

                return true;

            case self::STATUS_CANCELLED:
                // Customer or admin can cancel a pending payment
                return true;

            case self::STATUS_PARTIALLY_REFUNDED:
            case self::STATUS_REFUNDED:
                // A verified Cashfree refund may complete a booking that was
                // previously held for reconciliation. The transition itself is
                // only invoked by RefundService after gateway evidence and
                // amount/currency/order/payment/refund-id validation.
                if (! in_array($fromStatus, [
                    self::STATUS_PAID,
                    self::STATUS_PARTIALLY_REFUNDED,
                    self::STATUS_RECONCILIATION_REQUIRED,
                ], true)) {
                    return false;
                }

                return true;

            case self::STATUS_RECONCILIATION_REQUIRED:
                // Admin or system flags reconciliation issues
                return true;

            default:
                return true;
        }
    }

    protected function notifyTransition(
        Booking $booking,
        string $fromStatus,
        string $toStatus,
        ?User $actor,
        ?string $reason,
        ?string $note
    ): void {
        $notificationService = app(BookingNotificationService::class);

        switch ($toStatus) {
            case self::STATUS_PAID:
                if ($booking->customer_email) {
                    $notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $note ?? 'Your payment has been confirmed.'
                    );
                }
                break;

            case self::STATUS_FAILED:
                if ($booking->customer_email) {
                    $notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $reason ?? 'Your payment could not be processed.'
                    );
                }
                break;

            case self::STATUS_CANCELLED:
                if ($booking->customer_email) {
                    $notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $reason ?? 'Your payment was cancelled.'
                    );
                }
                break;

            case self::STATUS_REFUNDED:
            case self::STATUS_PARTIALLY_REFUNDED:
                // The refund lifecycle owns the refund customer email. It is
                // dispatched after the refund transaction commits, so a rolled
                // back refund never leaves a "refund processed" email behind
                // and the customer never receives a second copy for the same
                // refund outcome.
                break;

            default:
                break;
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

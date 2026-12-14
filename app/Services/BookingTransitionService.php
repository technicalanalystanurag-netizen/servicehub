<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Booking lifecycle state machine.
 *
 * Valid statuses:
 *   pending          - Booking created, awaiting admin review
 *   under_review     - Admin is reviewing the booking request
 *   approved         - Admin approved the booking (quotation may follow)
 *   rejected         - Admin rejected the booking request
 *   cancelled        - Booking cancelled (by customer, admin, or system)
 *   completed        - Work completed and delivered
 *
 * Every transition is validated, recorded in BookingStatusHistory,
 * written to the audit log, and wrapped in a database transaction.
 */
class BookingTransitionService
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_COMPLETED = 'completed';

    public const ALL_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
        self::STATUS_COMPLETED,
    ];

    /**
     * Valid transitions: from -> [allowed tos]
     */
    protected const TRANSITIONS = [
        self::STATUS_PENDING => [
            self::STATUS_UNDER_REVIEW,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ],
        self::STATUS_UNDER_REVIEW => [
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ],
        self::STATUS_APPROVED => [
            self::STATUS_CANCELLED,
            self::STATUS_COMPLETED,
        ],
        self::STATUS_REJECTED => [
            self::STATUS_PENDING, // Allow re-submission
        ],
        self::STATUS_CANCELLED => [
            self::STATUS_PENDING, // Allow re-booking
        ],
        self::STATUS_COMPLETED => [], // Terminal state
    ];

    public function __construct(
        protected AuditLogger $audit
    ) {}

    /**
     * Check whether a transition from the booking's current status to $toStatus
     * is valid, without performing it.
     */
    public function canTransition(Booking $booking, string $toStatus, ?User $actor = null, ?string $reason = null): bool
    {
        $fromStatus = $booking->status;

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

    /**
     * Perform a status transition on the booking.
     *
     * @throws \InvalidArgumentException if the transition is invalid
     * @throws ModelNotFoundException if booking not found
     */
    public function transition(
        Booking $booking,
        string $toStatus,
        ?User $actor = null,
        ?string $reason = null,
        ?string $note = null
    ): Booking {
        if (! $this->canTransition($booking, $toStatus, $actor, $reason)) {
            throw new \InvalidArgumentException(
                "Invalid transition from '{$booking->status}' to '{$toStatus}' for booking {$booking->tracking_code}."
            );
        }

        return DB::transaction(function () use ($booking, $toStatus, $actor, $reason, $note): Booking {
            $fromStatus = $booking->status;

            // Re-fetch with lock to prevent concurrent transitions
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($lockedBooking->status !== $fromStatus) {
                throw new \InvalidArgumentException(
                    "Booking status changed concurrently from '{$fromStatus}' to '{$lockedBooking->status}'."
                );
            }

            if (! $this->canTransition($lockedBooking, $toStatus, $actor, $reason)) {
                throw new \InvalidArgumentException(
                    "Invalid transition from '{$lockedBooking->status}' to '{$toStatus}' for booking {$lockedBooking->tracking_code}."
                );
            }

            // Perform the status change
            $lockedBooking->update(['status' => $toStatus]);

            // Record status history
            BookingStatusHistory::create([
                'booking_id' => $lockedBooking->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor_type' => $actor ? $this->actorType($actor) : 'system',
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'System',
                'note' => $note ?? $reason ?? null,
            ]);

            // Write audit log
            $this->audit->log(
                'booking.transitioned',
                $lockedBooking,
                "Booking {$lockedBooking->tracking_code} transitioned from '{$fromStatus}' to '{$toStatus}'.",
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

            // Trigger notifications
            $this->notifyTransition($lockedBooking, $fromStatus, $toStatus, $actor, $reason, $note);

            Log::info('Booking transitioned', [
                'booking_id' => $lockedBooking->id,
                'tracking_code' => $lockedBooking->tracking_code,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor' => $actor?->name ?? 'system',
            ]);

            return $lockedBooking->fresh();
        });
    }

    /**
     * Validate business-specific conditions for a transition.
     */
    protected function validateBusinessConditions(Booking $booking, string $fromStatus, string $toStatus, ?User $actor, ?string $reason = null): bool
    {
        switch ($toStatus) {
            case self::STATUS_UNDER_REVIEW:
                // Only admins can move to under_review
                if (! $actor || ! $actor->isAdmin()) {
                    return false;
                }

                return true;

            case self::STATUS_APPROVED:
                // Only admins can approve
                if (! $actor || ! $actor->isAdmin()) {
                    return false;
                }
                // Cannot approve if payment is required but not yet paid
                if ($booking->payment_status === 'pending_review' && $booking->service && ! $booking->service->hasApprovedCafeCharge()) {
                    return false;
                }

                return true;

            case self::STATUS_REJECTED:
                // Only admins can reject; requires a reason
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                if (! $reason) {
                    return false;
                }

                return true;

            case self::STATUS_CANCELLED:
                // Customer, admin, or system can cancel
                return true;

            case self::STATUS_COMPLETED:
                // Only admins can complete; requires work to be finished
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                if ($booking->proof_status !== 'approved' && $booking->status !== 'completion_review') {
                    return false;
                }

                return true;

            case self::STATUS_PENDING:
                // Re-submission from rejected/cancelled
                return true;

            default:
                return true;
        }
    }

    /**
     * Trigger notifications based on the transition.
     */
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
            case self::STATUS_UNDER_REVIEW:
                break;

            case self::STATUS_APPROVED:
                // Notify customer of approval
                if ($booking->customer_email) {
                    $notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $note ?? 'Your booking request has been approved.'
                    );
                }
                break;

            case self::STATUS_REJECTED:
                if ($booking->customer_email) {
                    $notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $reason ?? 'Your booking request was rejected.'
                    );
                }
                break;

            case self::STATUS_CANCELLED:
                if ($booking->customer_email) {
                    $notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $reason ?? 'Your booking was cancelled.'
                    );
                }
                break;

            case self::STATUS_COMPLETED:
                if ($booking->customer_email) {
                    $notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, 'Your service has been completed.'
                    );
                }
                break;

            default:
                break;
        }
    }

    /**
     * Determine the actor type string for history recording.
     */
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

<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\OperatorBooking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Work lifecycle state machine (operator-side).
 *
 * Valid statuses:
 *   not_assigned       - Booking not yet assigned to any operator
 *   assigned           - Booking assigned to operator, awaiting acceptance
 *   accepted           - Operator accepted the assignment
 *   in_progress        - Operator started working
 *   needs_info         - Operator needs additional documents/info from customer
 *   completion_review  - Operator submitted proof, awaiting admin review
 *   correction_requested - Admin sent proof back for corrections
 *   delivered          - Work delivered to customer
 *   closed             - Case closed after customer acknowledgement
 *
 * Operator actions are restricted to their assigned bookings only.
 * Admin can transition any booking.
 */
class WorkTransitionService
{
    public const STATUS_NOT_ASSIGNED = 'not_assigned';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_NEEDS_INFO = 'needs_info';

    public const STATUS_COMPLETION_REVIEW = 'completion_review';

    public const STATUS_CORRECTION_REQUESTED = 'correction_requested';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CLOSED = 'closed';

    public const ALL_STATUSES = [
        self::STATUS_NOT_ASSIGNED,
        self::STATUS_ASSIGNED,
        self::STATUS_ACCEPTED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_NEEDS_INFO,
        self::STATUS_COMPLETION_REVIEW,
        self::STATUS_CORRECTION_REQUESTED,
        self::STATUS_DELIVERED,
        self::STATUS_CLOSED,
    ];

    /**
     * Valid transitions: from -> [allowed tos]
     */
    protected const TRANSITIONS = [
        self::STATUS_NOT_ASSIGNED => [self::STATUS_ASSIGNED],
        self::STATUS_ASSIGNED => [self::STATUS_ACCEPTED, self::STATUS_NOT_ASSIGNED],
        self::STATUS_ACCEPTED => [self::STATUS_IN_PROGRESS, self::STATUS_NEEDS_INFO],
        self::STATUS_IN_PROGRESS => [self::STATUS_COMPLETION_REVIEW, self::STATUS_NEEDS_INFO],
        self::STATUS_NEEDS_INFO => [self::STATUS_IN_PROGRESS, self::STATUS_ACCEPTED],
        self::STATUS_COMPLETION_REVIEW => [self::STATUS_CORRECTION_REQUESTED, self::STATUS_DELIVERED],
        self::STATUS_CORRECTION_REQUESTED => [self::STATUS_IN_PROGRESS, self::STATUS_COMPLETION_REVIEW],
        self::STATUS_DELIVERED => [self::STATUS_CLOSED],
        self::STATUS_CLOSED => [], // Terminal state
    ];

    public function __construct(
        protected AuditLogger $audit,
        protected BookingNotificationService $notificationService
    ) {}

    /**
     * Check whether an operator can perform this transition.
     * Operators can only act on their own assigned bookings.
     */
    public function canTransition(
        Booking $booking,
        string $toStatus,
        ?User $actor = null,
        string $actorRole = 'admin', // 'admin', 'operator', 'customer', 'system'
        ?int $operatorId = null
    ): bool {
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

        // Role-based permissions
        switch ($toStatus) {
            case self::STATUS_ASSIGNED:
                // Only admin can assign
                if ($actorRole !== 'admin') {
                    return false;
                }
                break;

            case self::STATUS_ACCEPTED:
                // Only the assigned operator can accept
                if ($actorRole !== 'operator') {
                    return false;
                }
                $opId = $operatorId ?? ($actor?->id);
                if ($opId && $this->isAssignedOperator($booking, $opId)) {
                    return true;
                }

                return false;

            case self::STATUS_IN_PROGRESS:
                // Only the assigned operator can start work
                if ($actorRole !== 'operator') {
                    return false;
                }
                $opId = $operatorId ?? ($actor?->id);
                if ($opId && $this->isAssignedOperator($booking, $opId)) {
                    return true;
                }

                return false;

            case self::STATUS_NEEDS_INFO:
                // Operator can request more info; admin can mark needs_info
                if (! in_array($actorRole, ['operator', 'admin'], true)) {
                    return false;
                }
                break;

            case self::STATUS_COMPLETION_REVIEW:
                // Only operator can submit for review
                if ($actorRole !== 'operator') {
                    return false;
                }
                if ($actor && $this->isAssignedOperator($booking, $actor->id)) {
                    return true;
                }

                return false;

            case self::STATUS_CORRECTION_REQUESTED:
                // Only admin can request corrections
                if ($actorRole !== 'admin') {
                    return false;
                }
                break;

            case self::STATUS_DELIVERED:
                // Only admin can mark delivered
                if ($actorRole !== 'admin') {
                    return false;
                }
                break;

            case self::STATUS_CLOSED:
                // Only admin can close
                if ($actorRole !== 'admin') {
                    return false;
                }
                break;

            default:
                break;
        }

        return $this->validateBusinessConditions($booking, $toStatus, $actor, $actorRole);
    }

    public function transition(
        Booking $booking,
        string $toStatus,
        ?User $actor = null,
        string $actorRole = 'admin',
        ?int $operatorId = null,
        ?string $reason = null,
        ?string $note = null
    ): Booking {
        if (! $this->canTransition($booking, $toStatus, $actor, $actorRole, $operatorId)) {
            throw new \InvalidArgumentException(
                "Invalid work transition from '{$booking->status}' to '{$toStatus}' for booking {$booking->tracking_code} (actor role: {$actorRole})."
            );
        }

        return DB::transaction(function () use ($booking, $toStatus, $actor, $actorRole, $reason, $note): Booking {
            $fromStatus = $booking->status;

            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($lockedBooking->status !== $fromStatus) {
                throw new \InvalidArgumentException(
                    "Work status changed concurrently from '{$fromStatus}' to '{$lockedBooking->status}'."
                );
            }

            if (! $this->canTransition($lockedBooking, $toStatus, $actor, $actorRole)) {
                throw new \InvalidArgumentException(
                    "Invalid work transition from '{$lockedBooking->status}' to '{$toStatus}'."
                );
            }

            // Update operator booking assignment if applicable
            if ($actorRole === 'operator' && $actor && in_array($toStatus, [self::STATUS_ACCEPTED, self::STATUS_IN_PROGRESS], true)) {
                $this->updateOperatorAssignment($lockedBooking, $actor->id, $toStatus);
            }

            $lockedBooking->update(['status' => $toStatus]);

            // Set timestamps
            $timestampUpdates = [];
            switch ($toStatus) {
                case self::STATUS_ACCEPTED:
                    $timestampUpdates['provider_responded_at'] = now();
                    break;
                case self::STATUS_IN_PROGRESS:
                    // Operator started work
                    break;
                case self::STATUS_COMPLETION_REVIEW:
                    // Operator submitted proof
                    break;
                case self::STATUS_DELIVERED:
                    $timestampUpdates['completed_at'] = now();
                    break;
                case self::STATUS_CLOSED:
                    break;
            }

            if ($timestampUpdates) {
                $lockedBooking->update($timestampUpdates);
            }

            // Record status history
            BookingStatusHistory::create([
                'booking_id' => $lockedBooking->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor_type' => $actorRole,
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'System',
                'note' => $note ?? $reason ?? null,
            ]);

            // Audit log
            $this->audit->log(
                'work.transitioned',
                $lockedBooking,
                "Work for booking {$lockedBooking->tracking_code} transitioned from '{$fromStatus}' to '{$toStatus}'.",
                [
                    'booking_id' => $lockedBooking->id,
                    'tracking_code' => $lockedBooking->tracking_code,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'actor_role' => $actorRole,
                    'actor' => $actor?->name ?? 'system',
                    'actor_id' => $actor?->id,
                    'reason' => $reason,
                    'note' => $note,
                ]
            );

            $this->notifyTransition($lockedBooking, $fromStatus, $toStatus, $actor, $actorRole, $reason, $note);

            Log::info('Work transitioned', [
                'booking_id' => $lockedBooking->id,
                'tracking_code' => $lockedBooking->tracking_code,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor_role' => $actorRole,
                'actor' => $actor?->name ?? 'system',
            ]);

            return $lockedBooking->fresh();
        });
    }

    protected function validateBusinessConditions(
        Booking $booking,
        string $toStatus,
        ?User $actor,
        string $actorRole
    ): bool {
        switch ($toStatus) {
            case self::STATUS_ASSIGNED:
                // Must have an operator assigned via OperatorBooking
                return true; // Assignment is handled separately

            case self::STATUS_ACCEPTED:
                // Must be assigned status
                if ($booking->status !== self::STATUS_ASSIGNED) {
                    return false;
                }

                return true;

            case self::STATUS_IN_PROGRESS:
                // Must be accepted first
                if (! in_array($booking->status, [self::STATUS_ACCEPTED, self::STATUS_NEEDS_INFO], true)) {
                    return false;
                }

                return true;

            case self::STATUS_COMPLETION_REVIEW:
                // Must be in_progress
                if ($booking->status !== self::STATUS_IN_PROGRESS) {
                    return false;
                }

                return true;

            case self::STATUS_DELIVERED:
                // Must be completion_review and approved
                if ($booking->status !== self::STATUS_COMPLETION_REVIEW && $booking->proof_status !== 'approved') {
                    return false;
                }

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
        string $actorRole,
        ?string $reason,
        ?string $note
    ): void {
        switch ($toStatus) {
            case self::STATUS_ASSIGNED:
                if ($booking->customer_email) {
                    $this->notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $note ?? 'An operator has been assigned to your booking.'
                    );
                }
                break;

            case self::STATUS_IN_PROGRESS:
                if ($booking->customer_email) {
                    $this->notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, 'Your service is being processed.'
                    );
                }
                break;

            case self::STATUS_NEEDS_INFO:
                if ($booking->customer_email) {
                    $this->notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, $note ?? 'Additional information or documents are required.'
                    );
                }
                break;

            case self::STATUS_COMPLETION_REVIEW:
                Log::info('Work submitted for review', [
                    'booking_id' => $booking->id,
                    'tracking_code' => $booking->tracking_code,
                ]);
                break;

            case self::STATUS_DELIVERED:
                if ($booking->customer_email) {
                    $this->notificationService->sendCustomerStatusUpdate(
                        $booking, $fromStatus, $toStatus, 'Your service has been completed and delivered.'
                    );
                }
                break;

            case self::STATUS_CLOSED:
                Log::info('Work closed', [
                    'booking_id' => $booking->id,
                    'tracking_code' => $booking->tracking_code,
                ]);
                break;

            default:
                break;
        }
    }

    protected function isAssignedOperator(Booking $booking, int $operatorId): bool
    {
        return $booking->operatorAssignments()
            ->where('operator_id', $operatorId)
            ->exists();
    }

    protected function updateOperatorAssignment(Booking $booking, int $operatorId, string $toStatus): void
    {
        $assignment = $booking->operatorAssignments()
            ->where('operator_id', $operatorId)
            ->whereIn('status', ['pending', 'accepted'])
            ->first();

        if ($assignment) {
            $newStatus = $toStatus === self::STATUS_ACCEPTED ? 'accepted' : 'in_progress';
            $assignment->update(['status' => $newStatus]);

            if ($newStatus === 'accepted') {
                $assignment->update(['accepted_at' => now()]);
            }
        }
    }
}

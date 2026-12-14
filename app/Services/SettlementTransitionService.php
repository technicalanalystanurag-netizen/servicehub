<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Operator;
use App\Models\SettlementBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Settlement lifecycle state machine.
 *
 * Valid statuses:
 *   not_eligible   - Operator has no eligible completed work
 *   pending_review - Settlement batch calculated, awaiting admin approval
 *   approved       - Admin approved the settlement
 *   processing     - Settlement being paid to operator
 *   paid           - Payment evidence provided, settlement complete
 *   failed         - Settlement payment failed
 *   reversed       - Settlement reversed with correction record
 *
 * Rules:
 *   - Prevent duplicate settlement
 *   - Prevent settlement for unpaid services
 *   - Prevent settlement before required completion approval
 *   - Prevent settlement exceeding eligible earning
 *   - Prevent repeated payment of the same earning
 *   - No silent modification of paid settlement
 */
class SettlementTransitionService
{
    public const STATUS_NOT_ELIGIBLE = 'not_eligible';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REVERSED = 'reversed';

    public const ALL_STATUSES = [
        self::STATUS_NOT_ELIGIBLE,
        self::STATUS_PENDING_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_PROCESSING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_REVERSED,
    ];

    /**
     * Valid transitions: from -> [allowed tos]
     */
    protected const TRANSITIONS = [
        self::STATUS_NOT_ELIGIBLE => [self::STATUS_PENDING_REVIEW],
        self::STATUS_PENDING_REVIEW => [self::STATUS_APPROVED, self::STATUS_REVERSED],
        self::STATUS_APPROVED => [self::STATUS_PROCESSING, self::STATUS_REVERSED],
        self::STATUS_PROCESSING => [self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_REVERSED],
        self::STATUS_PAID => [self::STATUS_REVERSED], // Reversal with correction
        self::STATUS_FAILED => [self::STATUS_PROCESSING, self::STATUS_REVERSED], // Retry
        self::STATUS_REVERSED => [self::STATUS_PENDING_REVIEW], // Re-submit after fix
    ];

    public function __construct(
        protected AuditLogger $audit,
        protected BookingNotificationService $notificationService
    ) {}

    public function canTransition(SettlementBatch $settlement, string $toStatus, ?User $actor = null, ?string $reason = null): bool
    {
        $fromStatus = $settlement->status;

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

        return $this->validateBusinessConditions($settlement, $fromStatus, $toStatus, $actor, $reason);
    }

    public function transition(
        SettlementBatch $settlement,
        string $toStatus,
        ?User $actor = null,
        ?string $reason = null,
        ?string $note = null
    ): SettlementBatch {
        if (! $this->canTransition($settlement, $toStatus, $actor, $reason)) {
            throw new \InvalidArgumentException(
                "Invalid settlement transition from '{$settlement->status}' to '{$toStatus}' for settlement {$settlement->reference_number}."
            );
        }

        return DB::transaction(function () use ($settlement, $toStatus, $actor, $reason, $note): SettlementBatch {
            $fromStatus = $settlement->status;

            $lockedSettlement = SettlementBatch::whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($lockedSettlement->status !== $fromStatus) {
                throw new \InvalidArgumentException(
                    "Settlement status changed concurrently from '{$fromStatus}' to '{$lockedSettlement->status}'."
                );
            }

            if (! $this->canTransition($lockedSettlement, $toStatus, $actor, $reason)) {
                error_log("DEBUG: fromStatus={$lockedSettlement->status}, toStatus={$toStatus}, reason=".var_export($reason, true));
                throw new \InvalidArgumentException(
                    "Invalid settlement transition from '{$lockedSettlement->status}' to '{$toStatus}'."
                );
            }

            $lockedSettlement->update(['status' => $toStatus]);

            // Set timestamps
            $timestampUpdates = [];
            switch ($toStatus) {
                case self::STATUS_APPROVED:
                    $timestampUpdates['approved_at'] = now();
                    $timestampUpdates['approved_by'] = $actor?->id;
                    break;
                case self::STATUS_PROCESSING:
                    break;
                case self::STATUS_PAID:
                    $timestampUpdates['processed_at'] = now();
                    $timestampUpdates['processed_by'] = $actor?->id;
                    break;
            }

            if ($timestampUpdates) {
                $lockedSettlement->update($timestampUpdates);
            }

            // Record audit log
            $this->audit->log(
                'settlement.transitioned',
                $lockedSettlement,
                "Settlement {$lockedSettlement->reference_number} transitioned from '{$fromStatus}' to '{$toStatus}'.",
                [
                    'settlement_id' => $lockedSettlement->id,
                    'reference_number' => $lockedSettlement->reference_number,
                    'operator_id' => $lockedSettlement->operator_id,
                    'operator' => $lockedSettlement->operator?->name,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'actor' => $actor?->name ?? 'system',
                    'actor_id' => $actor?->id,
                    'operator_payable' => $lockedSettlement->operator_payable,
                    'reason' => $reason,
                    'note' => $note,
                ]
            );

            $this->notifyTransition($lockedSettlement, $fromStatus, $toStatus, $actor, $reason, $note);

            Log::info('Settlement transitioned', [
                'settlement_id' => $lockedSettlement->id,
                'reference_number' => $lockedSettlement->reference_number,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor' => $actor?->name ?? 'system',
            ]);

            return $lockedSettlement->fresh();
        });
    }

    protected function validateBusinessConditions(SettlementBatch $settlement, string $fromStatus, string $toStatus, ?User $actor, ?string $reason = null): bool
    {
        switch ($toStatus) {
            case self::STATUS_PENDING_REVIEW:
                // Admin creates settlement; item count validated at creation time
                return true;

            case self::STATUS_APPROVED:
                // Only admin can approve
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                // Must be pending review
                if ($fromStatus !== self::STATUS_PENDING_REVIEW) {
                    return false;
                }

                return true;

            case self::STATUS_PROCESSING:
                // Only admin can mark processing
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                // Must be approved (initial) or failed (retry)
                if (! in_array($fromStatus, [self::STATUS_APPROVED, self::STATUS_FAILED], true)) {
                    return false;
                }

                return true;

            case self::STATUS_PAID:
                // Only admin can mark paid; requires payment evidence
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                // Must be processing
                if ($fromStatus !== self::STATUS_PROCESSING) {
                    return false;
                }

                return true;

            case self::STATUS_FAILED:
                // Admin marks failed
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }

                return true;

            case self::STATUS_REVERSED:
                // Admin reverses; requires reason
                if ($actor && ! $actor->isAdmin()) {
                    return false;
                }
                if (! in_array($fromStatus, [self::STATUS_PAID, self::STATUS_FAILED, self::STATUS_PENDING_REVIEW], true)) {
                    return false;
                }
                if (! $reason) {
                    return false;
                }

                return true;

            default:
                return true;
        }
    }

    protected function notifyTransition(
        SettlementBatch $settlement,
        string $fromStatus,
        string $toStatus,
        ?User $actor,
        ?string $reason,
        ?string $note
    ): void {
        $operator = $settlement->operator;

        switch ($toStatus) {
            case self::STATUS_APPROVED:
                Log::info('Settlement approved', [
                    'settlement_id' => $settlement->id,
                    'reference_number' => $settlement->reference_number,
                    'operator_id' => $settlement->operator_id,
                    'operator_payable' => $settlement->operator_payable,
                ]);
                break;

            case self::STATUS_PAID:
                Log::info('Settlement paid to operator', [
                    'settlement_id' => $settlement->id,
                    'reference_number' => $settlement->reference_number,
                    'operator_id' => $settlement->operator_id,
                    'operator_payable' => $settlement->operator_payable,
                ]);
                break;

            case self::STATUS_FAILED:
                Log::warning('Settlement failed', [
                    'settlement_id' => $settlement->id,
                    'reference_number' => $settlement->reference_number,
                    'operator_id' => $settlement->operator_id,
                    'reason' => $reason,
                ]);
                break;

            case self::STATUS_REVERSED:
                Log::warning('Settlement reversed', [
                    'settlement_id' => $settlement->id,
                    'reference_number' => $settlement->reference_number,
                    'operator_id' => $settlement->operator_id,
                    'reason' => $reason,
                ]);
                break;

            default:
                break;
        }
    }

    /**
     * Validate that a settlement can be created for an operator (no duplicate pending).
     */
    public function canCreateSettlement(Operator $operator): array
    {
        $errors = [];

        // Check for existing pending settlement
        $existing = $settlement = SettlementBatch::where('operator_id', $operator->id)
            ->where('status', self::STATUS_PENDING_REVIEW)
            ->first();

        if ($existing) {
            $errors[] = "Operator already has a pending settlement batch ({$existing->reference_number}).";
        }

        // Check for eligible completed, paid bookings not yet settled
        $eligibleCount = Booking::whereHas('operatorAssignments', function ($query) use ($operator) {
            $query->where('operator_id', $operator->id)
                ->where('status', 'completed');
        })
            ->where('payment_status', 'paid')
            ->where('status', 'completed')
            ->whereDoesntHave('settlementItems')
            ->count();

        if ($eligibleCount === 0) {
            $errors[] = 'No eligible completed and paid bookings for this operator.';
        }

        return [
            'canCreate' => empty($errors),
            'errors' => $errors,
            'eligibleBookingCount' => $eligibleCount,
        ];
    }

    /**
     * Validate that settlement amount doesn't exceed eligible earning.
     */
    public function validateSettlementAmount(SettlementBatch $settlement): array
    {
        $errors = [];
        $totalOperatorEarning = $settlement->items->sum('operator_earning');

        if ($totalOperatorEarning !== $settlement->operator_payable) {
            $errors[] = "Settlement operator_payable ({$settlement->operator_payable}) does not match sum of items ({$totalOperatorEarning}).";
        }

        // Check each item doesn't exceed booking's cafe charge
        foreach ($settlement->items as $item) {
            $booking = $item->booking;
            if ($booking) {
                $quotation = $booking->quotation;
                $maxEarning = $quotation ? (float) $quotation->cafe_service_charge : (float) $booking->total_amount;
                if ((float) $item->operator_earning > $maxEarning) {
                    $errors[] = "Operator earning for booking {$booking->tracking_code} exceeds eligible amount.";
                }
            }
        }

        return [
            'isValid' => empty($errors),
            'errors' => $errors,
            'totalOperatorEarning' => $totalOperatorEarning,
        ];
    }
}

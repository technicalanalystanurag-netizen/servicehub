<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\BusinessLedgerEntry;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class RefundService
{
    public const AMOUNT_TOLERANCE = 0.009;

    public const REFUND_REASONS = [
        'cancelled_by_customer' => 'Cancelled by customer before processing',
        'operator_unavailable' => 'No operator available for the service',
        'service_unavailable' => 'Service temporarily unavailable',
        'payment_failed' => 'Payment failed or was declined',
        'duplicate_payment' => 'Duplicate payment detected',
        'service_cancelled' => 'Service cancelled by provider',
        'customer_request' => 'Customer requested refund',
        'other' => 'Other reason',
    ];

    public const REFUND_STATUS = [
        'not_applicable' => 'Not Applicable',
        'requested' => 'Requested',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'processing' => 'Processing',
        'partially_refunded' => 'Partially Refunded',
        'refunded' => 'Refunded',
        'rejected' => 'Rejected',
        'failed' => 'Failed',
    ];

    public function __construct(
        protected CashfreeService $cashfreeService,
        protected RefundTransitionService $refundTransitionService,
        protected PaymentTransitionService $paymentTransitionService,
        protected AuditLogger $audit,
        protected RefundBasisService $refundBasisService
    ) {}

    /**
     * Request a refund for a booking
     */
    public function requestRefund(Booking $booking, string $reason, string $requestedBy, ?string $notes = null): Refund
    {
        // Validate booking is eligible for refund
        if (! $this->isEligibleForRefund($booking)) {
            throw new Exception('This booking is not eligible for refund');
        }

        // Check for existing pending refund
        $existingRefund = Refund::where('booking_id', $booking->id)
            ->whereIn('status', [
                'requested',
                'under_review',
                'approved',
                'processing',
                'partially_refunded',
                'refunded',
            ])
            ->first();

        if ($existingRefund) {
            throw new Exception('A refund request is already pending for this booking');
        }

        // Calculate the amount from the accepted immutable snapshot.
        $refundAmount = $this->calculateRefundAmount($booking, $reason);

        if ($refundAmount <= 0) {
            throw new Exception('This booking has no refundable amount under the published policy');
        }

        return DB::transaction(function () use ($booking, $reason, $requestedBy, $notes, $refundAmount) {
            $refund = Refund::create([
                'booking_id' => $booking->id,
                'refund_amount' => $refundAmount,
                'reason' => $reason,
                'customer_notes' => $notes,
                'requested_by' => $requestedBy,
                'status' => 'requested',
                'requested_at' => now(),
            ]);

            // Update booking status
            $booking->update([
                'refund_status' => 'requested',
                'refund_requested_at' => now(),
            ]);

            Log::info('Refund requested', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'refund_id' => $refund->id,
                'amount' => $refundAmount,
                'reason' => $reason,
                'requested_by' => $requestedBy,
            ]);

            return $refund;
        });
    }

    /**
     * Process refund approval by admin
     */
    public function approveRefund(int $refundId, int $adminId, ?string $notes = null): Refund
    {
        $refund = Refund::with('booking')->findOrFail($refundId);

        if ($refund->status !== 'requested') {
            throw new Exception('Refund is not in requested status');
        }

        return DB::transaction(function () use ($refund, $adminId, $notes) {
            // Transition to under_review first, then to approved
            $this->refundTransitionService->transition(
                $refund,
                'under_review',
                $adminId ? User::find($adminId) : null,
                'admin',
                'Refund moved to under review'
            );

            // Reload to get updated status before next transition
            $refund = $refund->fresh();

            $this->refundTransitionService->transition(
                $refund,
                'approved',
                $adminId ? User::find($adminId) : null,
                'admin',
                $notes ?? 'Refund approved by administrator'
            );

            // Reload refund after transitions
            $refund = $refund->fresh();

            // Update booking
            $refund->booking->update([
                'refund_status' => 'approved',
            ]);

            Log::info('Refund approved', [
                'refund_id' => $refund->id,
                'booking_id' => $refund->booking_id,
                'amount' => $refund->refund_amount,
                'admin_id' => $adminId,
            ]);

            return $refund;
        });
    }

    /**
     * Process an approved refund through Cashfree.
     *
     * The local request only starts the refund. A terminal state is applied
     * only after Cashfree returns a verified matching result.
     */
    public function processRefund(int $refundId, ?int $adminId = null): Refund
    {
        $refund = Refund::with(['booking', 'booking.paymentTransactions'])->findOrFail($refundId);

        if ($refund->status !== RefundTransitionService::STATUS_APPROVED) {
            throw new Exception('Only an approved refund can be processed');
        }

        $actor = $adminId ? User::find($adminId) : null;
        $booking = $refund->booking;
        $gatewayRefundId = $this->refundIdentifier($refund);

        if (! $booking->payment_id || ! $booking->cashfree_order_id) {
            $this->startRefundProcessing($refund, $actor, $gatewayRefundId);
            $this->markPaymentReconciliation(
                $booking->fresh(),
                'Gateway evidence is required before a refund can be completed.'
            );

            throw new RuntimeException('Gateway evidence is required before a refund can be completed.');
        }

        $this->startRefundProcessing($refund, $actor, $gatewayRefundId);

        try {
            $gatewayRefund = $this->cashfreeService->createRefund(
                $booking->cashfree_order_id,
                $booking->payment_id,
                (float) $refund->refund_amount,
                $gatewayRefundId
            );

            $this->applyGatewayRefund($refund->fresh(), $gatewayRefund, $actor);
        } catch (RuntimeException $exception) {
            $this->markPaymentReconciliation($booking->fresh(), $exception->getMessage());

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Cashfree refund processing failed', [
                'refund_id' => $refund->id,
                'booking_id' => $booking->id,
                'exception' => $exception::class,
                'error' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            $this->markPaymentReconciliation($booking->fresh(), $exception->getMessage());

            throw new RuntimeException($exception->getMessage(), 0, $exception);
        }

        return $refund->fresh();
    }

    /**
     * Reconcile a refund that is already processing with Cashfree's
     * authoritative status. This never creates a second gateway refund and
     * never completes the local refund without matching gateway evidence.
     */
    public function reconcileProcessingRefund(int $refundId, ?int $adminId = null): Refund
    {
        $refund = Refund::with(['booking', 'booking.paymentTransactions'])->findOrFail($refundId);

        if ($refund->status !== RefundTransitionService::STATUS_PROCESSING) {
            throw new Exception('Only a processing refund can be reconciled.');
        }

        $booking = $refund->booking;
        $actor = $adminId ? User::find($adminId) : null;

        if (! $booking->payment_id || ! $booking->cashfree_order_id) {
            $this->markPaymentReconciliation(
                $booking->fresh(),
                'Gateway evidence is required before a refund can be completed.'
            );

            throw new RuntimeException('Gateway evidence is required before a refund can be completed.');
        }

        try {
            $gatewayRefund = $this->cashfreeService->fetchRefundStatus(
                $booking->cashfree_order_id,
                $this->refundIdentifier($refund)
            );

            $this->applyGatewayRefund($refund->fresh(), $gatewayRefund, $actor);
        } catch (RuntimeException|\InvalidArgumentException $exception) {
            $this->markPaymentReconciliation($booking->fresh(), $exception->getMessage());

            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Cashfree refund reconciliation failed', [
                'refund_id' => $refund->id,
                'booking_id' => $booking->id,
                'exception' => $exception::class,
                'error' => $exception->getMessage(),
            ]);
            $this->markPaymentReconciliation($booking->fresh(), $exception->getMessage());

            throw new RuntimeException($exception->getMessage(), 0, $exception);
        }

        return $refund->fresh();
    }

    /**
     * Reject a refund request
     */
    public function rejectRefund(int $refundId, int $adminId, string $notes): Refund
    {
        $refund = Refund::with('booking')->findOrFail($refundId);

        if ($refund->status !== 'requested' && $refund->status !== 'under_review') {
            throw new Exception('Refund is not in a requestable state');
        }

        return DB::transaction(function () use ($refund, $adminId, $notes) {
            $this->refundTransitionService->transition(
                $refund,
                'rejected',
                $adminId ? User::find($adminId) : null,
                'admin',
                $notes ?? 'Refund rejected by administrator'
            );

            $refund = $refund->fresh();

            // Update booking
            $refund->booking->update([
                'refund_status' => 'rejected',
            ]);

            Log::info('Refund rejected', [
                'refund_id' => $refund->id,
                'booking_id' => $refund->booking_id,
                'admin_id' => $adminId,
                'notes' => $notes,
            ]);

            return $refund;
        });
    }

    /**
     * Apply a verified Cashfree refund result.
     *
     * `$eventOutcome` carries the outcome of a signed gateway event that does
     * not repeat the refund status inside the payload (REFUND_SUCCESS and
     * REFUND_FAILED). The gateway evidence is still validated against the
     * local refund before the outcome is applied.
     *
     * @param  array<string, mixed>  $gatewayRefund
     */
    protected function applyGatewayRefund(Refund $refund, array $gatewayRefund, ?User $actor, ?string $eventOutcome = null): void
    {
        $this->validateGatewayRefund($refund, $gatewayRefund);

        $status = strtoupper((string) ($gatewayRefund['refund_status'] ?? ''));

        if ($eventOutcome === 'success') {
            $this->completeVerifiedRefund($refund, $gatewayRefund, $actor);

            return;
        }

        if ($eventOutcome === 'failed') {
            $reason = (string) ($gatewayRefund['status_description'] ?? 'Cashfree refund failed');

            if ($refund->status === RefundTransitionService::STATUS_PROCESSING) {
                $this->refundTransitionService->transition(
                    $refund,
                    RefundTransitionService::STATUS_FAILED,
                    $actor,
                    'system',
                    $reason
                );
            }

            $refund->fresh()->update(['failure_reason' => $reason]);

            return;
        }

        if (in_array($status, ['PENDING', 'PENDING_APPROVAL', 'ONHOLD'], true)) {
            Log::info('Cashfree refund remains processing', [
                'refund_id' => $refund->id,
                'booking_id' => $refund->booking_id,
                'refund_status' => $status,
            ]);

            return;
        }

        if (in_array($status, ['REJECTED', 'CANCELLED'], true)) {
            if ($refund->status === RefundTransitionService::STATUS_PROCESSING) {
                $this->refundTransitionService->transition(
                    $refund,
                    RefundTransitionService::STATUS_FAILED,
                    $actor,
                    'system',
                    (string) ($gatewayRefund['status_description'] ?? "Cashfree refund {$status}")
                );
            }

            $refund->fresh()->update([
                'failure_reason' => (string) ($gatewayRefund['status_description'] ?? "Cashfree refund {$status}"),
            ]);

            return;
        }

        if ($status !== 'SUCCESS') {
            $message = "Unsupported Cashfree refund status '{$status}'.";
            $this->markPaymentReconciliation($refund->booking->fresh(), $message);

            throw new RuntimeException($message);
        }

        $this->completeVerifiedRefund($refund, $gatewayRefund, $actor);
    }

    /**
     * Reconcile a signed Cashfree refund webhook.
     *
     * @param  array<string, mixed>  $data
     */
    public function reconcileRefundWebhook(array $data, ?string $eventOutcome = null): void
    {
        $refundId = trim((string) ($data['refund_id'] ?? ''));
        $orderId = trim((string) ($data['order_id'] ?? ''));
        $data['payment_id'] = (string) ($data['payment_id'] ?? $data['cf_payment_id'] ?? '');

        $refund = Refund::with('booking')->where('cashfree_refund_id', $refundId)->first();

        if (! $refund) {
            $booking = Booking::where('cashfree_order_id', $orderId)->first();
            if ($booking) {
                $this->markPaymentReconciliation(
                    $booking,
                    'Cashfree refund webhook could not be matched to a local refund.'
                );
            }

            Log::warning('Cashfree refund webhook could not be matched', [
                'refund_id' => $refundId,
                'order_id' => $orderId,
            ]);

            return;
        }

        try {
            $this->applyGatewayRefund($refund, $data, null, $eventOutcome);
        } catch (RuntimeException|\InvalidArgumentException $exception) {
            $this->markPaymentReconciliation($refund->booking->fresh(), $exception->getMessage());

            Log::warning('Cashfree refund webhook mismatch', [
                'refund_id' => $refund->id,
                'booking_id' => $refund->booking_id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    protected function startRefundProcessing(Refund $refund, ?User $actor, string $gatewayRefundId): void
    {
        if ($refund->status === RefundTransitionService::STATUS_APPROVED) {
            $this->refundTransitionService->transition(
                $refund,
                RefundTransitionService::STATUS_PROCESSING,
                $actor,
                'admin',
                'Refund processing via Cashfree gateway'
            );
        }

        $refund->fresh()->update(['cashfree_refund_id' => $gatewayRefundId]);
    }

    /**
     * @param  array<string, mixed>  $gatewayRefund
     */
    protected function validateGatewayRefund(Refund $refund, array $gatewayRefund): void
    {
        $booking = $refund->booking;
        $expectedRefundId = $this->refundIdentifier($refund);
        $expectedOrderId = (string) $booking->cashfree_order_id;
        $expectedPaymentId = (string) $booking->payment_id;
        $expectedAmount = (float) $refund->refund_amount;
        $receivedAmount = (float) ($gatewayRefund['refund_amount'] ?? 0);
        $expectedCurrency = $this->expectedCurrency($booking);
        $receivedCurrency = strtoupper((string) ($gatewayRefund['refund_currency'] ?? ''));

        $mismatches = [];

        if ((string) ($gatewayRefund['refund_id'] ?? '') !== $expectedRefundId) {
            $mismatches[] = 'refund id';
        }

        if ((string) ($gatewayRefund['order_id'] ?? '') !== $expectedOrderId) {
            $mismatches[] = 'order id';
        }

        if ((string) ($gatewayRefund['payment_id'] ?? '') !== $expectedPaymentId) {
            $mismatches[] = 'payment id';
        }

        if (abs($receivedAmount - $expectedAmount) > self::AMOUNT_TOLERANCE) {
            $mismatches[] = 'amount';
        }

        if ($receivedCurrency !== $expectedCurrency) {
            $mismatches[] = 'currency';
        }

        if ($mismatches !== []) {
            throw new RuntimeException(
                'Cashfree refund response mismatch: '.implode(', ', $mismatches).'.'
            );
        }
    }

    /**
     * @param  array<string, mixed>  $gatewayRefund
     */
    protected function completeVerifiedRefund(Refund $refund, array $gatewayRefund, ?User $actor): void
    {
        DB::transaction(function () use ($refund, $gatewayRefund, $actor): void {
            $currentRefund = Refund::with('booking')->findOrFail($refund->id);

            if (in_array($currentRefund->status, [
                RefundTransitionService::STATUS_REFUNDED,
                RefundTransitionService::STATUS_PARTIALLY_REFUNDED,
            ], true)) {
                return;
            }

            if ($currentRefund->status !== RefundTransitionService::STATUS_PROCESSING) {
                $this->refundTransitionService->transition(
                    $currentRefund,
                    RefundTransitionService::STATUS_PROCESSING,
                    $actor,
                    'system',
                    'Verified Cashfree refund result received'
                );
                $currentRefund = $currentRefund->fresh();
            }

            $refundAmount = (float) $gatewayRefund['refund_amount'];
            $targetStatus = $this->refundTargetStatus($currentRefund, $refundAmount);

            try {
                $this->refundTransitionService->transition(
                    $currentRefund,
                    $targetStatus,
                    $actor,
                    'system',
                    'Verified Cashfree refund result received'
                );
            } catch (\InvalidArgumentException $exception) {
                $latest = $currentRefund->fresh();
                if (in_array($latest->status, [
                    RefundTransitionService::STATUS_REFUNDED,
                    RefundTransitionService::STATUS_PARTIALLY_REFUNDED,
                ], true)) {
                    return;
                }

                throw $exception;
            }

            $booking = $currentRefund->fresh()->booking;
            if ($booking->payment_status !== $targetStatus) {
                $this->paymentTransitionService->transition(
                    $booking,
                    $targetStatus,
                    $actor,
                    'system',
                    'Verified Cashfree refund result received'
                );
            }

            PaymentTransaction::where('booking_id', $booking->id)
                ->where('gateway_payment_id', $booking->payment_id)
                ->where('status', PaymentTransaction::STATUS_SUCCESS)
                ->update(['status' => $targetStatus]);

            BusinessLedgerEntry::firstOrCreate(
                [
                    'booking_id' => $booking->id,
                    'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
                    'reference' => $this->refundIdentifier($currentRefund),
                ],
                [
                    'quotation_id' => $booking->quotation_id,
                    'customer_id' => $booking->user_id,
                    'amount' => $refundAmount,
                    'currency' => $this->expectedCurrency($booking),
                    'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
                    'description' => 'Cashfree refund - booking '.$booking->tracking_code,
                    'recorded_at' => now(),
                    'recorded_by' => $actor?->id,
                ]
            );

            Log::info('Verified Cashfree refund applied', [
                'refund_id' => $currentRefund->id,
                'booking_id' => $booking->id,
                'amount' => $refundAmount,
                'refund_status' => $targetStatus,
            ]);
        });
    }

    protected function refundTargetStatus(Refund $refund, float $refundAmount): string
    {
        $refundableBasis = $this->refundableAmount($refund->booking);

        if ($refundableBasis === null) {
            throw new RuntimeException(
                'This booking has no verified refund basis; reconciliation is required before any refund.'
            );
        }

        return $refundAmount + self::AMOUNT_TOLERANCE >= $refundableBasis
            ? RefundTransitionService::STATUS_REFUNDED
            : RefundTransitionService::STATUS_PARTIALLY_REFUNDED;
    }

    protected function markPaymentReconciliation(Booking $booking, string $reason): void
    {
        if ($booking->payment_status === PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED) {
            return;
        }

        try {
            $this->paymentTransitionService->transition(
                $booking,
                PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
                null,
                'system',
                $reason
            );
        } catch (\InvalidArgumentException) {
            DB::transaction(function () use ($booking, $reason): void {
                $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($lockedBooking->payment_status === PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED) {
                    return;
                }

                $fromStatus = $lockedBooking->payment_status;
                $lockedBooking->update([
                    'payment_status' => PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
                ]);

                BookingStatusHistory::create([
                    'booking_id' => $lockedBooking->id,
                    'from_status' => $fromStatus,
                    'to_status' => PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
                    'actor_type' => 'system',
                    'actor_id' => null,
                    'actor_name' => 'System',
                    'note' => $reason,
                ]);

                $this->audit->log(
                    'payment.reconciliation_required',
                    $lockedBooking,
                    "Payment for booking {$lockedBooking->tracking_code} requires reconciliation.",
                    [
                        'booking_id' => $lockedBooking->id,
                        'tracking_code' => $lockedBooking->tracking_code,
                        'from_status' => $fromStatus,
                        'to_status' => PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
                        'reason' => $reason,
                    ]
                );
            });
        }
    }

    protected function expectedCurrency(Booking $booking): string
    {
        $transaction = $booking->paymentTransactions()
            ->where('gateway_payment_id', $booking->payment_id)
            ->latest('id')
            ->first();

        return strtoupper((string) ($transaction?->currency ?? 'INR'));
    }

    protected function refundIdentifier(Refund $refund): string
    {
        return 'refund_'.$refund->id;
    }

    /**
     * Check if booking is eligible for refund
     */
    public function isEligibleForRefund(Booking $booking): bool
    {
        // Cannot refund if already refunded or partially refunded.
        if (in_array($booking->refund_status, [
            'refunded',
            'refund_completed',
            'partially_refunded',
            'refund_partially_refunded',
        ], true)) {
            return false;
        }

        // Cannot refund if already has pending/approved/refunded refund
        $existingRefund = Refund::where('booking_id', $booking->id)
            ->whereIn('status', [
                'requested',
                'under_review',
                'approved',
                'processing',
                'partially_refunded',
                'refunded',
            ])
            ->exists();

        if ($existingRefund) {
            return false;
        }

        // A paid booking is always eligible for a refund request. The admin
        // still reviews the request, and the refund amount is calculated from
        // the work progress (see calculateRefundAmount()).
        if ($booking->payment_status === 'paid') {
            return true;
        }

        // Can refund if payment failed
        if ($booking->payment_status === 'failed') {
            return true;
        }

        // Can refund if payment expired
        if ($booking->payment_status === 'expired') {
            return true;
        }

        return false;
    }

    /**
     * Calculate refund amount based on reason and booking status.
     * Distinguishes between government fee (may not be refundable) and
     * Digital Cafe service charge (refundable per policy).
     */
    public function calculateRefundAmount(Booking $booking, string $reason): float
    {
        $refundableAmount = $this->refundableAmount($booking);

        if ($refundableAmount === null) {
            throw new Exception(
                'This booking has no verified refund basis; reconciliation is required before any refund.'
            );
        }

        if ($reason === 'customer_request') {
            if ($this->customerRequestHasCompletedWork($booking)) {
                return 0.00;
            }

            if (in_array($booking->status, ['assigned', 'in_progress', 'needs_info'], true)) {
                return round($refundableAmount * 0.5, 2);
            }

            return $refundableAmount;
        }

        return $refundableAmount;
    }

    /**
     * Calculate the refundable amount for a specific component.
     * Used for partial refunds where only part of the amount is refunded.
     */
    public function calculatePartialRefundAmount(Booking $booking, float $requestedAmount): float
    {
        $maxRefundable = $this->refundableAmount($booking);

        if ($maxRefundable === null) {
            throw new Exception(
                'This booking has no verified refund basis; reconciliation is required before any refund.'
            );
        }

        if ($requestedAmount > $maxRefundable) {
            Log::warning('Refund amount exceeds the refundable basis', [
                'booking_id' => $booking->id,
                'requested' => $requestedAmount,
                'max_refundable' => $maxRefundable,
            ]);

            return $maxRefundable;
        }

        return round($requestedAmount, 2);
    }

    /**
     * The accepted snapshot is the financial source of truth. Government fee
     * is excluded because it is not Digital Cafe revenue and is not refunded.
     *
     * A booking without an accepted pricing snapshot has no verifiable basis
     * and is never priced from a bare booking total.
     */
    protected function refundableAmount(Booking $booking): ?float
    {
        return $this->refundBasisService->refundableAmount($booking);
    }

    protected function customerRequestHasCompletedWork(Booking $booking): bool
    {
        return in_array($booking->status, ['completion_review', 'completed'], true);
    }

    /**
     * Get refund details with booking info
     */
    public function getRefundDetails(int $refundId): ?array
    {
        $refund = Refund::with(['booking', 'booking.service', 'booking.user', 'approver'])->find($refundId);

        if (! $refund) {
            return null;
        }

        return [
            'id' => $refund->id,
            'booking_id' => $refund->booking_id,
            'tracking_code' => $refund->booking->tracking_code,
            'service_name' => $refund->booking->service->name ?? 'Custom Task',
            'customer_name' => $refund->booking->customer_name,
            'refund_amount' => $refund->refund_amount,
            'reason' => $refund->reason,
            'reason_label' => self::REFUND_REASONS[$refund->reason] ?? $refund->reason,
            'notes' => $refund->customer_notes,
            'status' => $refund->status,
            'status_label' => self::REFUND_STATUS[$refund->status] ?? $refund->status,
            'requested_by' => $refund->requested_by,
            'requested_at' => $refund->requested_at?->toISOString(),
            'approved_by' => $refund->approved_by,
            'approved_at' => $refund->approved_at?->toISOString(),
            'admin_notes' => $refund->admin_notes,
            'completed_at' => $refund->completed_at?->toISOString(),
            'cashfree_refund_id' => $refund->cashfree_refund_id,
        ];
    }

    /**
     * Get all refunds for admin dashboard
     */
    public function getAllRefunds(array $filters = []): Collection
    {
        $query = Refund::with(['booking', 'booking.service', 'booking.user', 'approver']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['reason'])) {
            $query->where('reason', $filters['reason']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('requested_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('requested_at', '<=', $filters['date_to']);
        }

        return $query->orderBy('requested_at', 'desc')->get();
    }

    /**
     * Get refund statistics for admin dashboard
     */
    public function getRefundStats(): array
    {
        $pendingStatuses = [
            RefundTransitionService::STATUS_REQUESTED,
            RefundTransitionService::STATUS_UNDER_REVIEW,
        ];
        $unresolvedStatuses = [
            ...$pendingStatuses,
            RefundTransitionService::STATUS_APPROVED,
            RefundTransitionService::STATUS_PROCESSING,
        ];
        $completedStatuses = [
            RefundTransitionService::STATUS_REFUNDED,
            RefundTransitionService::STATUS_PARTIALLY_REFUNDED,
        ];

        return [
            'total_requests' => Refund::count(),
            'pending' => Refund::whereIn('status', $pendingStatuses)->count(),
            'approved' => Refund::where('status', RefundTransitionService::STATUS_APPROVED)->count(),
            'rejected' => Refund::where('status', RefundTransitionService::STATUS_REJECTED)->count(),
            'completed' => Refund::whereIn('status', $completedStatuses)->count(),
            'failed' => Refund::where('status', RefundTransitionService::STATUS_FAILED)->count(),
            'total_amount' => Refund::whereIn('status', $completedStatuses)->sum('refund_amount'),
            'pending_amount' => Refund::whereIn('status', $unresolvedStatuses)->sum('refund_amount'),
        ];
    }
}

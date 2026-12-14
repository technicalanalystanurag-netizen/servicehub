<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Refund;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RefundService
{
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
        protected RefundTransitionService $refundTransitionService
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
            ->whereIn('status', ['requested', 'under_review', 'approved', 'processing'])
            ->first();

        if ($existingRefund) {
            throw new Exception('A refund request is already pending for this booking');
        }

        // Calculate refund amount (distinguishes govt fee from cafe charge)
        $refundAmount = $this->calculateRefundAmount($booking, $reason);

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
     * Process an approved refund: move it through processing to refunded.
     */
    public function processRefund(int $refundId, ?int $adminId = null): Refund
    {
        $refund = Refund::with('booking')->findOrFail($refundId);

        if ($refund->status !== 'approved') {
            throw new Exception('Only an approved refund can be processed');
        }

        $actor = $adminId ? User::find($adminId) : null;

        if ($refund->booking->payment_id && $refund->booking->cashfree_order_id) {
            $this->processCashfreeRefund($refund);
        } else {
            // Manual payouts follow the same processing -> refunded path so the
            // audit trail is identical to gateway refunds.
            $this->refundTransitionService->transition(
                $refund,
                'processing',
                $actor,
                'admin',
                'Manual refund started'
            );

            $refund = $refund->fresh();

            $this->refundTransitionService->transition(
                $refund,
                'refunded',
                $actor,
                'admin',
                'Manual refund completed'
            );
        }

        $refund = $refund->fresh();

        $refund->booking->update(['refund_status' => 'refunded']);

        return $refund;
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
     * Process refund via Cashfree
     */
    protected function processCashfreeRefund(Refund $refund): void
    {
        try {
            // This would use Cashfree's refund API
            // $this->cashfreeService->createRefund(
            //     $refund->booking->cashfree_order_id,
            //     $refund->booking->payment_id,
            //     $refund->refund_amount,
            //     $refund->id
            // );

            // Transition to processing
            $this->refundTransitionService->transition(
                $refund,
                'processing',
                null,
                'system',
                'Refund processing via Cashfree gateway'
            );

            $refund = $refund->fresh();

            // Simulate Cashfree refund (manual processing for now)
            $this->refundTransitionService->transition(
                $refund,
                'refunded',
                null,
                'system',
                'Refund completed via Cashfree gateway'
            );

            $refund = $refund->fresh();
            $refund->update([
                'cashfree_refund_id' => 'manual_'.Str::random(12),
                'completed_at' => now(),
            ]);

            Log::info('Cashfree refund processed', [
                'refund_id' => $refund->id,
                'booking_id' => $refund->booking_id,
                'amount' => $refund->refund_amount,
                'cashfree_refund_id' => $refund->cashfree_refund_id,
            ]);
        } catch (Exception $e) {
            Log::error('Cashfree refund failed', [
                'refund_id' => $refund->id,
                'error' => $e->getMessage(),
            ]);
            $this->refundTransitionService->transition(
                $refund,
                'failed',
                null,
                'system',
                $e->getMessage()
            );
            throw $e;
        }
    }

    /**
     * Check if booking is eligible for refund
     */
    public function isEligibleForRefund(Booking $booking): bool
    {
        // Cannot refund if already refunded
        if ($booking->refund_status === 'completed') {
            return false;
        }

        // Cannot refund if already has pending/approved/refunded refund
        $existingRefund = Refund::where('booking_id', $booking->id)
            ->whereIn('status', ['requested', 'under_review', 'approved', 'processing', 'refunded'])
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
        $quotation = $booking->quotation;
        $govtFee = $quotation ? (float) $quotation->government_fee : 0;
        $cafeCharge = $quotation ? (float) $quotation->cafe_service_charge : (float) $booking->total_amount;
        $totalAmount = $govtFee + $cafeCharge;

        // Full refund for these reasons
        $fullRefundReasons = [
            'cancelled_by_customer',
            'operator_unavailable',
            'service_unavailable',
            'payment_failed',
            'duplicate_payment',
            'service_cancelled',
        ];

        if (in_array($reason, $fullRefundReasons)) {
            return $totalAmount;
        }

        // Partial refund for customer request after operator assigned
        if ($reason === 'customer_request') {
            // If operator already assigned and started work, partial refund
            if (in_array($booking->status, ['in_progress', 'needs_info', 'completion_review'])) {
                // Refund cafe charge only (govt fee may not be refundable)
                // 50% of cafe charge for work in progress
                return round($cafeCharge * 0.5, 2);
            }

            // Full refund of cafe charge if not started (govt fee may not be refundable)
            return $cafeCharge;
        }

        // Default: refund cafe charge only (govt fee not refundable unless
        // specifically stated otherwise)
        return $cafeCharge;
    }

    /**
     * Calculate the refundable amount for a specific component.
     * Used for partial refunds where only part of the amount is refunded.
     */
    public function calculatePartialRefundAmount(Booking $booking, float $requestedAmount): float
    {
        $quotation = $booking->quotation;
        $govtFee = $quotation ? (float) $quotation->government_fee : 0;
        $cafeCharge = $quotation ? (float) $quotation->cafe_service_charge : (float) $booking->total_amount;
        $totalAmount = $govtFee + $cafeCharge;

        // Refund amount cannot exceed total paid amount
        $maxRefundable = $totalAmount;

        if ($requestedAmount > $maxRefundable) {
            Log::warning('Refund amount exceeds total paid amount', [
                'booking_id' => $booking->id,
                'requested' => $requestedAmount,
                'max_refundable' => $maxRefundable,
            ]);

            return $maxRefundable;
        }

        return round($requestedAmount, 2);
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
        return [
            'total_requests' => Refund::count(),
            'pending' => Refund::where('status', 'pending')->count(),
            'approved' => Refund::where('status', 'approved')->count(),
            'rejected' => Refund::where('status', 'rejected')->count(),
            'completed' => Refund::where('status', 'completed')->count(),
            'failed' => Refund::where('status', 'failed')->count(),
            'total_amount' => Refund::whereIn('status', ['completed'])->sum('refund_amount'),
            'pending_amount' => Refund::where('status', 'pending')->sum('refund_amount'),
        ];
    }
}

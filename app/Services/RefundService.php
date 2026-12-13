<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Refund;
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
        'pending' => 'Pending Review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'processing' => 'Processing Refund',
        'completed' => 'Refund Completed',
        'failed' => 'Refund Failed',
    ];

    public function __construct(
        protected CashfreeService $cashfreeService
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
            ->whereIn('status', ['pending', 'approved', 'processing'])
            ->first();

        if ($existingRefund) {
            throw new Exception('A refund request is already pending for this booking');
        }

        // Calculate refund amount
        $refundAmount = $this->calculateRefundAmount($booking, $reason);

        return DB::transaction(function () use ($booking, $reason, $requestedBy, $notes, $refundAmount) {
            $refund = Refund::create([
                'booking_id' => $booking->id,
                'refund_amount' => $refundAmount,
                'reason' => $reason,
                'customer_notes' => $notes,
                'requested_by' => $requestedBy,
                'status' => 'pending',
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

        if ($refund->status !== 'pending') {
            throw new Exception('Refund is not in pending status');
        }

        return DB::transaction(function () use ($refund, $adminId, $notes) {
            $refund->update([
                'status' => 'approved',
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_notes' => $notes,
            ]);

            // If payment was made via Cashfree, initiate refund via Cashfree
            if ($refund->booking->payment_id && $refund->booking->cashfree_order_id) {
                $this->processCashfreeRefund($refund);
            } else {
                // Mark as completed for manual refunds
                $refund->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);
            }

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

            return $refund->fresh();
        });
    }

    /**
     * Reject a refund request
     */
    public function rejectRefund(int $refundId, int $adminId, string $notes): Refund
    {
        $refund = Refund::with('booking')->findOrFail($refundId);

        if ($refund->status !== 'pending') {
            throw new Exception('Refund is not in pending status');
        }

        $refund->update([
            'status' => 'rejected',
            'approved_by' => $adminId,
            'approved_at' => now(),
            'admin_notes' => $notes,
        ]);

        // Update booking
        $refund->booking->update([
            'refund_status' => 'rejected',
        ]);

        Log::info('Refund rejected', [
            'refund_id' => $refund->id,
            'booking_id' => $refund->booking_id,
            'admin_id' => auth()->id(),
            'notes' => $notes,
        ]);

        return $refund->fresh();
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

            // For now, mark as completed (manual processing)
            $refund->update([
                'status' => 'completed',
                'completed_at' => now(),
                'cashfree_refund_id' => 'manual_'.Str::random(12),
            ]);

            Log::info('Cashfree refund processed (manual)', [
                'refund_id' => $refund->id,
                'booking_id' => $refund->booking_id,
                'amount' => $refund->refund_amount,
            ]);
        } catch (Exception $e) {
            Log::error('Cashfree refund failed', [
                'refund_id' => $refund->id,
                'error' => $e->getMessage(),
            ]);
            $refund->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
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

        // Cannot refund if already has pending/approved refund
        $existingRefund = Refund::where('booking_id', $booking->id)
            ->whereIn('status', ['pending', 'approved', 'processing', 'completed'])
            ->exists();

        if ($existingRefund) {
            return false;
        }

        // Can refund if payment was made but service not completed
        if ($booking->payment_status === 'paid') {
            // Can refund before operator assignment or if service not started
            if (in_array($booking->status, ['pending', 'approved', 'payment_failed'])) {
                return true;
            }

            // Can refund if operator assigned but not started
            if ($booking->status === 'approved') {
                return true;
            }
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
     * Calculate refund amount based on reason and booking status
     */
    public function calculateRefundAmount(Booking $booking, string $reason): float
    {
        $totalAmount = $booking->total_amount ?? 0;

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
                return $totalAmount * 0.5; // 50% refund
            }

            return $totalAmount; // Full refund if not started
        }

        // Default to full refund for other reasons
        return $totalAmount;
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
            'notes' => $refund->notes,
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

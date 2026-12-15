<?php

namespace App\Observers;

use App\Models\Booking;
use App\Models\Quotation;
use App\Services\AuditLogger;
use App\Services\PricingCalculationService;
use App\Services\SlaService;
use Illuminate\Support\Facades\Cache;

class BookingObserver
{
    public function __construct(
        protected AuditLogger $audit,
        protected SlaService $slaService
    ) {}

    public function created(Booking $booking): void
    {
        $this->audit->log(
            'booking.created',
            $booking,
            "Booking {$booking->tracking_code} created for ".($booking->service?->name ?? 'a service').'.',
            [
                'status' => $booking->status,
                'payment_status' => $booking->payment_status,
                'total_amount' => $booking->total_amount,
                'service' => $booking->service?->name,
            ]
        );

        // Record SLA event: request received
        $this->slaService->recordEvent($booking, 'request_received', 'request');

        // Auto-create quotations only for account-backed bookings because
        // quotations.customer_id is required; guest bookings remain quote-free.
        // Manual-quote services are excluded: their price is only known once an
        // admin reviews the request, so auto-accepting a quotation would set a
        // price nobody agreed to.
        if (
            $booking->service
            && $booking->service->isFixedPrice()
            && ! $booking->service->requiresManualQuote()
            && $booking->user_id !== null
            && ! $booking->quotation_id
            && ! $booking->quotation_snapshot
        ) {
            $this->createAutoQuotationForFixedPriceService($booking);
        }
    }

    /**
     * Create an auto-accepted quotation for fixed-price services.
     * Fixed-price services don't require customer quotation approval -
     * the customer already sees and agrees to the price when booking.
     */
    protected function createAutoQuotationForFixedPriceService(Booking $booking): void
    {
        $pricingService = app(PricingCalculationService::class);
        $pricing = $pricingService->calculatePricing(
            $booking->service,
            $booking->service->cafe_service_charge,
            0.00, // no additional charges at booking time
            0.00  // no discount at booking time
        );

        // Calculate validity: 30 days from now
        $validUntil = now()->addDays(30);
        $acceptedAt = now();
        $operatorEarning = $booking->service->calculateOperatorEarning($pricing['cafe_service_charge']);

        $quotation = Quotation::create([
            'reference_number' => (new Quotation)->generateReference(),
            'booking_id' => $booking->id,
            'customer_id' => $booking->user_id,
            'service_id' => $booking->service_id,
            'service_description' => $booking->service->name,
            'processing_notes' => 'Auto-generated quotation for fixed-price service.',
            'terms' => 'Fixed-price service. Payment required before operator assignment.',
            'government_fee' => $pricing['government_fee'],
            'cafe_service_charge' => $pricing['cafe_service_charge'],
            'additional_charges' => $pricing['additional_charges'],
            'tax_amount' => $pricing['tax_amount'],
            'discount_amount' => $pricing['discount_amount'],
            'total_payable' => $pricing['total_payable'],
            'currency' => $pricing['currency'],
            'valid_until' => $validUntil,
            'status' => Quotation::STATUS_ACCEPTED, // Fixed-price: auto-accepted
            'accepted_at' => $acceptedAt,
            'created_by' => $booking->user_id,
            'version' => 1,
        ]);

        // Link the quotation and freeze the accepted financial snapshot on the
        // booking. Payment, receipts, refunds, ledger entries, and settlement
        // must all use these values rather than recalculating them later.
        $booking->update([
            'quotation_id' => $quotation->id,
            'quotation_version' => $quotation->version,
            'quotation_snapshot' => json_encode([
                'reference_number' => $quotation->reference_number,
                'government_fee' => $pricing['government_fee'],
                'cafe_service_charge' => $pricing['cafe_service_charge'],
                'additional_charges' => $pricing['additional_charges'],
                'tax_amount' => $pricing['tax_amount'],
                'discount_amount' => $pricing['discount_amount'],
                'total_payable' => $pricing['total_payable'],
                'currency' => $pricing['currency'],
                'operator_earning_rule' => $operatorEarning['rule'],
                'operator_earning_value' => $operatorEarning['value'],
                'operator_earning_amount' => $operatorEarning['operator_earning'],
                'company_share' => $operatorEarning['company_share'],
                'accepted_at' => $acceptedAt->toIso8601String(),
            ]),
            'total_amount' => $pricing['total_payable'],
        ]);

        $this->audit->log(
            'quotation.auto_created',
            $quotation,
            "Auto-created quotation {$quotation->reference_number} for fixed-price booking {$booking->tracking_code}.",
            [
                'quotation_id' => $quotation->id,
                'booking_id' => $booking->id,
                'total_payable' => $pricing['total_payable'],
                'pricing_type' => 'fixed',
            ]
        );
    }

    public function updated(Booking $booking): void
    {
        if ($booking->wasChanged('status')) {
            $from = $booking->getOriginal('status');
            $to = $booking->status;
            $isCompletion = $to === 'completed';

            $this->audit->log(
                $isCompletion ? 'booking.completed' : 'booking.status_changed',
                $booking,
                $isCompletion
                    ? "Booking {$booking->tracking_code} marked completed."
                    : "Booking {$booking->tracking_code} status changed from {$from} to {$to}.",
                ['from' => $from, 'to' => $to]
            );

            // Record SLA event for status change
            $eventType = match ($to) {
                'under_review' => 'admin_reviewed',
                'approved' => 'quotation_sent',
                'payment_pending' => 'payment_confirmed',
                'assigned' => 'operator_assigned',
                'accepted' => 'operator_accepted',
                'in_progress' => 'processing_started',
                'completion_review' => 'admin_reviewed',
                'completed' => 'completed',
                default => null,
            };

            if ($eventType) {
                $stage = match ($to) {
                    'under_review' => 'review',
                    'approved' => 'quotation',
                    'payment_pending' => 'payment',
                    'assigned' => 'assignment',
                    'accepted' => 'processing',
                    'in_progress' => 'processing',
                    'completion_review' => 'review',
                    'completed' => 'completion',
                    default => 'processing',
                };

                $this->slaService->recordEvent($booking, $eventType, $stage);
            }
        }

        if ($booking->wasChanged('payment_status')) {
            $from = $booking->getOriginal('payment_status');
            $to = $booking->payment_status;

            $action = match ($to) {
                'approved' => 'booking.payment_verified',
                'paid' => 'booking.payment_received',
                'rejected' => 'booking.payment_rejected',
                default => 'booking.payment_updated',
            };

            $this->audit->log(
                $action,
                $booking,
                "Booking {$booking->tracking_code} payment status changed from {$from} to {$to}.",
                ['from' => $from, 'to' => $to, 'amount' => $booking->total_amount]
            );
        }

        // Invalidate admin workspace stats caches
        if ($booking->wasChanged(['status', 'completed_at', 'payment_status'])) {
            $this->invalidateBookingCaches($booking);
        }
    }

    protected function invalidateBookingCaches(Booking $booking): void
    {
        Cache::forget('admin:workspace:stats');
        Cache::forget('admin:workspace:requests');
        Cache::forget('admin:workspace:history');
        Cache::forget('workspace:bookings');
        Cache::forget('workspace:stats');
        Cache::forget('workspace:requests');
        Cache::forget('workspace:history');
    }
}

<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Quotation;

/**
 * Resolves the refundable Digital Cafe basis for a booking.
 *
 * The refundable basis is what the customer actually paid for ServiceHub
 * services: the accepted pricing snapshot minus the government fee, which is
 * collected on behalf of a third party and is never refunded.
 *
 * A booking without an accepted pricing snapshot has no verifiable basis. The
 * basis is never derived from a bare booking total, because that total may
 * contain the government fee and was never accepted by the customer as a
 * refundable amount.
 */
class RefundBasisService
{
    public const SOURCE_BOOKING_SNAPSHOT = 'booking_snapshot';

    public const SOURCE_ACCEPTED_QUOTATION = 'accepted_quotation';

    /**
     * Resolve the refundable basis for a booking.
     *
     * @return array{
     *     refundable_amount: float,
     *     total_payable: float,
     *     government_fee: float,
     *     cafe_service_charge: float,
     *     tax_amount: float,
     *     source: string
     * }|null
     */
    public function resolve(Booking $booking): ?array
    {
        $resolved = $this->acceptedPricing($booking);

        if ($resolved === null) {
            return null;
        }

        $pricing = $resolved['pricing'];
        $totalPayable = round((float) ($pricing['total_payable'] ?? 0), 2);
        $governmentFee = round((float) ($pricing['government_fee'] ?? 0), 2);

        if ($totalPayable <= 0) {
            return null;
        }

        return [
            'refundable_amount' => round(max(0.0, $totalPayable - $governmentFee), 2),
            'total_payable' => $totalPayable,
            'government_fee' => $governmentFee,
            'cafe_service_charge' => round((float) ($pricing['cafe_service_charge'] ?? 0), 2),
            'tax_amount' => round((float) ($pricing['tax_amount'] ?? 0), 2),
            'source' => $resolved['source'],
        ];
    }

    /**
     * The refundable amount, or null when the booking has no verified basis.
     */
    public function refundableAmount(Booking $booking): ?float
    {
        $basis = $this->resolve($booking);

        return $basis === null ? null : $basis['refundable_amount'];
    }

    /**
     * @return array{pricing: array<string, mixed>, source: string}|null
     */
    private function acceptedPricing(Booking $booking): ?array
    {
        $snapshot = json_decode((string) $booking->quotation_snapshot, true);

        if (is_array($snapshot) && array_key_exists('total_payable', $snapshot)) {
            return [
                'pricing' => $snapshot,
                'source' => self::SOURCE_BOOKING_SNAPSHOT,
            ];
        }

        $quotation = $booking->quotations()
            ->where('status', Quotation::STATUS_ACCEPTED)
            ->latest('version')
            ->first();

        if (! $quotation) {
            return null;
        }

        return [
            'pricing' => [
                'total_payable' => (float) $quotation->total_payable,
                'government_fee' => (float) $quotation->government_fee,
                'cafe_service_charge' => (float) $quotation->cafe_service_charge,
                'tax_amount' => (float) $quotation->tax_amount,
                'additional_charges' => (float) $quotation->additional_charges,
                'discount_amount' => (float) $quotation->discount_amount,
                'currency' => $quotation->currency,
            ],
            'source' => self::SOURCE_ACCEPTED_QUOTATION,
        ];
    }
}

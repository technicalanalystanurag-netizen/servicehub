<?php

namespace App\Services;

/**
 * Canonical pricing calculator for Digital Cafe Online.
 *
 * Every pricing path (catalogue pricing, the service model facade and the
 * admin quotation path) assembles its money components through this service,
 * so the same components always produce the same totals and flags.
 *
 * Responsibilities:
 *   - calculateComponents(): the single source of truth for component math
 *   - formatting helpers for the presentation layer
 */
class PricingCalculatorService
{
    public const CURRENCY_INR = 'INR';

    /**
     * Calculate the subtotal before tax: government fee + cafe charge +
     * additional charges - discount.
     */
    public function subtotalBeforeTax(
        float $governmentFee,
        float $cafeServiceCharge,
        float $additionalCharges = 0.0,
        float $discount = 0.0
    ): float {
        return round(
            round((float) $governmentFee, 2)
            + round((float) $cafeServiceCharge, 2)
            + round((float) $additionalCharges, 2)
            - round((float) $discount, 2),
            2
        );
    }

    /**
     * Calculate the canonical pricing components.
     *
     * The tax treatment follows TaxCalculationService: an inclusive tax is
     * already contained in the pre-tax components, every other treatment is
     * charged on top of the subtotal.
     *
     * @return array{
     *     currency: string,
     *     government_fee: float,
     *     cafe_service_charge: float,
     *     additional_charges: float,
     *     tax_amount: float,
     *     discount_amount: float,
     *     subtotal_before_tax: float,
     *     total_payable: float
     * }
     */
    public function calculateComponents(
        float $governmentFee,
        float $cafeServiceCharge,
        float $additionalCharges = 0.0,
        float $taxAmount = 0.0,
        float $discount = 0.0,
        string $taxTreatment = TaxCalculationService::TREATMENT_EXCLUSIVE
    ): array {
        $governmentFee = round((float) $governmentFee, 2);
        $cafeServiceCharge = round((float) $cafeServiceCharge, 2);
        $additionalCharges = round((float) $additionalCharges, 2);
        $taxAmount = round((float) $taxAmount, 2);
        $discount = round((float) $discount, 2);

        // Subtotal before tax: government fee + cafe charge + additional - discount
        $subtotal = $this->subtotalBeforeTax($governmentFee, $cafeServiceCharge, $additionalCharges, $discount);

        $totalPayable = $taxTreatment === TaxCalculationService::TREATMENT_INCLUSIVE
            ? $subtotal
            : round($subtotal + $taxAmount, 2);

        return [
            'currency' => self::CURRENCY_INR,
            'government_fee' => $governmentFee,
            'cafe_service_charge' => $cafeServiceCharge,
            'additional_charges' => $additionalCharges,
            'tax_amount' => $taxAmount,
            'discount_amount' => $discount,
            'subtotal_before_tax' => $subtotal,
            'total_payable' => $totalPayable,
        ];
    }

    /**
     * Format a decimal amount as Indian Rupees with no decimals.
     */
    public function format(?float $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return '₹'.number_format(round((float) $amount, 0), 0);
    }

    /**
     * Format a decimal amount with two decimal places.
     */
    public function formatExact(?float $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return '₹'.number_format(round((float) $amount, 2), 2);
    }

    /**
     * Determine if a service has a fully approved cafe charge.
     */
    public function cafeChargeApproved(?float $charge, ?string $approvedAt): bool
    {
        return $charge !== null && $approvedAt !== null;
    }

    /**
     * Determine if a service has a verified government fee.
     */
    public function governmentFeeVerified(?float $fee, ?string $sourceUrl, ?string $verifiedAt): bool
    {
        return $fee !== null && $sourceUrl !== null && $verifiedAt !== null;
    }

    /**
     * Calculate total payable when every component is verified.
     * Returns null when any component is unverified.
     *
     * The total is produced by the canonical component calculator, so
     * additional charges and discounts are part of the total.
     */
    public function totalPayable(
        ?float $cafeCharge,
        ?string $cafeChargeApprovedAt,
        ?float $govtFee,
        ?string $govtFeeSourceUrl,
        ?string $govtFeeVerifiedAt,
        ?float $taxAmount,
        ?string $taxSourceUrl,
        ?string $taxVerifiedAt,
        ?float $additionalCharges = null,
        ?float $discount = null
    ): ?float {
        if (! $this->cafeChargeApproved($cafeCharge, $cafeChargeApprovedAt)) {
            return null;
        }
        if (! $this->governmentFeeVerified($govtFee, $govtFeeSourceUrl, $govtFeeVerifiedAt)) {
            return null;
        }
        if ($taxAmount === null || $taxSourceUrl === null || $taxVerifiedAt === null) {
            return null;
        }

        return $this->calculateComponents(
            (float) $govtFee,
            (float) $cafeCharge,
            (float) ($additionalCharges ?? 0),
            (float) $taxAmount,
            (float) ($discount ?? 0)
        )['total_payable'];
    }

    /**
     * Build a market range string like "₹150 - ₹200" when both bounds are known.
     */
    public function marketRange(?float $min, ?float $max): ?string
    {
        if ($min === null || $max === null) {
            return null;
        }

        return '₹'.number_format(round((float) $min, 0), 0).' - ₹'.number_format(round((float) $max, 0), 0);
    }
}

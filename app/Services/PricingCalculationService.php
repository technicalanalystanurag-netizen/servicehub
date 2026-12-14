<?php

namespace App\Services;

use App\Models\Service;
use Illuminate\Support\Facades\Log;

/**
 * Pricing calculation engine for Digital Cafe Online.
 *
 * Maintains separate financial components:
 *   - Government Fee
 *   - Digital Cafe Service Charge
 *   - Additional Service Charges
 *   - Discount
 *   - Applicable Tax
 *   - Customer Total Payable
 *
 * All calculations are performed server-side. Frontend-calculated
 * amounts are never trusted. Pricing snapshots are stored on
 * quotations and bookings to prevent silent amount changes.
 *
 * Government fees are NEVER treated as Digital Cafe revenue.
 */
class PricingCalculationService
{
    public const CURRENCY_INR = 'INR';

    /**
     * Calculate the complete pricing breakdown for a service.
     *
     * @param  Service  $service  The service with pricing configuration
     * @param  float|null  $cafeServiceCharge  Override cafe charge (uses service default if null)
     * @param  float|null  $additionalCharges  Additional charges
     * @param  float|null  $discount  Discount amount
     * @return array Complete pricing breakdown
     */
    public function calculatePricing(
        Service $service,
        ?float $cafeServiceCharge = null,
        ?float $additionalCharges = null,
        ?float $discount = null
    ): array {
        $govtFee = (float) ($service->government_fee ?? 0);
        $cafeCharge = $cafeServiceCharge !== null
            ? (float) $cafeServiceCharge
            : (float) ($service->cafe_service_charge ?? 0);
        $additional = (float) ($additionalCharges ?? 0);
        $discount = (float) ($discount ?? 0);

        // Validate discount eligibility
        if ($discount > 0 && ! $service->discount_eligible) {
            Log::warning('Discount applied to non-eligible service', [
                'service_id' => $service->id,
                'discount' => $discount,
            ]);
            $discount = 0.00;
        }

        // Calculate subtotal before tax: govt_fee + cafe_charge + additional - discount
        $subtotal = round($govtFee + $cafeCharge + $additional - $discount, 2);

        // Calculate tax using tax calculation service
        $taxService = app(TaxCalculationService::class);
        $taxResult = $taxService->calculateTotalWithTax($service, $subtotal);

        $totalPayable = round($taxResult['total_amount'], 2);

        $breakdown = [
            'currency' => self::CURRENCY_INR,
            'government_fee' => round($govtFee, 2),
            'cafe_service_charge' => round($cafeCharge, 2),
            'additional_charges' => round($additional, 2),
            'discount_amount' => round($discount, 2),
            'subtotal_before_tax' => round($subtotal, 2),
            'tax_amount' => $taxResult['tax_amount'],
            'tax_rate' => $taxResult['tax_rate'],
            'tax_treatment' => $service->tax_treatment_type,
            'tax_jurisdiction' => $service->tax_jurisdiction,
            'total_payable' => $totalPayable,
            'is_government_fee_revenue' => false, // Govt fee is NEVER cafe revenue
            'calculated_at' => now()->toIso8601String(),
        ];

        return $breakdown;
    }

    /**
     * Calculate pricing from a quotation's stored values (snapshot).
     * Used when displaying accepted quotations to ensure amounts
     * are immutable and match what the customer agreed to.
     */
    public function calculateFromQuotation(array $quotationData): array
    {
        $govtFee = (float) ($quotationData['government_fee'] ?? 0);
        $cafeCharge = (float) ($quotationData['cafe_service_charge'] ?? 0);
        $additional = (float) ($quotationData['additional_charges'] ?? 0);
        $tax = (float) ($quotationData['tax_amount'] ?? 0);
        $discount = (float) ($quotationData['discount_amount'] ?? 0);
        $totalPayable = (float) ($quotationData['total_payable'] ?? 0);

        return [
            'currency' => self::CURRENCY_INR,
            'government_fee' => round($govtFee, 2),
            'cafe_service_charge' => round($cafeCharge, 2),
            'additional_charges' => round($additional, 2),
            'tax_amount' => round($tax, 2),
            'discount_amount' => round($discount, 2),
            'total_payable' => round($totalPayable, 2),
            'is_government_fee_revenue' => false,
            'is_snapshot' => true,
        ];
    }

    /**
     * Calculate operator earning based on service configuration.
     *
     * @param  float  $cafeServiceCharge  The cafe service charge amount
     * @return array ['operator_earning' => float, 'company_share' => float, 'calculation_method' => string]
     */
    public function calculateOperatorEarning(Service $service, float $cafeServiceCharge): array
    {
        $rule = $service->operator_earning_rule ?? 'percentage_of_cafe_charge';
        $value = (float) ($service->operator_earning_value ?? 0);

        switch ($rule) {
            case 'fixed_amount':
                $operatorEarning = round($value, 2);
                $companyShare = round($cafeServiceCharge - $operatorEarning, 2);
                $method = 'fixed_amount';
                break;

            case 'percentage_of_cafe_charge':
                $percentage = $value > 0 ? $value : 80.0; // Default 80% to operator
                $operatorEarning = round($cafeServiceCharge * ($percentage / 100), 2);
                $companyShare = round($cafeServiceCharge - $operatorEarning, 2);
                $method = 'percentage_of_cafe_charge';
                break;

            case 'custom':
            default:
                $operatorEarning = round($value, 2);
                $companyShare = round($cafeServiceCharge - $operatorEarning, 2);
                $method = 'custom';
                break;
        }

        // Ensure non-negative
        $operatorEarning = max(0.00, $operatorEarning);
        $companyShare = max(0.00, $companyShare);

        Log::info('Operator earning calculated', [
            'service_id' => $service->id,
            'cafe_service_charge' => $cafeServiceCharge,
            'operator_earning' => $operatorEarning,
            'company_share' => $companyShare,
            'method' => $method,
            'rule' => $rule,
        ]);

        return [
            'operator_earning' => $operatorEarning,
            'company_share' => $companyShare,
            'calculation_method' => $method,
            'rule' => $rule,
            'value' => $value,
        ];
    }

    /**
     * Get a pricing summary array for display in admin forms.
     */
    public function getAdminPricingSummary(Service $service): array
    {
        return [
            'pricing_type' => $service->pricing_type ?? 'fixed',
            'cafe_service_charge' => (float) ($service->cafe_service_charge ?? 0),
            'government_fee' => (float) ($service->government_fee ?? 0),
            'government_fee_verified' => $service->hasVerifiedGovernmentFee(),
            'tax_amount' => (float) ($service->tax_amount ?? 0),
            'tax_treatment' => $service->tax_treatment_type,
            'tax_rate' => (float) ($service->tax_rate ?? 0),
            'tax_jurisdiction' => $service->tax_jurisdiction,
            'discount_eligible' => (bool) $service->discount_eligible,
            'operator_earning_rule' => $service->operator_earning_rule,
            'operator_earning_value' => (float) ($service->operator_earning_value ?? 0),
            'refund_policy' => $service->refund_policy,
            'sla_hours' => (int) ($service->sla_hours ?? 0),
            'response_deadline_hours' => (int) ($service->response_deadline_hours ?? 0),
            'processing_deadline_hours' => (int) ($service->processing_deadline_hours ?? 0),
        ];
    }
}

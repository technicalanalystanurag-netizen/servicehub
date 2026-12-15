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
        if ($discount > 0 && ! $service->allowsDiscount()) {
            Log::warning('Discount applied to non-eligible service', [
                'service_id' => $service->id,
                'discount' => $discount,
            ]);
            $discount = 0.00;
        }

        // Calculate tax using tax calculation service
        $taxService = app(TaxCalculationService::class);
        $calculator = app(PricingCalculatorService::class);
        $subtotal = $calculator->subtotalBeforeTax($govtFee, $cafeCharge, $additional, $discount);
        $taxResult = $taxService->calculateTotalWithTax($service, $subtotal);

        // Components and total are assembled by the canonical calculator so the
        // catalogue, model and quotation paths cannot disagree.
        $components = $calculator->calculateComponents(
            $govtFee,
            $cafeCharge,
            $additional,
            (float) $taxResult['tax_amount'],
            $discount,
            (string) ($service->tax_treatment_type ?? TaxCalculationService::TREATMENT_NOT_APPLICABLE)
        );

        $breakdown = [
            'currency' => $components['currency'],
            'government_fee' => $components['government_fee'],
            'cafe_service_charge' => $components['cafe_service_charge'],
            'additional_charges' => $components['additional_charges'],
            'discount_amount' => $components['discount_amount'],
            'subtotal_before_tax' => $components['subtotal_before_tax'],
            'tax_amount' => $components['tax_amount'],
            'tax_rate' => $taxResult['tax_rate'],
            'tax_treatment' => $service->tax_treatment_type,
            'tax_jurisdiction' => $service->tax_jurisdiction,
            'total_payable' => $components['total_payable'],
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
        return $this->calculateOperatorEarningForRule(
            $cafeServiceCharge,
            (string) ($service->operator_earning_rule ?? 'percentage_of_cafe_charge'),
            (float) ($service->operator_earning_value ?? 0),
            $service->id
        );
    }

    /**
     * Calculate operator earnings from an immutable rule/value snapshot.
     */
    public function calculateOperatorEarningForRule(
        float $cafeServiceCharge,
        string $rule,
        float $value,
        ?int $serviceId = null
    ): array {
        $cafeServiceCharge = max(0.00, round($cafeServiceCharge, 2));

        switch ($rule) {
            case 'fixed_amount':
                $operatorEarning = round($value, 2);
                $method = 'fixed_amount';
                break;

            case 'percentage_of_cafe_charge':
                $percentage = $value > 0 ? $value : 80.0; // Default 80% to operator
                $operatorEarning = round($cafeServiceCharge * ($percentage / 100), 2);
                $method = 'percentage_of_cafe_charge';
                break;

            case 'custom':
            default:
                $operatorEarning = round($value, 2);
                $method = 'custom';
                break;
        }

        // An operator can never be paid more than the remaining service
        // revenue, including after a partial refund reduces that revenue.
        $operatorEarning = min($cafeServiceCharge, max(0.00, $operatorEarning));
        $companyShare = max(0.00, round($cafeServiceCharge - $operatorEarning, 2));

        Log::info('Operator earning calculated', [
            'service_id' => $serviceId,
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

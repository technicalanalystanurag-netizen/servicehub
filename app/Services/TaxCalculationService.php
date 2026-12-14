<?php

namespace App\Services;

use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Tax calculation engine with jurisdiction support.
 *
 * Supports:
 * - Tax jurisdiction (state/region specific rates)
 * - Tax treatment: inclusive / exclusive / not_applicable
 * - Tax rate with effective date
 * - Rounding to paise precision (2 decimal places for INR)
 * - Exemption handling
 *
 * All calculations are performed server-side. Frontend-calculated
 * amounts are never trusted.
 */
class TaxCalculationService
{
    public const TREATMENT_INCLUSIVE = 'inclusive';

    public const TREATMENT_EXCLUSIVE = 'exclusive';

    public const TREATMENT_NOT_APPLICABLE = 'not_applicable';

    public const DEFAULT_CURRENCY = 'INR';

    /**
     * Calculate the tax amount for a service based on its configuration.
     *
     * @param  Service  $service  The service with tax configuration
     * @param  float  $baseAmount  The base amount before tax (exclusive)
     * @return array ['tax_amount' => float, 'tax_rate' => float|null, 'effective_date' => string|null]
     */
    public function calculateTax(Service $service, float $baseAmount): array
    {
        $treatment = $service->tax_treatment_type ?? self::TREATMENT_NOT_APPLICABLE;
        $rate = (float) ($service->tax_rate ?? 0);
        $effectiveDate = $service->tax_effective_date?->format('Y-m-d');

        if ($treatment === self::TREATMENT_NOT_APPLICABLE || $rate <= 0) {
            return [
                'tax_amount' => 0.00,
                'tax_rate' => null,
                'effective_date' => $effectiveDate,
            ];
        }

        // Check if the tax rate is effective
        if ($effectiveDate && now()->lt(Carbon::parse($effectiveDate))) {
            Log::warning('Tax rate not yet effective', [
                'service_id' => $service->id,
                'effective_date' => $effectiveDate,
            ]);

            return [
                'tax_amount' => 0.00,
                'tax_rate' => null,
                'effective_date' => $effectiveDate,
            ];
        }

        if ($treatment === self::TREATMENT_EXCLUSIVE) {
            // Tax is added on top of the base amount
            $taxAmount = round($baseAmount * ($rate / 100), 2);
        } elseif ($treatment === self::TREATMENT_INCLUSIVE) {
            // Tax is included in the base amount; extract it
            // base_amount = pre_tax_amount + tax
            // pre_tax_amount = base_amount / (1 + rate/100)
            // tax = base_amount - pre_tax_amount
            $preTaxAmount = $baseAmount / (1 + ($rate / 100));
            $taxAmount = round($baseAmount - $preTaxAmount, 2);
        } else {
            $taxAmount = 0.00;
        }

        Log::info('Tax calculated', [
            'service_id' => $service->id,
            'jurisdiction' => $service->tax_jurisdiction,
            'treatment' => $treatment,
            'rate' => $rate,
            'base_amount' => $baseAmount,
            'tax_amount' => $taxAmount,
        ]);

        return [
            'tax_amount' => $taxAmount,
            'tax_rate' => $rate,
            'effective_date' => $effectiveDate,
        ];
    }

    /**
     * Calculate the total payable amount including tax.
     *
     * @param  float  $baseAmount  Base amount before tax
     * @return array ['base_amount' => float, 'tax_amount' => float, 'total_amount' => float, 'tax_rate' => float|null]
     */
    public function calculateTotalWithTax(Service $service, float $baseAmount): array
    {
        $taxResult = $this->calculateTax($service, $baseAmount);

        if ($service->tax_treatment_type === self::TREATMENT_INCLUSIVE) {
            // Tax is included in the base amount; total is the base amount itself
            $totalAmount = round($baseAmount, 2);
        } else {
            // Tax is added on top of the base amount
            $totalAmount = round($baseAmount + $taxResult['tax_amount'], 2);
        }

        return [
            'base_amount' => round($baseAmount, 2),
            'tax_amount' => $taxResult['tax_amount'],
            'total_amount' => $totalAmount,
            'tax_rate' => $taxResult['tax_rate'],
            'effective_date' => $taxResult['effective_date'],
        ];
    }

    /**
     * Check if a service's tax configuration is complete and valid.
     */
    public function isTaxComplete(Service $service): bool
    {
        if ($service->tax_treatment_type === self::TREATMENT_NOT_APPLICABLE) {
            return true;
        }

        return ! empty($service->tax_jurisdiction)
            && ! empty($service->tax_rate)
            && $service->tax_rate > 0
            && ($service->tax_effective_date === null || now()->gte($service->tax_effective_date));
    }

    /**
     * Get a human-readable tax description for display.
     */
    public function getTaxDescription(Service $service): string
    {
        if ($service->tax_treatment_type === self::TREATMENT_NOT_APPLICABLE) {
            return 'Tax not applicable';
        }

        if (empty($service->tax_rate) || $service->tax_rate <= 0) {
            return 'Tax rate not configured';
        }

        $rateLabel = number_format($service->tax_rate, 2).'%';

        if ($service->tax_treatment_type === self::TREATMENT_INCLUSIVE) {
            return "Tax included ({$rateLabel})";
        }

        if ($service->tax_treatment_type === self::TREATMENT_EXCLUSIVE) {
            return "Tax extra ({$rateLabel})";
        }

        return 'Tax configuration incomplete';
    }
}

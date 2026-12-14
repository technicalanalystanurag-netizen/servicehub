<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\PricingCalculationService;
use App\Services\TaxCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PricingCalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PricingCalculationService $pricingService;

    protected TaxCalculationService $taxService;

    protected ServiceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricingService = app(PricingCalculationService::class);
        $this->taxService = app(TaxCalculationService::class);
        $this->category = ServiceCategory::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
        ]);
    }

    protected function createService(array $overrides = []): Service
    {
        return Service::factory()->create(array_merge([
            'category_id' => $this->category->id,
            'pricing_type' => 'fixed',
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_amount' => 0.00,
            'tax_treatment_type' => 'not_applicable',
            'tax_rate' => 0.00,
            'discount_eligible' => false,
            'operator_earning_rule' => 'percentage_of_cafe_charge',
            'operator_earning_value' => 80.00,
            'refund_policy' => 'full_before_assignment',
            'is_active' => true,
            'public_approved_at' => now(),
            'verification_status' => 'verified',
        ], $overrides));
    }

    #[Test]
    public function fixed_price_service_calculates_correct_total(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_treatment_type' => 'not_applicable',
            'discount_eligible' => false,
        ]);

        $result = $this->pricingService->calculatePricing($service);

        $this->assertSame('INR', $result['currency']);
        $this->assertSame(50.00, $result['government_fee']);
        $this->assertSame(100.00, $result['cafe_service_charge']);
        $this->assertSame(0.00, $result['additional_charges']);
        $this->assertSame(0.00, $result['discount_amount']);
        $this->assertSame(150.00, $result['subtotal_before_tax']);
        $this->assertSame(0.00, $result['tax_amount']);
        $this->assertSame(150.00, $result['total_payable']);
        $this->assertFalse($result['is_government_fee_revenue']);
    }

    #[Test]
    public function additional_charges_are_added_to_subtotal(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_treatment_type' => 'not_applicable',
        ]);

        $result = $this->pricingService->calculatePricing($service, 100.00, 25.00);

        $this->assertSame(25.00, $result['additional_charges']);
        $this->assertSame(175.00, $result['subtotal_before_tax']);
        $this->assertSame(175.00, $result['total_payable']);
    }

    #[Test]
    public function discount_is_applied_when_eligible(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_treatment_type' => 'not_applicable',
            'discount_eligible' => true,
        ]);

        $result = $this->pricingService->calculatePricing($service, 100.00, 0.00, 20.00);

        $this->assertSame(20.00, $result['discount_amount']);
        $this->assertSame(130.00, $result['subtotal_before_tax']);
        $this->assertSame(130.00, $result['total_payable']);
    }

    #[Test]
    public function discount_is_rejected_when_not_eligible(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_treatment_type' => 'not_applicable',
            'discount_eligible' => false,
        ]);

        $result = $this->pricingService->calculatePricing($service, 100.00, 0.00, 20.00);

        $this->assertSame(0.00, $result['discount_amount']);
        $this->assertSame(150.00, $result['total_payable']);
    }

    #[Test]
    public function exclusive_tax_is_added_to_subtotal(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_treatment_type' => 'exclusive',
            'tax_rate' => 18.00,
            'tax_jurisdiction' => 'uttar_pradesh',
        ]);

        $result = $this->pricingService->calculatePricing($service);

        // Subtotal: 100 + 50 = 150
        // Tax: 150 * 18% = 27
        // Total: 150 + 27 = 177
        $this->assertSame(18.00, $result['tax_rate']);
        $this->assertSame(27.00, $result['tax_amount']);
        $this->assertSame(177.00, $result['total_payable']);
    }

    #[Test]
    public function inclusive_tax_is_extracted_from_subtotal(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_treatment_type' => 'inclusive',
            'tax_rate' => 18.00,
            'tax_jurisdiction' => 'uttar_pradesh',
        ]);

        $result = $this->pricingService->calculatePricing($service);

        // Subtotal: 150 (includes tax)
        // Pre-tax: 150 / 1.18 = 127.12
        // Tax: 150 - 127.12 = 22.88
        $this->assertSame(18.00, $result['tax_rate']);
        $this->assertSame(22.88, $result['tax_amount']);
        $this->assertSame(150.00, $result['total_payable']);
    }

    #[Test]
    public function not_applicable_tax_returns_zero(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_treatment_type' => 'not_applicable',
            'tax_rate' => 18.00,
        ]);

        $result = $this->pricingService->calculatePricing($service);

        $this->assertSame(0.00, $result['tax_amount']);
        $this->assertSame(150.00, $result['total_payable']);
    }

    #[Test]
    public function operator_earning_calculated_as_percentage(): void
    {
        $service = $this->createService([
            'operator_earning_rule' => 'percentage_of_cafe_charge',
            'operator_earning_value' => 80.00,
        ]);

        $result = $this->pricingService->calculateOperatorEarning($service, 100.00);

        $this->assertSame(80.00, $result['operator_earning']);
        $this->assertSame(20.00, $result['company_share']);
        $this->assertSame('percentage_of_cafe_charge', $result['calculation_method']);
    }

    #[Test]
    public function operator_earning_calculated_as_fixed_amount(): void
    {
        $service = $this->createService([
            'operator_earning_rule' => 'fixed_amount',
            'operator_earning_value' => 40.00,
        ]);

        $result = $this->pricingService->calculateOperatorEarning($service, 100.00);

        $this->assertSame(40.00, $result['operator_earning']);
        $this->assertSame(60.00, $result['company_share']);
        $this->assertSame('fixed_amount', $result['calculation_method']);
    }

    #[Test]
    public function government_fee_is_never_marked_as_revenue(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'tax_treatment_type' => 'not_applicable',
        ]);

        $result = $this->pricingService->calculatePricing($service);

        $this->assertFalse($result['is_government_fee_revenue']);
        $this->assertSame(50.00, $result['government_fee']);
        $this->assertSame(100.00, $result['cafe_service_charge']);
    }

    #[Test]
    public function pricing_rounds_to_paise(): void
    {
        $service = $this->createService([
            'cafe_service_charge' => 100.005, // Should round
            'government_fee' => 50.005,
            'tax_treatment_type' => 'not_applicable',
        ]);

        $result = $this->pricingService->calculatePricing($service);

        // cafe_service_charge: 100.005 -> 100.01 (rounded)
        // government_fee: 50.005 -> 50.01 (rounded)
        // subtotal: 100.01 + 50.01 = 150.02
        $this->assertSame(100.01, $result['cafe_service_charge']);
        $this->assertSame(50.01, $result['government_fee']);
        $this->assertSame(150.02, $result['total_payable']);
    }

    #[Test]
    public function get_admin_pricing_summary_returns_all_fields(): void
    {
        $service = $this->createService([
            'pricing_type' => 'manual_quote',
            'tax_jurisdiction' => 'uttar_pradesh',
            'tax_treatment_type' => 'exclusive',
            'tax_rate' => 18.00,
            'discount_eligible' => true,
            'operator_earning_rule' => 'fixed_amount',
            'operator_earning_value' => 50.00,
            'refund_policy' => 'partial_after_assignment',
            'sla_hours' => 48,
            'response_deadline_hours' => 24,
            'processing_deadline_hours' => 72,
        ]);

        $summary = $this->pricingService->getAdminPricingSummary($service);

        $this->assertSame('manual_quote', $summary['pricing_type']);
        $this->assertSame('uttar_pradesh', $summary['tax_jurisdiction']);
        $this->assertSame('exclusive', $summary['tax_treatment']);
        $this->assertSame(18.00, $summary['tax_rate']);
        $this->assertTrue($summary['discount_eligible']);
        $this->assertSame('fixed_amount', $summary['operator_earning_rule']);
        $this->assertSame(50.00, $summary['operator_earning_value']);
        $this->assertSame('partial_after_assignment', $summary['refund_policy']);
        $this->assertSame(48, $summary['sla_hours']);
        $this->assertSame(24, $summary['response_deadline_hours']);
        $this->assertSame(72, $summary['processing_deadline_hours']);
    }

    #[Test]
    public function service_model_has_complete_pricing_check(): void
    {
        // Fixed price service with complete pricing
        $service = $this->createService([
            'pricing_type' => 'fixed',
            'cafe_service_charge' => 100.00,
            'cafe_charge_approved_at' => now(),
            'tax_treatment_type' => 'not_applicable',
        ]);

        $this->assertTrue($service->hasCompletePricing());

        // Manual quote service is always complete
        $manualService = $this->createService([
            'pricing_type' => 'manual_quote',
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
        ]);

        $this->assertTrue($manualService->hasCompletePricing());

        // Fixed price without approved charge is incomplete
        $incompleteService = $this->createService([
            'pricing_type' => 'fixed',
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
        ]);

        $this->assertFalse($incompleteService->hasCompletePricing());
    }

    #[Test]
    public function service_model_allows_discount_check(): void
    {
        $eligibleService = $this->createService(['discount_eligible' => true]);
        $ineligibleService = $this->createService(['discount_eligible' => false]);

        $this->assertTrue($eligibleService->allowsDiscount());
        $this->assertFalse($ineligibleService->allowsDiscount());
    }

    #[Test]
    public function service_model_pricing_type_checks(): void
    {
        $fixedService = $this->createService(['pricing_type' => 'fixed']);
        $manualService = $this->createService(['pricing_type' => 'manual_quote']);

        $this->assertTrue($fixedService->isFixedPrice());
        $this->assertFalse($manualService->isFixedPrice());
        $this->assertTrue($manualService->requiresManualQuote());
        $this->assertFalse($fixedService->requiresManualQuote());
    }

    #[Test]
    public function tax_calculation_service_returns_description(): void
    {
        $service = $this->createService([
            'tax_treatment_type' => 'exclusive',
            'tax_rate' => 18.00,
            'tax_jurisdiction' => 'uttar_pradesh',
        ]);

        $description = $this->taxService->getTaxDescription($service);

        $this->assertStringContainsString('18.00%', $description);
        $this->assertStringContainsString('extra', $description);
    }

    #[Test]
    public function tax_calculation_service_handles_not_applicable(): void
    {
        $service = $this->createService([
            'tax_treatment_type' => 'not_applicable',
            'tax_rate' => 18.00,
        ]);

        $description = $this->taxService->getTaxDescription($service);

        $this->assertSame('Tax not applicable', $description);
    }

    #[Test]
    public function tax_calculation_service_is_tax_complete(): void
    {
        $completeService = $this->createService([
            'tax_treatment_type' => 'exclusive',
            'tax_jurisdiction' => 'uttar_pradesh',
            'tax_rate' => 18.00,
            'tax_effective_date' => now()->subDay(),
        ]);

        $this->assertTrue($this->taxService->isTaxComplete($completeService));

        $incompleteService = $this->createService([
            'tax_treatment_type' => 'exclusive',
            'tax_jurisdiction' => '',
            'tax_rate' => 0.00,
        ]);

        $this->assertFalse($this->taxService->isTaxComplete($incompleteService));

        // Not applicable is always complete
        $naService = $this->createService([
            'tax_treatment_type' => 'not_applicable',
        ]);

        $this->assertTrue($this->taxService->isTaxComplete($naService));
    }
}

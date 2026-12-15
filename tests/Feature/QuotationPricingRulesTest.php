<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\PricingCalculationService;
use App\Services\PricingCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pricing rules for the admin quotation path.
 *
 * The quotation path is where an admin sets the price a customer pays, so it
 * must apply the same eligibility rules as the catalogue path and it must
 * produce the same totals as every other pricing path.
 */
class QuotationPricingRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private ServiceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $this->customer = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
        $this->category = ServiceCategory::factory()->create(['is_active' => true]);
    }

    private function manualQuoteService(array $overrides = []): Service
    {
        return Service::factory()->create(array_merge([
            'category_id' => $this->category->id,
            'pricing_type' => 'manual_quote',
            'request_mode' => 'manual_quote',
            'cafe_service_charge' => 200.00,
            'cafe_charge_approved_at' => now(),
            'government_fee' => 0.00,
            'discount_eligible' => false,
        ], $overrides));
    }

    private function fixedPriceService(array $overrides = []): Service
    {
        return Service::factory()->create(array_merge([
            'category_id' => $this->category->id,
            'pricing_type' => 'fixed',
            'request_mode' => 'standard',
            'cafe_service_charge' => 200.00,
            'cafe_charge_approved_at' => now(),
            'government_fee' => 150.00,
            'government_fee_source_url' => 'https://example.gov.in/govt-fee',
            'government_fee_verified_at' => now(),
            'tax_treatment_type' => 'exclusive',
            'tax_rate' => 18.00,
            'tax_jurisdiction' => 'uttar_pradesh',
            'discount_eligible' => false,
        ], $overrides));
    }

    private function bookingFor(Service $service): Booking
    {
        return Booking::factory()->create([
            'user_id' => $this->customer->id,
            'service_id' => $service->id,
            'customer_email' => $this->customer->email,
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'total_amount' => 0,
        ]);
    }

    private function quotationPayload(array $overrides = []): array
    {
        return array_merge([
            'service_description' => 'Assistance request',
            'government_fee' => 100.00,
            'cafe_service_charge' => 200.00,
            'additional_charges' => 50.00,
            'tax_amount' => 45.00,
            'discount_amount' => 0,
            'valid_until' => now()->addDays(7)->format('Y-m-d'),
        ], $overrides);
    }

    private function createDraftQuotation(Service $service, array $overrides = []): Quotation
    {
        $booking = $this->bookingFor($service);

        $this->actingAs($this->admin)
            ->post(route('admin.quotations.store', $booking), $this->quotationPayload($overrides))
            ->assertSessionHasNoErrors();

        return Quotation::where('booking_id', $booking->id)->latest('version')->firstOrFail();
    }

    #[Test]
    public function store_rejects_a_discount_for_a_service_that_is_not_discount_eligible(): void
    {
        $service = $this->manualQuoteService();
        $booking = $this->bookingFor($service);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.quotations.store', $booking), $this->quotationPayload([
                'discount_amount' => 25.00,
            ]));

        $response->assertSessionHasErrors('discount_amount');
        $this->assertSame(0, Quotation::where('booking_id', $booking->id)->count());
    }

    #[Test]
    public function update_rejects_a_discount_for_a_service_that_is_not_discount_eligible(): void
    {
        $service = $this->manualQuoteService();
        $quotation = $this->createDraftQuotation($service);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.quotations.update', $quotation), $this->quotationPayload([
                'discount_amount' => 25.00,
            ]));

        $response->assertSessionHasErrors('discount_amount');
        $this->assertSame(1, Quotation::where('booking_id', $quotation->booking_id)->count());
        $this->assertSame('395.00', $quotation->refresh()->total_payable);
    }

    #[Test]
    public function store_accepts_a_discount_for_an_eligible_service(): void
    {
        $service = $this->manualQuoteService(['discount_eligible' => true]);
        $booking = $this->bookingFor($service);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.quotations.store', $booking), $this->quotationPayload([
                'discount_amount' => 25.00,
            ]));

        $response->assertSessionHasNoErrors();

        $quotation = Quotation::where('booking_id', $booking->id)->latest('version')->firstOrFail();

        $this->assertSame('25.00', $quotation->discount_amount);
        $this->assertSame('370.00', $quotation->total_payable);
    }

    #[Test]
    public function update_accepts_a_discount_for_an_eligible_service(): void
    {
        $service = $this->manualQuoteService(['discount_eligible' => true]);
        $quotation = $this->createDraftQuotation($service);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.quotations.update', $quotation), $this->quotationPayload([
                'discount_amount' => 25.00,
            ]));

        $response->assertSessionHasNoErrors();

        $revision = Quotation::where('booking_id', $quotation->booking_id)->where('version', 2)->firstOrFail();

        $this->assertSame('25.00', $revision->discount_amount);
        $this->assertSame('370.00', $revision->total_payable);
        $this->assertSame(Quotation::STATUS_REVISED, $quotation->refresh()->status);
    }

    #[Test]
    public function the_quotation_total_is_produced_by_the_canonical_pricing_calculator(): void
    {
        $service = $this->manualQuoteService(['discount_eligible' => true]);
        $booking = $this->bookingFor($service);

        $this->actingAs($this->admin)
            ->post(route('admin.quotations.store', $booking), $this->quotationPayload([
                'discount_amount' => 25.00,
            ]))
            ->assertSessionHasNoErrors();

        $quotation = Quotation::where('booking_id', $booking->id)->latest('version')->firstOrFail();

        $expected = app(PricingCalculatorService::class)->calculateComponents(
            100.00,
            200.00,
            50.00,
            45.00,
            25.00
        );

        $this->assertSame(370.00, $expected['total_payable']);
        $this->assertSame(325.00, $expected['subtotal_before_tax']);
        $this->assertSame(number_format($expected['total_payable'], 2, '.', ''), $quotation->total_payable);
    }

    #[Test]
    public function the_service_facade_and_the_pricing_service_agree_on_the_total(): void
    {
        $service = $this->fixedPriceService();

        $viaModel = $service->calculatePricing();
        $viaService = app(PricingCalculationService::class)->calculatePricing($service);

        $this->assertSame($viaService['total_payable'], $viaModel['total_payable']);
        $this->assertSame(413.00, $viaModel['total_payable']);
    }

    #[Test]
    public function a_manual_quote_service_has_no_fixed_checkout_price(): void
    {
        $service = $this->manualQuoteService([
            'government_fee' => 150.00,
            'government_fee_source_url' => 'https://example.gov.in/govt-fee',
            'government_fee_verified_at' => now(),
            'tax_amount' => 63.00,
            'tax_source_url' => 'https://example.gov.in/tax',
            'tax_verified_at' => now(),
        ]);

        $this->assertNull($service->totalPayable());
    }

    #[Test]
    public function a_manual_quote_request_mode_service_is_never_priced_as_fixed(): void
    {
        $service = Service::factory()->create([
            'category_id' => $this->category->id,
            'pricing_type' => 'fixed',
            'request_mode' => 'manual_quote',
            'cafe_service_charge' => 200.00,
            'cafe_charge_approved_at' => now(),
        ]);

        $this->assertTrue($service->requiresManualQuote());
        $this->assertFalse($service->isFixedPrice());

        $booking = $this->bookingFor($service);

        $this->assertNull($booking->refresh()->quotation_id);
        $this->assertSame(0, Quotation::where('booking_id', $booking->id)->count());
    }

    #[Test]
    public function a_fixed_price_service_keeps_its_approved_catalogue_price_in_a_quotation(): void
    {
        $service = $this->fixedPriceService();
        $booking = $this->bookingFor($service);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.quotations.store', $booking), $this->quotationPayload([
                'government_fee' => 150.00,
                'cafe_service_charge' => 999.00,
                'additional_charges' => 0,
                'tax_amount' => 63.00,
            ]));

        $response->assertSessionHasErrors('cafe_service_charge');

        $this->actingAs($this->admin)
            ->post(route('admin.quotations.store', $booking), $this->quotationPayload([
                'government_fee' => 150.00,
                'cafe_service_charge' => 200.00,
                'additional_charges' => 0,
                'tax_amount' => 63.00,
            ]))
            ->assertSessionHasNoErrors();

        $quotation = Quotation::where('booking_id', $booking->id)->latest('version')->firstOrFail();

        $this->assertSame('413.00', $quotation->total_payable);
        $this->assertSame(
            app(PricingCalculationService::class)->calculatePricing($service)['total_payable'],
            (float) $quotation->total_payable
        );
    }

    #[Test]
    public function the_display_calculator_total_includes_additional_charges_and_discount(): void
    {
        $calculator = app(PricingCalculatorService::class);

        $total = $calculator->totalPayable(
            100.00,
            now()->toDateTimeString(),
            50.00,
            'https://example.gov.in/govt-fee',
            now()->toDateTimeString(),
            10.00,
            'https://example.gov.in/tax',
            now()->toDateTimeString(),
            25.00,
            5.00
        );

        $this->assertSame(180.00, $total);
    }
}

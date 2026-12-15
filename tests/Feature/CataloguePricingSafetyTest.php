<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\PricingCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CataloguePricingSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected ServiceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->category = ServiceCategory::factory()->create(['is_active' => true]);
    }

    private function adminServicePayload(array $overrides = [], bool $withCover = true): array
    {
        $payload = [
            'name' => 'Safety Test Service',
            'category_id' => $this->category->id,
            'short_description' => 'Safety test service',
            'description' => 'Safety test service description',
            'price' => 150.00,
            'cafe_service_charge' => 100.00,
            'approve_cafe_charge' => true,
            'government_fee' => 50.00,
            'government_fee_source_url' => 'https://example.gov.in/fee',
            'government_fee_verified_at' => now()->toDateTimeString(),
            'request_mode' => 'standard',
            'verification_status' => 'verified',
            'approve_publication' => true,
            'is_active' => true,
            'duration' => 30,
            'pricing_type' => 'fixed',
            'tax_treatment_type' => 'not_applicable',
        ];

        if ($withCover) {
            $payload['cover_image'] = File::fake()->image('cover.jpg');
        }

        return array_merge($payload, $overrides);
    }

    private function fullyVerifiedService(array $overrides = []): Service
    {
        return Service::factory()->create(array_merge([
            'category_id' => $this->category->id,
            'name' => 'Fully Verified Service',
            'hindi_name' => null,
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
            'tax_amount' => 63.00,
            'tax_source_url' => 'https://example.gov.in/tax',
            'tax_verified_at' => now(),
            'discount_eligible' => false,
        ], $overrides));
    }

    #[Test]
    public function admin_cannot_create_a_service_with_conflicting_pricing_modes(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/admin/services', $this->adminServicePayload([
                'slug' => 'conflicting-pricing-mode',
                'pricing_type' => 'fixed',
                'request_mode' => 'manual_quote',
            ]));

        $response->assertSessionHasErrors('request_mode');
        $this->assertDatabaseMissing('services', ['slug' => 'conflicting-pricing-mode']);
    }

    #[Test]
    public function admin_cannot_update_a_service_into_conflicting_pricing_modes(): void
    {
        $service = Service::factory()->create([
            'category_id' => $this->category->id,
            'pricing_type' => 'fixed',
            'request_mode' => 'standard',
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.services.update', $service), $this->adminServicePayload([
                'pricing_type' => 'fixed',
                'request_mode' => 'manual_quote',
            ], withCover: false));

        $response->assertSessionHasErrors('request_mode');
        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'pricing_type' => 'fixed',
            'request_mode' => 'standard',
        ]);
    }

    #[Test]
    public function public_catalogue_total_is_the_server_calculated_pricing_total(): void
    {
        $service = $this->fullyVerifiedService();

        $expected = app(PricingCalculationService::class)->calculatePricing($service)['total_payable'];

        $this->assertSame(413.00, $expected);
        $this->assertSame($expected, $service->totalPayable());

        $this->get(route('services.catalog'))
            ->assertOk()
            ->assertSee('₹'.number_format($expected, 2));
    }

    #[Test]
    public function a_new_booking_persists_the_server_calculated_total(): void
    {
        $service = $this->fullyVerifiedService();
        $expected = app(PricingCalculationService::class)->calculatePricing($service)['total_payable'];

        $this->actingAs(User::factory()->create())
            ->post(route('services.apply.store', $service), [
                'customer_name' => 'Test Customer',
                'whatsapp_number' => '9876543210',
                'booking_date' => now()->addDay()->toDateString(),
                'booking_time' => '10:30',
            ])
            ->assertRedirect();

        $booking = Booking::query()->latest('id')->firstOrFail();

        $this->assertSame($expected, (float) $booking->total_amount);
        $this->assertNotSame((float) $service->cafe_service_charge, (float) $booking->total_amount);
    }

    #[Test]
    public function public_catalogue_skips_conflicting_services_and_logs_the_reason(): void
    {
        Log::spy();

        $conflicting = Service::factory()->create([
            'category_id' => $this->category->id,
            'name' => 'Conflicting Pricing Service XYZ999',
            'hindi_name' => null,
            'pricing_type' => 'fixed',
            'request_mode' => 'manual_quote',
        ]);

        $this->get(route('services.catalog'))
            ->assertOk()
            ->assertDontSee('Conflicting Pricing Service XYZ999');

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context = []) => ($context['service_id'] ?? null) === $conflicting->id
                && str_contains($message, 'catalogue'));
    }

    #[Test]
    public function category_hub_skips_conflicting_services_and_logs_the_reason(): void
    {
        Log::spy();

        $conflicting = Service::factory()->create([
            'category_id' => $this->category->id,
            'name' => 'Conflicting Hub Service XYZ999',
            'hindi_name' => null,
            'pricing_type' => 'fixed',
            'request_mode' => 'manual_quote',
        ]);

        $this->get(route('services.category-hub', $this->category))
            ->assertOk()
            ->assertDontSee('Conflicting Hub Service XYZ999');

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context = []) => ($context['service_id'] ?? null) === $conflicting->id
                && str_contains($message, 'catalogue'));
    }

    #[Test]
    public function a_discount_is_rejected_for_a_service_that_is_not_discount_eligible(): void
    {
        $service = $this->fullyVerifiedService(['discount_eligible' => false]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('not eligible for a discount');

        $service->calculatePricing(null, null, 25.00);
    }

    #[Test]
    public function a_discount_is_accepted_for_an_eligible_service(): void
    {
        $service = $this->fullyVerifiedService(['discount_eligible' => true]);

        $pricing = $service->calculatePricing(null, null, 25.00);

        $this->assertSame(25.00, $pricing['discount_amount']);
    }

    #[Test]
    public function admin_update_preserves_the_persisted_discount_eligibility(): void
    {
        $service = Service::factory()->create([
            'category_id' => $this->category->id,
            'discount_eligible' => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.services.update', $service), $this->adminServicePayload(withCover: false))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'discount_eligible' => true,
        ]);
    }
}

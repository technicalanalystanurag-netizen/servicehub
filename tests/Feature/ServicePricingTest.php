<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\ExpandedServiceCatalogSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ServicePricingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function unapproved_cafe_charges_are_not_displayed_or_bookable(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->create([
            'name' => 'Pending Fee Service',
            'price' => 987,
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
            'is_active' => true,
        ]);

        $this->get(route('services.catalog'))
            ->assertOk()
            ->assertSee('Pending')
            ->assertDontSee('₹987.00');

        $this->actingAs($user)
            ->get(route('services.apply', $service))
            ->assertRedirect(route('services.show', $service));

        $this->actingAs($user)
            ->post(route('services.apply.store', $service))
            ->assertRedirect(route('services.show', $service));

        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function price_filters_only_return_services_with_approved_charges(): void
    {
        $approved = Service::factory()->create([
            'name' => 'Approved Range Service',
            'cafe_service_charge' => 125,
            'cafe_charge_approved_at' => now(),
            'is_active' => true,
        ]);
        $pending = Service::factory()->create([
            'name' => 'Pending Range Service',
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
            'is_active' => true,
        ]);

        $this->get(route('services.catalog', ['min_price' => 100, 'max_price' => 150]))
            ->assertOk()
            ->assertSee($approved->name)
            ->assertDontSee($pending->name);
    }

    #[Test]
    public function unpublished_services_are_hidden_even_when_the_legacy_active_flag_is_set(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->create([
            'name' => 'Awaiting Publication Approval',
            'public_approved_at' => null,
            'is_active' => true,
        ]);

        $this->get(route('services.catalog'))
            ->assertOk()
            ->assertDontSee($service->name);

        $this->get(route('services.show', $service))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('services.apply', $service))
            ->assertNotFound();
    }

    #[Test]
    public function total_payable_is_available_only_when_every_fee_component_is_verified(): void
    {
        $service = Service::factory()->create([
            'cafe_service_charge' => '125.00',
            'cafe_charge_approved_at' => now(),
            'government_fee' => '25.00',
            'government_fee_source_url' => 'https://example.gov.in/fees',
            'government_fee_verified_at' => now(),
            'tax_amount' => null,
            'tax_source_url' => null,
            'tax_verified_at' => null,
        ]);

        $this->assertNull($service->totalPayable());

        $service->update([
            'tax_amount' => '5.00',
            'tax_source_url' => 'https://example.gov.in/tax',
            'tax_verified_at' => now(),
        ]);

        $this->assertSame(155.0, $service->fresh()->totalPayable());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'service.official_pricing_changed',
            'subject_id' => $service->id,
        ]);
    }

    #[Test]
    public function admin_can_approve_a_cafe_charge_and_the_change_is_audited(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $service = Service::factory()->create([
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.services.update', $service), [
                'name' => $service->name,
                'provider_id' => '',
                'category_id' => $service->category_id,
                'short_description' => $service->short_description,
                'description' => $service->description,
                'duration' => $service->duration,
                // price is a required column on the admin update form.
                'price' => $service->price,
                'cafe_service_charge' => '125.00',
                'approve_cafe_charge' => '1',
                'government_fee' => '25.00',
                'government_fee_note' => 'Fee must be verified.',
                'government_fee_source_url' => '',
                'government_fee_verified_at' => '',
                'eligibility' => 'Confirm eligibility on the official portal.',
                'tax_treatment_note' => 'Tax treatment not verified.',
                'tax_amount' => '',
                'tax_source_url' => '',
                'tax_verified_at' => '',
                'request_mode' => 'standard',
                'approve_publication' => '1',
                'verification_status' => 'verified',
                'is_active' => '1',
                'is_featured' => '0',
            ])
            ->assertSessionHasErrors(['government_fee_source_url', 'government_fee_verified_at']);

        $this->assertNull($service->fresh()->government_fee);

        $this->actingAs($admin)
            ->put(route('admin.services.update', $service), [
                'name' => $service->name,
                'provider_id' => '',
                'category_id' => $service->category_id,
                'short_description' => $service->short_description,
                'description' => $service->description,
                'duration' => $service->duration,
                // price is a required column on the admin update form.
                'price' => $service->price,
                'cafe_service_charge' => '125.00',
                'approve_cafe_charge' => '1',
                'government_fee' => '',
                'government_fee_note' => 'Fee to be confirmed on the official portal.',
                'government_fee_source_url' => '',
                'government_fee_verified_at' => '',
                'eligibility' => 'Confirm eligibility on the official portal.',
                'official_application_url' => '',
                'processing_notes' => '',
                'tax_treatment_note' => 'Tax treatment not verified.',
                'tax_amount' => '',
                'tax_source_url' => '',
                'tax_verified_at' => '',
                'request_mode' => 'standard',
                'approve_publication' => '1',
                'verification_status' => 'verified',
                'research_source_url' => '',
                'research_verified_at' => '',
                'is_active' => '1',
                'is_featured' => '0',
            ])
            ->assertRedirect(route('admin.services.index'));

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'cafe_service_charge' => '125.00',
            'cafe_charge_approved_by' => $admin->id,
        ]);
        $this->assertNotNull($service->fresh()->cafe_charge_approved_at);
        $this->assertSame($admin->id, $service->fresh()->public_approved_by);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'service.cafe_charge_changed',
            'subject_id' => $service->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'service.publication_changed',
            'subject_id' => $service->id,
        ]);
    }

    #[Test]
    public function admin_review_queue_separates_pending_and_published_services(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = Service::factory()->create([
            'name' => 'Pending Review Service',
            'public_approved_at' => null,
            'is_active' => true,
        ]);
        $published = Service::factory()->create([
            'name' => 'Published Review Service',
            'public_approved_at' => now(),
            'verification_status' => 'verified',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.services.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($pending->name)
            ->assertDontSee($published->name);

        $this->actingAs($admin)
            ->get(route('admin.services.index', ['status' => 'published']))
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee($pending->name);
    }

    #[Test]
    public function seeders_create_localized_categories_and_leave_new_charges_unapproved(): void
    {
        $this->seed(ServiceCategorySeeder::class);
        $this->seed(ServiceSeeder::class);
        $this->seed(ExpandedServiceCatalogSeeder::class);

        $this->assertSame(112, Service::count());
        $this->assertSame(0, Service::query()->whereNull('category_id')->count());
        $this->assertSame(0, Service::query()->whereNotNull('cafe_service_charge')->count());
        $this->assertSame(6, ServiceCategory::where('is_active', true)->count());
        $this->assertSame(0, Service::active()->count());

        $udyam = Service::where('slug', 'udyam-registration-information')->firstOrFail();
        $this->assertSame('0.00', $udyam->government_fee);
        $this->assertFalse($udyam->is_active);
        $this->assertFalse($udyam->hasApprovedCafeCharge());

        $this->assertTrue(ServiceCategory::where('slug', 'utility-bills-and-recharge')->exists());
        $this->assertTrue(ServiceCategory::where('slug', 'business-and-tax')->exists());
        $this->assertFalse(ServiceCategory::where('slug', 'travel-and-ticketing')->value('is_active'));
        $this->assertSame('manual_quote', Service::where('slug', 'custom-digital-paperwork-tasks')->value('request_mode'));

        $this->seed(ExpandedServiceCatalogSeeder::class);
        $this->assertSame(112, Service::count());
    }
}

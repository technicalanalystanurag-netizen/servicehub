<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected ServiceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->category = ServiceCategory::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
        ]);
    }

    #[Test]
    public function admin_can_create_service(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/admin/services', [
                'name' => 'PAN Card Service',
                'hindi_name' => 'पैन कार्ड सेवा',
                'slug' => 'pan-card-service',
                'category_id' => $this->category->id,
                'provider_id' => null,
                'short_description' => 'PAN card application assistance',
                'description' => 'Assistance with PAN card application',
                'document_checklist' => 'ID Proof\nPhoto\nSignature',
                'price' => 150.00,
                'cafe_service_charge' => 100.00,
                'cafe_charge_approved_at' => now(),
                'cafe_charge_approved_by' => $this->admin->id,
                'government_fee' => 50.00,
                'government_fee_note' => 'Official PAN card fee',
                'government_fee_source_url' => 'https://example.gov.in/pan-fee',
                'government_fee_verified_at' => now(),
                'eligibility' => 'Indian citizen above 18',
                'processing_notes' => 'Standard processing',
                'tax_treatment_note' => 'GST applicable',
                'tax_amount' => 18.00,
                'tax_source_url' => 'https://example.gov.in/tax',
                'tax_verified_at' => now(),
                'request_mode' => 'standard',
                'public_approved_at' => now(),
                'public_approved_by' => $this->admin->id,
                'verification_status' => 'verified',
                'is_featured' => false,
                'is_active' => true,
                'duration' => 30,
                'pricing_type' => 'fixed',
                'tax_jurisdiction' => 'uttar_pradesh',
                'tax_treatment_type' => 'exclusive',
                'tax_rate' => 18.00,
                'tax_effective_date' => now(),
                'discount_eligible' => true,
                'operator_earning_rule' => 'percentage_of_cafe_charge',
                'operator_earning_value' => 80.00,
                'refund_policy' => 'full_before_assignment',
                'sla_hours' => 48,
                'response_deadline_hours' => 24,
                'processing_deadline_hours' => 72,
                'cover_image' => File::fake()->image('cover.jpg'),
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('services', [
            'name' => 'PAN Card Service',
            'slug' => 'pan-card-service',
            'pricing_type' => 'fixed',
            'is_active' => true,
        ]);
    }

    #[Test]
    public function admin_can_update_service(): void
    {
        $service = Service::factory()->create([
            'name' => 'Old Name',
            'slug' => 'old-name',
            'cafe_service_charge' => 100.00,
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.services.update', $service), [
                'name' => 'Updated Name',
                'category_id' => $this->category->id,
                'short_description' => 'Updated description',
                'description' => 'Updated description text',
                'document_checklist' => 'ID Proof\nPhoto',
                'price' => 200.00,
                'cafe_service_charge' => 150.00,
                'cafe_charge_approved_at' => now(),
                'cafe_charge_approved_by' => $this->admin->id,
                'government_fee' => 60.00,
                'government_fee_note' => 'Updated fee',
                'government_fee_source_url' => 'https://example.gov.in/fee',
                'government_fee_verified_at' => now(),
                'eligibility' => 'Updated eligibility',
                'official_application_url' => 'https://example.gov.in/apply',
                'processing_notes' => 'Updated processing',
                'tax_treatment_note' => 'GST applicable',
                'tax_amount' => 20.00,
                'tax_source_url' => 'https://example.gov.in/tax',
                'tax_verified_at' => now(),
                'request_mode' => 'standard',
                'public_approved_at' => now(),
                'public_approved_by' => $this->admin->id,
                'verification_status' => 'verified',
                'research_source_url' => 'https://example.gov.in/research',
                'research_verified_at' => now(),
                'is_featured' => true,
                'is_active' => true,
                'duration' => 60,
                'pricing_type' => 'fixed',
                'tax_jurisdiction' => 'delhi',
                'tax_treatment_type' => 'inclusive',
                'tax_rate' => 12.00,
                'tax_effective_date' => now(),
                'discount_eligible' => true,
                'operator_earning_rule' => 'fixed_amount',
                'operator_earning_value' => 50.00,
                'refund_policy' => 'partial_after_assignment',
                'sla_hours' => 72,
                'response_deadline_hours' => 48,
                'processing_deadline_hours' => 96,
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => 'Updated Name',
            'cafe_service_charge' => 150.00,
            'pricing_type' => 'fixed',
            'tax_rate' => 12.00,
            'discount_eligible' => true,
            'sla_hours' => 72,
        ]);
    }

    #[Test]
    public function admin_can_delete_service(): void
    {
        $service = Service::factory()->create([
            'name' => 'To Be Deleted',
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.services.destroy', $service));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('services', [
            'id' => $service->id,
        ]);
    }

    #[Test]
    public function admin_can_list_services(): void
    {
        Service::factory()->count(3)->create([
            'category_id' => $this->category->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->get('/admin/services');

        $response->assertOk();
        $this->assertCount(3, $response->viewData('services'));
    }

    #[Test]
    public function admin_can_edit_service(): void
    {
        $service = Service::factory()->create([
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.services.edit', $service));

        $response->assertOk();
        $this->assertSame($service->id, $response->viewData('service')->id);
    }

    #[Test]
    public function customer_cannot_access_admin_service_endpoints(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $service = Service::factory()->create([
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($customer)
            ->get('/admin/services');

        $response->assertForbidden();

        $response = $this->actingAs($customer)
            ->post('/admin/services', []);

        $response->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicServiceCatalogTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function service_catalog_loads_for_guests(): void
    {
        $response = $this->get('/services');
        $response->assertOk();
        $response->assertSee('Choose Your Service');
        $response->assertSee('No reviewed services are available right now.');
    }

    #[Test]
    public function homepage_highlights_digital_cafe_features_and_service_search(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('heroServiceSearch');
        $response->assertSee('id="serviceCategoriesSection"', false);
        $response->assertSee('id="servicesCatalog"', false);
        $response->assertSee('id="howItWorksSection"', false);
    }

    #[Test]
    public function service_catalog_shows_only_active_services(): void
    {
        $activeService = Service::factory()->create(['is_active' => true, 'name' => 'Active Test Service']);
        $inactiveService = Service::factory()->create(['is_active' => false, 'name' => 'Inactive Test Service XYZ999']);

        $response = $this->get('/services');
        $response->assertOk();
        $response->assertSee($activeService->hindi_name ?? $activeService->name);
        $response->assertDontSee($inactiveService->name);
    }

    #[Test]
    public function service_catalog_loads_service_images_in_one_query(): void
    {
        Service::factory()->count(3)->create(['is_active' => true]);
        $imageQueries = 0;

        DB::listen(function ($query) use (&$imageQueries) {
            if (str_contains($query->sql, 'service_images')) {
                $imageQueries++;
            }
        });

        $this->get('/services')->assertOk();

        $this->assertSame(1, $imageQueries);
    }

    #[Test]
    public function service_catalog_filters_by_category(): void
    {
        $categorySlug = 'test-category-'.Str::random(8);
        $category = ServiceCategory::factory()->create(['is_active' => true, 'slug' => $categorySlug]);
        $categoryService = Service::factory()->create(['category_id' => $category->id, 'is_active' => true, 'name' => 'Category Service']);
        $otherCategoryService = Service::factory()->create(['is_active' => true, 'name' => 'Other Service XYZ999']);

        $response = $this->get('/services?category='.$categorySlug);
        $response->assertOk();
        $response->assertSee($categoryService->hindi_name ?? $categoryService->name);
        $response->assertDontSee($otherCategoryService->name);
    }

    #[Test]
    public function dedicated_category_hub_shows_only_publicly_approved_services(): void
    {
        $category = ServiceCategory::factory()->create([
            'name' => 'Identity Services',
            'slug' => 'identity-services',
            'description' => 'Guidance for identity services.',
        ]);
        $visibleService = Service::factory()->create([
            'category_id' => $category->id,
            'name' => 'Published Identity Service',
            'is_active' => true,
        ]);
        Service::factory()->create([
            'category_id' => $category->id,
            'name' => 'Unpublished Identity Service XYZ999',
            'public_approved_at' => null,
        ]);

        $response = $this->get(route('services.category', $category));

        $response->assertOk();
        $response->assertSee('Guidance for identity services.');
        $response->assertSee($visibleService->name);
        $response->assertDontSee('Unpublished Identity Service XYZ999');
        $response->assertSee('Digital Cafe charge');
        $response->assertSee('Pending verification');
    }

    #[Test]
    public function inactive_category_hub_is_not_public(): void
    {
        $category = ServiceCategory::factory()->create([
            'slug' => 'inactive-test-category',
            'is_active' => false,
        ]);

        $this->get(route('services.category', $category))
            ->assertNotFound();
    }

    #[Test]
    public function service_catalog_searches_services_and_keeps_the_search_term_visible(): void
    {
        $matchingService = Service::factory()->create(['is_active' => true, 'name' => 'Aadhaar Form Assistance']);
        $otherService = Service::factory()->create(['is_active' => true, 'name' => 'Exam Form Assistance']);

        $response = $this->get(route('services.catalog', ['q' => 'Aadhaar']));

        $response->assertOk();
        $response->assertSee($matchingService->hindi_name ?? $matchingService->name);
        $response->assertDontSee($otherService->name);
        $response->assertSee('value="Aadhaar"', false);
    }

    #[Test]
    public function service_application_page_shows_a_summary_and_associates_labels_with_fields(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->create(['is_active' => true, 'name' => 'Aadhaar Form Assistance']);

        $response = $this->actingAs($user)->get(route('services.apply', $service));

        $response->assertOk();
        $response->assertSee('Digital Cafe service charge');
        $response->assertSee('What happens next?');
        $response->assertSee('for="customer-name"', false);
        $response->assertSee('for="document-aadhaar"', false);
    }

    #[Test]
    public function service_detail_page_loads(): void
    {
        $service = Service::factory()->create(['is_active' => true]);

        $response = $this->get('/services/'.$service->slug);
        $response->assertOk();
        $response->assertSee($service->hindi_name ?? $service->name);
    }

    #[Test]
    public function service_detail_returns_404_for_inactive_service(): void
    {
        $service = Service::factory()->create(['is_active' => false]);

        $response = $this->get('/services/'.$service->slug);
        $response->assertNotFound();
    }

    #[Test]
    public function service_detail_returns_404_for_nonexistent_service(): void
    {
        $response = $this->get('/services/nonexistent-service');
        $response->assertNotFound();
    }
}

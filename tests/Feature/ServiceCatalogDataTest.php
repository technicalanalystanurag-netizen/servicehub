<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use Database\Seeders\EasyFormApplyCatalogCandidatesSeeder;
use Database\Seeders\ExpandedServiceCatalogSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ServiceCatalogDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ServiceCategorySeeder::class);
        $this->seed(ExpandedServiceCatalogSeeder::class);
    }

    #[Test]
    public function every_configured_official_portal_is_a_valid_absolute_url(): void
    {
        $services = Service::query()
            ->whereNotNull('official_application_url')
            ->where('official_application_url', '<>', '')
            ->get(['id', 'slug', 'official_application_url']);

        $this->assertNotEmpty($services, 'Expected at least one verified official portal in the catalog.');

        foreach ($services as $service) {
            $url = $service->official_application_url;

            $this->assertMatchesRegularExpression(
                '#^https?://#i',
                $url,
                "Service [{$service->slug}] has a non-absolute official portal URL: {$url}"
            );

            $host = parse_url($url, PHP_URL_HOST);
            $this->assertNotEmpty(
                $host,
                "Service [{$service->slug}] official portal URL is missing a host: {$url}"
            );
            $this->assertStringContainsString(
                '.',
                $host,
                "Service [{$service->slug}] official portal host looks invalid: {$host}"
            );
        }
    }

    #[Test]
    public function seeded_catalog_is_not_publicly_published_without_admin_approval(): void
    {
        $this->assertGreaterThan(0, Service::query()->count());

        $this->assertSame(
            0,
            Service::query()
                ->whereNotNull('public_approved_at')
                ->count(),
            'Freshly seeded services must not be publicly approved until an admin genuinely reviews them.'
        );

        $this->assertSame(
            0,
            Service::query()->where('is_active', true)->count(),
            'Freshly seeded services must stay inactive until an admin approves publication.'
        );
    }

    #[Test]
    public function easyformapply_aligned_services_are_present_and_unpublished(): void
    {
        $slugs = [
            'character-certificate',
            'kisan-credit-card-assistance',
            'mgnrega-job-card-assistance',
            'education-loan-portal-assistance',
            'driving-licence-test-slot',
            'aadhaar-update-download',
        ];

        foreach ($slugs as $slug) {
            $service = Service::query()->where('slug', $slug)->first();

            $this->assertNotNull($service, "Expected catalog service [{$slug}] to exist.");
            $this->assertFalse($service->is_active, "Service [{$slug}] must stay inactive until admin approval.");
            $this->assertNull($service->public_approved_at, "Service [{$slug}] must not be publicly approved by the seeder.");
            $this->assertNull($service->cafe_service_charge, "Service [{$slug}] must not get a fabricated cafe charge.");
            $fee = $service->government_fee;
            $this->assertTrue(
                $fee === null || (float) $fee === 0.0,
                "Service [{$slug}] must not get an unverified positive government fee."
            );
        }

        $this->assertSame(
            'https://myaadhaar.uidai.gov.in/',
            Service::query()->where('slug', 'aadhaar-update-download')->value('official_application_url')
        );
    }

    #[Test]
    public function easyform_catalog_leads_are_added_idempotently_as_unpublished_candidates(): void
    {
        $slugs = [
            'tenant-verification-assistance',
            'certificate-degree-verification-guidance',
            'hotel-tour-booking-enquiry',
            'travel-insurance-information',
            'international-visa-application-guidance',
        ];

        $initialCount = Service::query()->count();
        $this->seed(EasyFormApplyCatalogCandidatesSeeder::class);
        $countAfterFirstRun = Service::query()->count();
        $this->assertSame($initialCount + count($slugs), $countAfterFirstRun);
        $this->seed(EasyFormApplyCatalogCandidatesSeeder::class);

        $this->assertSame($countAfterFirstRun, Service::query()->count());

        $candidates = Service::query()->whereIn('slug', $slugs)->get();
        $this->assertCount(count($slugs), $candidates);

        foreach ($candidates as $candidate) {
            $this->assertFalse($candidate->is_active);
            $this->assertNull($candidate->public_approved_at);
            $this->assertSame('requires_admin_review', $candidate->verification_status);
            $this->assertNull($candidate->cafe_service_charge);
            $this->assertNull($candidate->government_fee);
            $this->assertNull($candidate->official_application_url);
            $this->assertNull($candidate->research_verified_at);
            $this->assertSame('https://easyformapply.com/#servicesCatalog', $candidate->research_source_url);
        }

        $this->assertFalse(
            ServiceCategory::query()->where('slug', 'travel-and-ticketing')->firstOrFail()->is_active,
            'Adding travel candidates must not enable an unverified category.'
        );

        $response = $this->get('/services');

        $response->assertOk();
        $response->assertSee('No reviewed services are available right now.');
        foreach ($candidates as $candidate) {
            $response->assertDontSee($candidate->name);
        }
    }

    #[Test]
    public function image_attribution_register_is_documented(): void
    {
        $path = public_path('images/service-catalog/ATTRIBUTION.md');

        $this->assertFileExists($path);

        $contents = file_get_contents($path);
        $this->assertStringContainsString('Attribution', $contents);
        $this->assertStringContainsString('original vector illustrations created for this project', $contents);
    }
}

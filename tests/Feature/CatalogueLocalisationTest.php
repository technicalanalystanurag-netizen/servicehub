<?php

namespace Tests\Feature;

use App\Models\Service;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Catalogue localisation guards.
 *
 * The catalogue serves Uttar Pradesh / India-wide customers, so it must not
 * carry wrong-state portals, and it must not expose a legacy page that could
 * report a successful submission without persisting anything.
 */
class CatalogueLocalisationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Hosts that belong to a single state and must never be published as a
     * general official portal for this catalogue.
     *
     * @var list<string>
     */
    private const BLOCKED_PORTAL_HOSTS = [
        'jharsewa.jharkhand.gov.in',
        'ekalyan.jharkhand.gov.in',
        'jceceb.jharkhand.gov.in',
        'jbvnl.co.in',
        'jusco',
    ];

    #[Test]
    public function the_shadowed_static_mgnrega_route_no_longer_exists(): void
    {
        $this->assertFalse(
            Route::has('services.manrega-job-card-assist'),
            'The shadowed static MGNREGA route must be removed, not revived.'
        );

        $this->assertFileDoesNotExist(
            resource_path('views/services/manrega-job-card-assist.blade.php'),
            'The legacy client-side-only MGNREGA page must be deleted.'
        );
    }

    #[Test]
    public function the_mgnrega_apply_path_never_reports_a_successful_submission(): void
    {
        $response = $this->get('/services/mgnrega-job-card-assistance/apply');

        // The generic (authenticated) apply route now owns this path, so a
        // guest is sent to sign in instead of seeing a fake success form.
        $response->assertRedirect();
        $response->assertDontSee('Submitted Successfully');
        $response->assertDontSee('मनरेगा जॉब कार्ड आवेदन', false);
    }

    #[Test]
    public function no_seeded_service_points_at_a_single_state_official_portal(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $offenders = Service::query()
            ->get(['slug', 'official_application_url'])
            ->filter(function (Service $service): bool {
                $url = (string) $service->official_application_url;

                if ($url === '') {
                    return false;
                }

                $host = strtolower((string) parse_url($url, PHP_URL_HOST));

                foreach (self::BLOCKED_PORTAL_HOSTS as $blocked) {
                    if ($host === $blocked || str_ends_with($host, '.'.$blocked)) {
                        return true;
                    }
                }

                return false;
            })
            ->pluck('slug')
            ->all();

        $this->assertSame(
            [],
            $offenders,
            'State-specific portals must not be published for an UP/India-wide catalogue: '.implode(', ', $offenders)
        );
    }

    #[Test]
    public function state_specific_seeded_services_stay_unpublished(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $stateSpecific = Service::query()
            ->get(['slug', 'name', 'short_description', 'description', 'eligibility', 'processing_notes', 'is_active', 'verification_status'])
            ->filter(fn (Service $service): bool => str_contains(
                strtolower(implode(' ', [
                    (string) $service->name,
                    (string) $service->short_description,
                    (string) $service->description,
                    (string) $service->eligibility,
                    (string) $service->processing_notes,
                ])),
                'jharkhand'
            ));

        $this->assertNotEmpty(
            $stateSpecific,
            'Expected the quarantined Jharkhand-specific row to still be seeded for admin review.'
        );

        foreach ($stateSpecific as $service) {
            $this->assertFalse(
                $service->is_active,
                "State-specific service [{$service->slug}] must stay inactive until an admin reviews it."
            );
            $this->assertNotSame(
                'verified',
                $service->verification_status,
                "State-specific service [{$service->slug}] must not be marked verified by the seeder."
            );
            $this->assertNull(
                $service->official_application_url,
                "State-specific service [{$service->slug}] must not ship a wrong-state portal link."
            );
        }
    }
}

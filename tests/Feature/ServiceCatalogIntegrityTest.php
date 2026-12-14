<?php

namespace Tests\Feature;

use App\Models\Service;
use Database\Seeders\ExpandedServiceCatalogSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Guards the honesty rules for the 46-service EasyFormApply-aligned catalog:
 * no invented government fees and no silent public approval.
 */
class ServiceCatalogIntegrityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function catalog_seeder_never_declares_a_government_fee_without_a_source(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $offenders = Service::query()
            ->whereNotNull('government_fee')
            ->where(function ($query) {
                $query->whereNull('government_fee_source_url')
                    ->orWhere('government_fee_source_url', '');
            })
            ->pluck('slug')
            ->all();

        $this->assertSame(
            [],
            $offenders,
            'Government fees must stay null until an official source URL is recorded: '.implode(', ', $offenders)
        );
    }

    #[Test]
    public function catalog_seeder_never_auto_approves_publication(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $this->assertSame(
            0,
            Service::query()->whereNotNull('public_approved_at')->count(),
            'The catalog seeder must not approve services for public display; an admin must do it explicitly.'
        );

        $publiclyVisible = Service::all()
            ->filter(fn (Service $service) => $service->isPubliclyAvailable())
            ->pluck('slug')
            ->all();

        $this->assertSame(
            [],
            $publiclyVisible,
            'Freshly seeded services must not be publicly visible: '.implode(', ', $publiclyVisible)
        );
    }

    #[Test]
    public function catalog_seeder_never_publishes_a_currency_figure_for_an_unverified_fee(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $this->assertNoCurrencyFiguresInUnverifiedFeeNotes();
    }

    #[Test]
    public function expanded_catalog_seeder_never_publishes_a_currency_figure_for_an_unverified_fee(): void
    {
        $this->seed(ServiceCategorySeeder::class);
        $this->seed(ExpandedServiceCatalogSeeder::class);

        $this->assertNoCurrencyFiguresInUnverifiedFeeNotes();
    }

    private function assertNoCurrencyFiguresInUnverifiedFeeNotes(): void
    {
        $offenders = Service::query()
            ->whereNull('government_fee')
            ->get(['slug', 'government_fee_note'])
            ->filter(fn (Service $service) => preg_match('/(?:Rs|₹)\s*\d/i', (string) $service->government_fee_note))
            ->pluck('slug')
            ->all();

        $this->assertSame(
            [],
            $offenders,
            'Unverified government fees must read as Pending, never as a currency figure: '.implode(', ', $offenders)
        );
    }
}

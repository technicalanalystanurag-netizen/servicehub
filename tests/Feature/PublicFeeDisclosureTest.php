<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The government fee is collected by the platform with the customer's
 * payment, so the public pages must never tell a customer to pay it again
 * on the government portal.
 *
 * The wording lives in one place (`config('ui.disclosure')`) so the six
 * public surfaces cannot drift apart again.
 */
class PublicFeeDisclosureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Copy that contradicts the implemented and receipted behaviour.
     */
    private const CONTRADICTING_PHRASES = [
        'not included in the above amount',
        'paid directly to the respective government portal',
        'paid directly to designated authorities',
        'may be paid separately to the portal',
        'paid directly to the government.',
        'paid directly to government)',
        'paid directly to government portals',
    ];

    #[Test]
    public function the_public_pages_state_that_the_government_fee_is_collected_with_the_payment(): void
    {
        $canonical = config('ui.disclosure.government_fee_inline');

        $this->assertNotEmpty($canonical, 'A canonical government-fee disclosure must be configured.');

        foreach ([route('home'), route('services.catalog'), route('terms'), route('refund')] as $url) {
            $response = $this->get($url);

            $response->assertOk();

            $this->assertStringContainsString(
                $canonical,
                $response->getContent(),
                "The canonical government-fee disclosure is missing from {$url}."
            );
        }
    }

    #[Test]
    public function the_public_pages_never_claim_the_government_fee_is_paid_separately(): void
    {
        foreach ([route('home'), route('services.catalog'), route('terms'), route('refund')] as $url) {
            $content = (string) $this->get($url)->getContent();

            foreach (self::CONTRADICTING_PHRASES as $phrase) {
                $this->assertStringNotContainsStringIgnoringCase(
                    $phrase,
                    $content,
                    "The public page {$url} contradicts the collected-fee behaviour with: {$phrase}"
                );
            }
        }
    }

    #[Test]
    public function the_order_tracking_page_states_that_the_government_fee_is_collected_with_the_payment(): void
    {
        $category = ServiceCategory::factory()->create(['is_active' => true]);
        $service = Service::factory()->create([
            'category_id' => $category->id,
            'pricing_type' => 'fixed',
            'request_mode' => 'standard',
            'cafe_service_charge' => 200.00,
            'cafe_charge_approved_at' => now(),
            'government_fee' => 150.00,
            'government_fee_source_url' => 'https://example.gov.in/govt-fee',
            'government_fee_verified_at' => now(),
            'tax_treatment_type' => 'not_applicable',
        ]);

        $booking = Booking::factory()->create([
            'user_id' => User::factory()->create(),
            'service_id' => $service->id,
            'status' => 'pending',
            'payment_status' => 'paid',
            'total_amount' => 350.00,
            'tracking_code' => 'TDP-FEE-0001',
        ]);

        $response = $this->get(route('orders.track', ['code' => $booking->tracking_code]));

        $response->assertOk();
        $response->assertSee(config('ui.disclosure.government_fee_inline'), false);

        foreach (self::CONTRADICTING_PHRASES as $phrase) {
            $this->assertStringNotContainsStringIgnoringCase(
                $phrase,
                (string) $response->getContent(),
                "The tracking page contradicts the collected-fee behaviour with: {$phrase}"
            );
        }
    }

    #[Test]
    public function the_public_views_never_hardcode_fee_or_availability_claims(): void
    {
        $forbidden = [
            'Fees ₹20 se start',
            'Starting ₹20',
            '₹20–₹400',
            '₹30–₹120',
            'Apply online 24/7',
            'across all districts of Uttar Pradesh and pan-India',
        ];

        foreach ([
            base_path('resources/views/welcome.blade.php'),
            base_path('resources/views/layouts/app.blade.php'),
        ] as $path) {
            $contents = (string) file_get_contents($path);

            foreach ($forbidden as $phrase) {
                $this->assertStringNotContainsString(
                    $phrase,
                    $contents,
                    basename($path)." still publishes an unverified claim: {$phrase}"
                );
            }
        }
    }

    #[Test]
    public function the_homepage_prices_come_from_the_published_catalogue(): void
    {
        $category = ServiceCategory::factory()->create([
            'name' => 'Homepage Pricing Category',
            'is_active' => true,
        ]);

        $service = Service::factory()->create([
            'category_id' => $category->id,
            'name' => 'Homepage Priced Service',
            'pricing_type' => 'fixed',
            'request_mode' => 'standard',
            'cafe_service_charge' => 75,
            'cafe_charge_approved_at' => now(),
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Homepage Priced Service');
        $response->assertSee('₹75');
    }

    #[Test]
    public function the_public_views_and_email_templates_use_the_canonical_disclosure(): void
    {
        $canonical = config('ui.disclosure.government_fee_inline');

        $paths = [
            base_path('resources/views/welcome.blade.php'),
            base_path('resources/views/services/catalog.blade.php'),
            base_path('resources/views/policies/terms.blade.php'),
            base_path('resources/views/policies/refund.blade.php'),
            base_path('resources/views/orders/track.blade.php'),
            base_path('resources/views/bookings/apply.blade.php'),
            base_path('resources/views/emails/booking-confirmation.blade.php'),
            base_path('resources/views/emails/admin_application_notification.blade.php'),
        ];

        foreach ($paths as $path) {
            $contents = (string) file_get_contents($path);

            foreach (self::CONTRADICTING_PHRASES as $phrase) {
                $this->assertStringNotContainsStringIgnoringCase(
                    $phrase,
                    $contents,
                    basename($path)." contradicts the collected-fee behaviour with: {$phrase}"
                );
            }
        }

        // The canonical sentence is rendered from configuration, so the copy
        // itself only has to exist in one place.
        $this->assertStringContainsString(
            'config(\'ui.disclosure.government_fee_inline\')',
            (string) file_get_contents(base_path('resources/views/orders/track.blade.php'))
        );
    }
}

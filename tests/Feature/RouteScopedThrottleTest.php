<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Every throttled route must keep its own budget.
 *
 * Laravel's default throttle signature is the visitor (the user id, or the
 * domain and IP for a guest), so two different routes share one bucket. A
 * customer who fills in the application form would then spend the tracking
 * page's budget, and the tracking page would spend the application's budget.
 */
class RouteScopedThrottleTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_tracking_page_does_not_spend_the_application_form_budget(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create(['user_id' => $user->id]);

        // The tracking page allows 30 requests a minute, the application form
        // only 5. The tracking traffic must not consume the form's budget.
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($user)
                ->get(route('orders.track', ['code' => $booking->tracking_code]))
                ->assertOk();
        }

        $response = $this->actingAs($user)
            ->post(route('services.apply.store', $service), ['customer_name' => '']);

        $this->assertNotSame(
            429,
            $response->getStatusCode(),
            'The application form must not be throttled by unrelated tracking-page traffic.'
        );
    }

    #[Test]
    public function the_application_form_budget_is_still_enforced_on_its_own_route(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->create(['is_active' => true]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($user)
                ->post(route('services.apply.store', $service), ['customer_name' => ''])
                ->assertRedirect();
        }

        $response = $this->actingAs($user)
            ->post(route('services.apply.store', $service), ['customer_name' => '']);

        $response->assertStatus(429);
    }

    #[Test]
    public function the_tracking_page_budget_is_still_enforced_on_its_own_route(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $user->id]);

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->actingAs($user)
                ->get(route('orders.track', ['code' => $booking->tracking_code]))
                ->assertOk();
        }

        $response = $this->actingAs($user)
            ->get(route('orders.track', ['code' => $booking->tracking_code]));

        $response->assertStatus(429);
    }
}

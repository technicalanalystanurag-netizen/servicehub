<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function customer_dashboard_renders_stats_recommendations_and_bookings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $featured = Service::factory()->create(['is_featured' => true, 'is_active' => true]);
        Service::factory()->create(['is_featured' => false]);

        Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $featured->id,
            'booking_date' => now()->addDays(2)->toDateString(),
            'booking_time' => '10:30',
            'status' => 'approved',
        ]);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Find Trusted Services Near You')
            ->assertSee('Services Available')
            ->assertSee('Recommended for you')
            ->assertSee($featured->name)
            ->assertSee('Upcoming bookings')
            ->assertSee('Recent activity');
    }

    #[Test]
    public function customer_dashboard_renders_empty_states_without_data(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('No upcoming bookings')
            ->assertSee('No activity yet.');
    }

    #[Test]
    public function admin_dashboard_renders_provider_sections(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = Provider::create([
            'name' => 'Apex Notary',
            'email' => 'apex@example.com',
            'phone' => '9876543210',
            'specialization' => 'Document attestation',
            'status' => 'available',
        ]);

        Booking::factory()->create([
            'provider_id' => $provider->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Executive dashboard')
            ->assertSee('Top Providers')
            ->assertSee('Apex Notary');
    }
}

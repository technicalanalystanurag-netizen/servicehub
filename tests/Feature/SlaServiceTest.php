<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SlaEvent;
use App\Models\User;
use App\Services\SlaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SlaServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SlaService $slaService;

    protected User $admin;

    protected ServiceCategory $category;

    protected Service $service;

    protected Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->slaService = app(SlaService::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->category = ServiceCategory::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
        ]);
        $this->service = Service::factory()->create([
            'category_id' => $this->category->id,
            'sla_hours' => 24,
            'is_active' => true,
            'public_approved_at' => now(),
            'verification_status' => 'verified',
        ]);
        $this->booking = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);
    }

    #[Test]
    public function records_sla_event_for_new_booking(): void
    {
        $event = $this->slaService->recordEvent(
            $this->booking,
            'request_received',
            'request'
        );

        $this->assertInstanceOf(SlaEvent::class, $event);
        $this->assertSame('request_received', $event->event_type);
        $this->assertSame('request', $event->stage);
        $this->assertSame(24 * 60, $event->sla_minutes); // 24 hours
        $this->assertFalse($event->is_breached);
    }

    #[Test]
    public function detects_sla_breach_when_overdue(): void
    {
        $booking = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $event = $this->slaService->recordEvent(
            $booking,
            'request_received',
            'request',
            $booking->created_at->copy()->addHours(25)
        );

        $this->assertTrue($event->is_breached);
        $this->assertNotNull($event->breached_at);
    }

    #[Test]
    public function does_not_breach_within_sla(): void
    {
        $booking = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $event = $this->slaService->recordEvent(
            $booking,
            'request_received',
            'request',
            $booking->created_at->copy()->addHours(1)
        );

        $this->assertFalse($event->is_breached);
        $this->assertNull($event->breached_at);
    }

    #[Test]
    public function duration_minutes_is_the_elapsed_time_since_the_booking_was_created(): void
    {
        $booking = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $event = $this->slaService->recordEvent(
            $booking,
            'request_received',
            'request',
            $booking->created_at->copy()->addHours(25)
        );

        $this->assertSame(
            25 * 60,
            $event->duration_minutes,
            'duration_minutes must be the positive elapsed time since booking creation.'
        );
    }

    #[Test]
    public function duration_minutes_is_never_negative_for_an_event_older_than_the_booking(): void
    {
        $booking = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $event = $this->slaService->recordEvent(
            $booking,
            'request_received',
            'request',
            $booking->created_at->copy()->subHours(3)
        );

        $this->assertSame(
            0,
            $event->duration_minutes,
            'duration_minutes must never be negative; the column is an unsigned integer.'
        );
    }

    #[Test]
    public function get_sla_minutes_uses_service_config(): void
    {
        $booking = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $minutes = $this->slaService->getSlaMinutes($booking, 'request_received');

        $this->assertSame(24 * 60, $minutes); // 24 hours from service config
    }

    #[Test]
    public function get_compliance_rate_returns_100_when_no_breaches(): void
    {
        $booking = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $this->slaService->recordEvent($booking, 'request_received', 'request');

        $rate = $this->slaService->getComplianceRate($booking);

        $this->assertSame(100.0, $rate);
    }

    #[Test]
    public function get_all_breaches_returns_only_breached_events(): void
    {
        $booking1 = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $booking2 = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        // booking1: created 100 hours ago → breached
        $this->slaService->recordEvent(
            $booking1,
            'request_received',
            'request',
            $booking1->created_at->copy()->addHours(100)
        );

        // booking2: created 1 hour ago → not breached
        $this->slaService->recordEvent($booking2, 'request_received', 'request', now());

        $breaches = $this->slaService->getAllBreaches();

        $this->assertCount(1, $breaches);
        $this->assertSame($booking1->id, $breaches->first()->booking_id);
    }

    #[Test]
    public function marks_overdue_as_breached(): void
    {
        $booking = Booking::factory()->create([
            'service_id' => $this->service->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);

        $event = $this->slaService->recordEvent($booking, 'request_received', 'request', now());

        $this->assertFalse($event->is_breached);

        // Manually set due_at to be in the past to simulate overdue
        $event->update(['due_at' => now()->subHours(1)]);

        $count = $this->slaService->markOverdueAsBreached();

        $this->assertSame(1, $count);
        $this->assertTrue($event->fresh()->is_breached);
    }
}

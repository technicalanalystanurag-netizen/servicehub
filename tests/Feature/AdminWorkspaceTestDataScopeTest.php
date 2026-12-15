<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The admin desk keeps QA/demo rows out of the queue outside the QA runtime.
 *
 * The Scout branch of the request queue filters `is_test = false`. The
 * database fallback has to apply exactly the same scope, otherwise the same
 * search returns different rows depending on whether the search index happens
 * to be reachable.
 *
 * The scope is environment aware on purpose: while APP_ENV=qa every created
 * record is tagged is_test=true (see the QaTestDataObserver), including the
 * bookings a QA session creates through the public form. Hiding those rows
 * would empty the desk in the QA runtime and make the end-to-end journey
 * impossible to exercise.
 */
class AdminWorkspaceTestDataScopeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    #[Test]
    public function the_request_queue_hides_qa_test_bookings(): void
    {
        $admin = $this->admin();

        Booking::factory()->create([
            'status' => 'pending',
            'customer_name' => 'Live Queue Customer',
            'is_test' => false,
        ]);
        $qaBooking = Booking::factory()->create([
            'status' => 'pending',
            'customer_name' => 'QA Fixture Customer',
            'is_test' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin/requests');

        $response->assertOk();
        $response->assertSee('Live Queue Customer');
        $response->assertDontSee('QA Fixture Customer');
        $response->assertDontSee($qaBooking->tracking_code);
    }

    #[Test]
    public function searching_for_a_qa_test_booking_returns_nothing(): void
    {
        $admin = $this->admin();
        $qaBooking = Booking::factory()->create([
            'status' => 'pending',
            'customer_name' => 'QA Fixture Customer',
            'is_test' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/requests?q='.urlencode($qaBooking->tracking_code));

        $response->assertOk();
        $this->assertTrue(
            $response->viewData('requests')->isEmpty(),
            'The search must not return a QA fixture booking.'
        );
        $response->assertDontSee('QA Fixture Customer');
        $response->assertSee('No Active Requests Match');
    }

    #[Test]
    public function the_database_fallback_keeps_the_scope_of_the_scout_branch(): void
    {
        $admin = $this->admin();
        $qaBooking = Booking::factory()->create([
            'status' => 'pending',
            'customer_name' => 'QA Fixture Customer',
            'is_test' => true,
        ]);

        // The Scout branch is unreachable here (no search index is running), so
        // the controller falls back to the database. The fallback must apply
        // the same `is_test = false` scope as the Scout branch.
        config(['scout.driver' => 'meilisearch']);

        $response = $this->actingAs($admin)
            ->get('/admin/requests?q='.urlencode($qaBooking->tracking_code));

        $response->assertOk();
        $this->assertTrue(
            $response->viewData('requests')->isEmpty(),
            'The database fallback must apply the same scope as the Scout branch.'
        );
        $response->assertDontSee('QA Fixture Customer');
    }

    #[Test]
    public function the_archive_history_hides_qa_test_bookings(): void
    {
        $admin = $this->admin();

        Booking::factory()->create([
            'status' => 'completed',
            'customer_name' => 'Live Archived Customer',
            'is_test' => false,
        ]);
        $qaBooking = Booking::factory()->create([
            'status' => 'completed',
            'customer_name' => 'QA Fixture Customer',
            'is_test' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin/history');

        $response->assertOk();
        $response->assertSee('Live Archived Customer');
        $response->assertDontSee('QA Fixture Customer');
        $this->assertNotContains(
            $qaBooking->tracking_code,
            $response->viewData('records')->pluck('tracking_code')->all(),
            'The archive must not list a QA fixture booking.'
        );
    }

    #[Test]
    public function the_qa_runtime_desk_still_shows_bookings_created_during_the_session(): void
    {
        $admin = $this->admin();

        $qaBooking = Booking::factory()->create([
            'status' => 'pending',
            'customer_name' => 'QA Session Customer',
            'is_test' => true,
        ]);

        // The QA runtime tags every record it creates as test data, so the
        // desk must not hide the bookings the running session creates.
        $previousEnvironment = app()->environment();
        app()->detectEnvironment(fn () => 'qa');

        try {
            $response = $this->actingAs($admin)
                ->get('/admin/requests?q='.urlencode($qaBooking->tracking_code));

            $response->assertOk();
            $this->assertCount(
                1,
                $response->viewData('requests'),
                'The QA desk must list the booking the session just created.'
            );
            $response->assertSee('QA Session Customer');
        } finally {
            app()->detectEnvironment(fn () => $previousEnvironment);
        }
    }
}

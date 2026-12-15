<?php

namespace Tests\Feature;

use App\Mail\BookingCompletedMail;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\CashfreeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminBookingProcessingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function customer_booking_detail_renders_without_exposing_tracking_data_to_a_third_party_qr_service(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'payment_status' => Booking::PAYMENT_STATUS_PENDING_REVIEW,
        ]);

        $response = $this->actingAs($customer)->get(route('bookings.show', $booking));

        $response->assertOk();
        $response->assertSee($booking->service->name);
        $response->assertDontSee('api.qrserver.com', false);
    }

    #[Test]
    public function admin_processing_list_route_is_not_shadowed_by_the_booking_detail_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create(['status' => 'completion_review']);

        $response = $this->actingAs($admin)->get('/admin/bookings/process');

        $response->assertOk();
        $response->assertSee($booking->tracking_code);
        $response->assertSee(route('admin.bookings.process.show', $booking), false);
    }

    #[Test]
    public function admin_processing_list_renders_guest_bookings_without_a_customer_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'user_id' => null,
            'customer_name' => 'Guest Customer',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get('/admin/bookings/process');

        $response->assertOk();
        $response->assertSee('Guest Customer');
    }

    #[Test]
    public function admin_processing_form_controls_have_programmatic_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'status' => 'completion_review',
            'payment_status' => Booking::PAYMENT_STATUS_PAID,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.bookings.process.show', $booking));

        $response->assertOk();
        $response->assertSee('for="estimated_completion_at"', false);
        $response->assertSee('id="estimated_completion_at"', false);
        $response->assertSee('for="completion_notes"', false);
        $response->assertSee('id="completion_notes"', false);
    }

    #[Test]
    public function admin_can_complete_a_reviewed_booking_without_notes_and_records_the_transition(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['email' => 'customer@example.com']);
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'customer_email' => $customer->email,
            'status' => 'completion_review',
            'payment_status' => Booking::PAYMENT_STATUS_PAID,
            'admin_notes' => 'Existing admin note',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.bookings.process.complete', $booking));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(Booking::STATUS_COMPLETED, $booking->status);
        $this->assertNotNull($booking->completed_at);
        $this->assertSame('Existing admin note', $booking->admin_notes);

        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'completion_review',
            'to_status' => Booking::STATUS_COMPLETED,
            'actor_id' => $admin->id,
        ]);

        Mail::assertSent(BookingCompletedMail::class, function (BookingCompletedMail $mail) use ($booking, $customer): bool {
            return $mail->booking->id === $booking->id
                && $mail->recipient === $customer->email
                && $mail->note === '';
        });
    }

    #[Test]
    public function admin_cannot_complete_a_booking_outside_completion_review(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'status' => 'cancelled',
            'payment_status' => Booking::PAYMENT_STATUS_CANCELLED,
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.bookings.process.complete', $booking));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertSame('cancelled', $booking->fresh()->status);
        Mail::assertNothingSent();
    }

    #[Test]
    public function cashfree_order_creation_failure_returns_the_public_payment_error_contract(): void
    {
        $customer = User::factory()->create();
        $service = Service::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_accepted',
            'payment_status' => Booking::PAYMENT_STATUS_PENDING_REVIEW,
        ]);
        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'status' => Quotation::STATUS_ACCEPTED,
            'total_payable' => 150.00,
            'valid_until' => now()->addDays(7),
        ]);
        $booking->update(['quotation_id' => $quotation->id]);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createOrder')
            ->once()
            ->andThrow(new \RuntimeException('Cashfree is unavailable.'));
        $this->app->instance(CashfreeService::class, $cashfree);

        $response = $this->actingAs($customer)->postJson(route('bookings.payment.initiate', $booking));

        $response->assertStatus(500);
        $response->assertExactJson([
            'error' => 'Failed to initiate payment. Please try again.',
        ]);
        $this->assertDatabaseCount('payment_transactions', 0);
        $this->assertSame(Booking::PAYMENT_STATUS_PENDING_REVIEW, $booking->fresh()->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_PENDING, 'pending');
    }

    #[Test]
    public function starting_work_does_not_claim_customer_notification_when_the_email_fails(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'status' => 'approved',
            'payment_status' => Booking::PAYMENT_STATUS_PAID,
        ]);

        $notifications = Mockery::mock(BookingNotificationService::class);
        $notifications->shouldReceive('sendWorkStarted')
            ->once()
            ->andReturn(['status' => 'failed', 'error' => 'Mail transport unavailable.']);
        $this->app->instance(BookingNotificationService::class, $notifications);

        $response = $this->actingAs($admin)->patch(route('admin.requests.progress', $booking));

        $response->assertRedirect();
        $response->assertSessionMissing('success');
        $response->assertSessionHas('warning');
        $this->assertSame('in_progress', $booking->fresh()->status);
    }

    #[Test]
    public function starting_work_does_not_claim_customer_notification_when_the_email_is_skipped(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'status' => 'approved',
            'payment_status' => Booking::PAYMENT_STATUS_PAID,
        ]);

        $notifications = Mockery::mock(BookingNotificationService::class);
        $notifications->shouldReceive('sendWorkStarted')
            ->once()
            ->andReturn(['status' => 'skipped', 'message' => 'No customer email.']);
        $this->app->instance(BookingNotificationService::class, $notifications);

        $response = $this->actingAs($admin)->patch(route('admin.requests.progress', $booking));

        $response->assertRedirect();
        $response->assertSessionMissing('success');
        $response->assertSessionHas('warning');
        $this->assertSame('in_progress', $booking->fresh()->status);
    }
}

<?php

namespace Tests\Feature;

use App\Mail\AdminBookingNotification;
use App\Mail\BookingStatusUpdatedMail;
use App\Models\Booking;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingNotificationService;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookingEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function createVerifiedUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    #[Test]
    public function duplicate_submission_is_prevented(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => true]);

        // First submission
        $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
            'customer_email' => 'john@example.com',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
        ])->assertRedirect();

        // Second submission with same data within 5 minutes should be blocked
        $response = $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
            'customer_email' => 'john@example.com',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '11:00',
        ]);

        $response->assertSessionHasErrors('_duplicate');

        // Only one booking should exist
        $this->assertDatabaseCount('bookings', 1);
    }

    #[Test]
    public function booking_remains_saved_even_when_email_notifications_are_sent(): void
    {
        Mail::fake();

        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => true]);

        $response = $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
            'customer_email' => 'john@example.com',
            'customer_notes' => 'Test notes',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
        ]);

        // Booking should be saved and email notifications queued
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking = Booking::first();
        $this->assertNotNull($booking);
        $this->assertEquals('john@example.com', $booking->customer_email);

        // Admin email should be queued
        Mail::assertQueued(AdminBookingNotification::class);
    }

    #[Test]
    public function invalid_email_is_rejected(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => true]);

        $response = $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
            'customer_email' => 'not-an-email',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
        ]);

        $response->assertSessionHasErrors('customer_email');
        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function invalid_document_is_rejected(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => true]);

        $response = $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
            'customer_email' => 'john@example.com',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
            'documents' => [
                UploadedFile::fake()->create('document.exe', 100)->size(100),
            ],
        ]);

        $response->assertSessionHasErrors('documents.0');
        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function custom_task_booking_triggers_admin_email(): void
    {
        Mail::fake();

        $user = $this->createVerifiedUser();
        $this->actingAs($user);
        Service::factory()->create([
            'slug' => 'custom-digital-paperwork-tasks',
            'request_mode' => 'manual_quote',
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
            'price' => 0,
        ]);

        $response = $this->post('/custom-task', [
            'name' => 'Jane Doe',
            'phone' => '+91 92969 75194',
            'email' => 'jane@example.com',
            'task_description' => 'Please format my resume document',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
            'documents' => [
                UploadedFile::fake()->image('resume.jpg')->size(100),
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking = Booking::first();
        $this->assertNotNull($booking);

        // Admin booking notification should be queued
        Mail::assertQueued(AdminBookingNotification::class);
    }

    #[Test]
    public function booking_notification_service_directly_sends_emails(): void
    {
        Mail::fake();

        $user = $this->createVerifiedUser();
        $service = Service::factory()->create(['is_active' => true]);

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
            'customer_email' => 'john@example.com',
            'tracking_code' => 'TDP-TEST-TEST',
            'receipt_number' => 'RCP-TEST-TEST',
            'total_amount' => 100.00,
            'status' => 'pending',
            'booking_date' => now()->addDays(7),
            'booking_time' => '10:00',
        ]);

        $this->app->make(BookingNotificationService::class)
            ->notifyNewBooking($booking);

        // Assert admin booking notification was queued
        Mail::assertQueued(AdminBookingNotification::class);
    }

    #[Test]
    public function all_quotation_notification_templates_render_successfully(): void
    {
        config([
            'mail.default' => 'array',
            'services.admin_notifications.email' => 'admin@example.test',
        ]);

        $booking = Booking::factory()->create([
            'customer_email' => 'customer@example.test',
            'tracking_code' => 'TDP-TEST-QUOTATION-MAIL',
        ]);
        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $booking->user_id,
        ]);

        $notifications = $this->app->make(BookingNotificationService::class);
        $results = [
            $notifications->sendQuotationPrepared($booking, $quotation),
            $notifications->sendQuotationAccepted($booking, $quotation),
            $notifications->sendQuotationDeclined($booking, $quotation),
            $notifications->sendQuotationClarificationRequested($booking, $quotation, 'Please clarify the scope.'),
        ];

        $this->assertSame(
            ['sent', 'sent', 'sent', 'sent'],
            array_column($results, 'status'),
        );

        foreach (['quotation_prepared', 'quotation_accepted', 'quotation_declined', 'quotation_clarification'] as $eventType) {
            $this->assertDatabaseHas('notification_logs', [
                'booking_id' => $booking->id,
                'event_type' => $eventType,
                'delivery_status' => 'sent',
            ]);
        }
    }

    #[Test]
    public function admin_status_change_sends_customer_status_update_email(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $customer = $this->createVerifiedUser();
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'customer_email' => 'john@example.com',
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'tracking_code' => 'TDP-TEST-STAT',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.bookings.update-status', $booking), [
            'status' => 'approved',
        ]);

        $response->assertRedirect();
        $booking->refresh();
        $this->assertSame('approved', $booking->status);

        Mail::assertSent(BookingStatusUpdatedMail::class, function ($mail) use ($booking) {
            return $mail->booking->id === $booking->id
                && $mail->oldStatus === 'pending'
                && $mail->newStatus === 'approved';
        });
    }

    #[Test]
    public function no_status_update_email_when_status_unchanged(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $customer = $this->createVerifiedUser();
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'customer_email' => 'john@example.com',
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        $this->actingAs($admin)->patch(route('admin.bookings.update-status', $booking), [
            'status' => 'pending',
        ])->assertRedirect();

        Mail::assertNotSent(BookingStatusUpdatedMail::class);
    }

    #[Test]
    public function status_update_skips_when_customer_email_missing(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $customer = $this->createVerifiedUser();
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'customer_email' => null,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        $this->actingAs($admin)->patch(route('admin.bookings.update-status', $booking), [
            'status' => 'approved',
        ])->assertRedirect();

        Mail::assertNotSent(BookingStatusUpdatedMail::class);
    }

    #[Test]
    public function work_started_notification_uses_the_status_mail_argument_order(): void
    {
        Mail::fake();

        $booking = Booking::factory()->create([
            'customer_email' => 'customer@example.test',
            'status' => 'approved',
            'estimated_completion_at' => now()->addDay(),
        ]);
        $booking->update(['status' => 'in_progress']);

        $result = $this->app->make(BookingNotificationService::class)->sendWorkStarted($booking, 'approved');

        $this->assertSame('sent', $result['status']);
        $sent = Mail::sent(BookingStatusUpdatedMail::class);
        $this->assertCount(1, $sent);
        $mail = $sent->first();
        $this->assertSame($booking->id, $mail->booking->id);
        $this->assertSame('approved', $mail->oldStatus);
        $this->assertSame('in_progress', $mail->newStatus);
        $this->assertStringContainsString('Estimated completion time', $mail->note);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'event_type' => 'booking_work_started',
            'delivery_status' => 'sent',
        ]);
    }

    #[Test]
    public function work_started_notification_contains_type_errors_and_records_the_failed_delivery(): void
    {
        $booking = Booking::factory()->create([
            'customer_email' => 'customer@example.test',
            'status' => 'in_progress',
            'estimated_completion_at' => now()->addDay(),
        ]);

        $mailer = \Mockery::mock(Mailer::class);
        $mailer->shouldReceive('to')
            ->once()
            ->with('customer@example.test')
            ->andReturnSelf();
        $mailer->shouldReceive('send')
            ->once()
            ->andThrow(new \TypeError('Simulated mailer type error.'));
        Mail::shouldReceive('mailer')
            ->once()
            ->andReturn($mailer);

        $result = $this->app->make(BookingNotificationService::class)->sendWorkStarted($booking);

        $this->assertSame('failed', $result['status']);
        $this->assertSame('Simulated mailer type error.', $result['error']);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'event_type' => 'booking_work_started',
            'delivery_status' => 'failed',
            'error_details' => 'Simulated mailer type error.',
        ]);
    }
}

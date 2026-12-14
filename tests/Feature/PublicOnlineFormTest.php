<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicOnlineFormTest extends TestCase
{
    use RefreshDatabase;

    protected function createVerifiedUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    #[Test]
    public function guest_cannot_open_or_submit_a_service_application(): void
    {
        $service = Service::factory()->create(['is_active' => true]);

        $this->get(route('services.apply', $service))
            ->assertRedirect(route('login'));

        $this->post(route('services.apply.store', $service), [
            'customer_name' => 'Guest Applicant',
            'whatsapp_number' => '0000000000',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function unverified_customer_cannot_open_or_submit_a_service_application(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->actingAs($user);
        $service = Service::factory()->create(['is_active' => true]);

        $this->get(route('services.apply', $service))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('warning');

        $this->post(route('services.apply.store', $service), [
            'customer_name' => 'Unverified Applicant',
            'whatsapp_number' => '0000000001',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function customer_can_submit_service_request(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => true]);

        $response = $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
            'customer_notes' => 'Test application notes',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
            'documents' => [
                UploadedFile::fake()->image('aadhaar.jpg')->size(100),
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking = Booking::first();
        $this->assertNotNull($booking);
        $this->assertEquals('John Doe', $booking->customer_name);
        $this->assertEquals('+91 92969 75194', $booking->whatsapp_number);
        $this->assertEquals($service->id, $booking->service_id);
        $this->assertEquals('pending', $booking->status);
        $this->assertEquals('pending_review', $booking->payment_status);
        $this->assertNotNull($booking->tracking_code);
        $this->assertNotNull($booking->receipt_number);
    }

    #[Test]
    public function customer_cannot_submit_service_request_without_name(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => true]);

        $response = $this->post('/services/'.$service->slug.'/apply', [
            'whatsapp_number' => '+91 92969 75194',
        ]);

        $response->assertSessionHasErrors('customer_name');
    }

    #[Test]
    public function customer_cannot_submit_service_request_without_phone(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => true]);

        $response = $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'John Doe',
        ]);

        $response->assertSessionHasErrors('whatsapp_number');
    }

    #[Test]
    public function inactive_service_cannot_be_booked(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => false]);

        $response = $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    #[Test]
    public function nonexistent_service_cannot_be_booked(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $response = $this->post('/services/nonexistent-service/apply', [
            'customer_name' => 'John Doe',
            'whatsapp_number' => '+91 92969 75194',
        ]);

        $response->assertNotFound();
    }

    #[Test]
    public function tracking_code_is_unique(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create(['is_active' => true]);

        $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'User One',
            'whatsapp_number' => '+91 92969 75194',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
        ])->assertRedirect();

        $this->post('/services/'.$service->slug.'/apply', [
            'customer_name' => 'User Two',
            'whatsapp_number' => '+91 92969 75195',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '11:00',
        ])->assertRedirect();

        $trackingCodes = Booking::pluck('tracking_code');
        $this->assertCount(2, $trackingCodes);
        $this->assertCount(2, $trackingCodes->unique());
    }

    #[Test]
    public function legacy_generic_online_form_does_not_create_an_unverified_application(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $response = $this->post('/online-form', [
            'name' => 'Test User',
            'phone' => '+91 92969 75194',
            'form_name' => 'PAN Card Form',
            'details' => 'Need urgent PAN card',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:30',
            'document' => UploadedFile::fake()->image('id-proof.jpg'),
            'payment_ss' => UploadedFile::fake()->image('payment.jpg'),
        ]);

        $response->assertRedirect(route('services.catalog'));
        $response->assertSessionHas('warning');
        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function legacy_service_pages_do_not_show_generic_unreviewed_submission_forms(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $this->get('/pancard')
            ->assertRedirect(route('services.catalog'))
            ->assertSessionHas('warning');
        $this->assertDatabaseCount('bookings', 0);
    }

    #[Test]
    public function manual_quote_request_is_tracked_without_filing_an_application_or_setting_a_price(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);

        $service = Service::factory()->create([
            'name' => 'Custom Digital Paperwork Tasks',
            'slug' => 'custom-digital-paperwork-tasks',
            'request_mode' => 'manual_quote',
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
        ]);

        $this->get(route('services.custom-task'))->assertOk();

        $this->post(route('services.custom-task.store'), [
            'name' => 'Test Applicant',
            'phone' => '+91 90000 00000',
            'task_description' => 'Please review this document formatting task.',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
        ])->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertSame($service->id, $booking->service_id);
        $this->assertNull($booking->total_amount);
        $this->assertDatabaseCount('bookings', 1);
    }
}

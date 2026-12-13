<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomTaskTest extends TestCase
{
    use RefreshDatabase;

    protected function createVerifiedUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    protected function createPublishedManualQuoteService(): Service
    {
        return Service::factory()->create([
            'slug' => 'custom-digital-paperwork-tasks',
            'request_mode' => 'manual_quote',
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
            'price' => 0,
        ]);
    }

    #[Test]
    public function customer_can_submit_custom_task_for_an_operator_quote(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);
        $this->createPublishedManualQuoteService();

        $response = $this->post('/custom-task', [
            'name' => 'Jane Doe',
            'phone' => '+91 92969 75194',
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
        $this->assertEquals('Jane Doe', $booking->customer_name);
        $this->assertEquals('Please format my resume document', $booking->customer_notes);
        $this->assertNotNull($booking->tracking_code);
        $this->assertNull($booking->total_amount);
    }

    #[Test]
    public function custom_task_requires_name(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);
        $this->createPublishedManualQuoteService();

        $response = $this->post('/custom-task', [
            'phone' => '+91 92969 75194',
        ]);

        $response->assertSessionHasErrors('name');
    }

    #[Test]
    public function custom_task_requires_phone(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);
        $this->createPublishedManualQuoteService();

        $response = $this->post('/custom-task', [
            'name' => 'Jane Doe',
        ]);

        $response->assertSessionHasErrors('phone');
    }

    #[Test]
    public function custom_task_can_be_requested_without_an_optional_document(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);
        $this->createPublishedManualQuoteService();

        $response = $this->post('/custom-task', [
            'name' => 'Jane Doe',
            'phone' => '+91 92969 75194',
            'task_description' => 'Test task',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
        ]);

        $response->assertRedirect();
        $booking = Booking::first();
        $this->assertNotNull($booking);
        $this->assertDatabaseCount('booking_documents', 0);
    }

    #[Test]
    public function custom_task_requires_task_description(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);
        $this->createPublishedManualQuoteService();

        $response = $this->post('/custom-task', [
            'name' => 'Jane Doe',
            'phone' => '+91 92969 75194',
            'documents' => [
                UploadedFile::fake()->image('doc.jpg')->size(100),
            ],
        ]);

        $response->assertSessionHasErrors('task_description');
    }

    #[Test]
    public function custom_task_redirects_to_tracking_page(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);
        $this->createPublishedManualQuoteService();

        $response = $this->post('/custom-task', [
            'name' => 'Jane Doe',
            'phone' => '+91 92969 75194',
            'task_description' => 'Test task',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
            'documents' => [
                UploadedFile::fake()->image('doc.jpg')->size(100),
            ],
        ]);

        $booking = Booking::first();
        $response->assertRedirect('/track?code='.$booking->tracking_code);
    }

    #[Test]
    public function authenticated_user_can_submit_custom_task(): void
    {
        $user = $this->createVerifiedUser();
        $this->actingAs($user);
        $this->createPublishedManualQuoteService();

        $response = $this->post('/custom-task', [
            'name' => 'Jane Doe',
            'phone' => '+91 92969 75194',
            'task_description' => 'Custom task',
            'booking_date' => now()->addDays(7)->format('Y-m-d'),
            'booking_time' => '10:00',
            'documents' => [
                UploadedFile::fake()->image('doc.jpg')->size(100),
            ],
        ]);

        $response->assertRedirect();
        $booking = Booking::first();
        $this->assertEquals($user->id, $booking->user_id);
    }
}

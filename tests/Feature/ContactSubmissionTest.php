<?php

namespace Tests\Feature;

use App\Models\ContactSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContactSubmissionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_can_submit_contact_form(): void
    {
        Mail::fake();

        $response = $this->post('/contact', [
            'name' => 'John Doe',
            'mobile' => '9876543210',
            'email' => 'john@example.com',
            'topic' => 'competitive_exam',
            'message' => 'I need help with my SSC application.',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('contact_submissions', [
            'name' => 'John Doe',
            'mobile' => '9876543210',
            'email' => 'john@example.com',
            'topic' => 'competitive_exam',
            'status' => 'new',
        ]);
    }

    #[Test]
    public function contact_form_validates_required_fields(): void
    {
        $response = $this->post('/contact', []);

        $response->assertSessionHasErrors([
            'name',
            'mobile',
            'email',
            'topic',
            'message',
        ]);
    }

    #[Test]
    public function contact_form_rejects_invalid_email(): void
    {
        $response = $this->post('/contact', [
            'name' => 'John Doe',
            'mobile' => '9876543210',
            'email' => 'invalid-email',
            'topic' => 'competitive_exam',
            'message' => 'Test message',
        ]);

        $response->assertSessionHasErrors('email');
    }

    #[Test]
    public function contact_form_rejects_invalid_mobile(): void
    {
        $response = $this->post('/contact', [
            'name' => 'John Doe',
            'mobile' => str_repeat('1', 21), // 21 chars, exceeds max:20
            'email' => 'john@example.com',
            'topic' => 'competitive_exam',
            'message' => 'Test message',
        ]);

        $response->assertSessionHasErrors('mobile');
    }

    #[Test]
    public function contact_submission_is_stored_in_database(): void
    {
        $this->post('/contact', [
            'name' => 'Test User',
            'mobile' => '9876543212',
            'email' => 'test@example.com',
            'topic' => 'scholarship',
            'message' => 'Scholarship inquiry',
        ]);

        $submission = ContactSubmission::first();

        $this->assertNotNull($submission);
        $this->assertSame('Test User', $submission->name);
        $this->assertSame('9876543212', $submission->mobile);
        $this->assertSame('test@example.com', $submission->email);
        $this->assertSame('scholarship', $submission->topic);
        $this->assertSame('new', $submission->status);
    }
}

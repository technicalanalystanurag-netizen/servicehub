<?php

namespace Tests\Feature;

use App\Mail\BookingCompletedMail;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The admin workspace completion path must leave the same evidence trail as
 * the admin processing completion path: a status history row, an audit entry,
 * a customer notification and an encrypted receipt document.
 */
class AdminWorkspaceCompletionParityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function operator(): Operator
    {
        return Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function completing_from_the_workspace_records_status_history_and_audit_evidence(): void
    {
        $admin = $this->admin();
        $booking = Booking::factory()->create([
            'status' => 'completion_review',
            'payment_status' => 'paid',
            'customer_email' => null,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.requests.complete', $booking))
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertNotNull($booking->completed_at);

        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'completion_review',
            'to_status' => 'completed',
            'actor_type' => 'admin',
            'actor_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'booking.completed',
            'booking_id' => $booking->id,
        ]);
    }

    #[Test]
    public function completing_from_the_workspace_notifies_the_customer(): void
    {
        Mail::fake();

        $admin = $this->admin();
        $booking = Booking::factory()->create([
            'status' => 'completion_review',
            'payment_status' => 'paid',
            'customer_email' => 'customer@example.com',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.requests.complete', $booking))
            ->assertSessionHas('success');

        Mail::assertSent(BookingCompletedMail::class, 1);
    }

    #[Test]
    public function completing_from_the_workspace_ensures_an_encrypted_receipt_document_exists(): void
    {
        Storage::fake('documents_encrypted');

        $admin = $this->admin();
        $booking = Booking::factory()->create([
            'status' => 'completion_review',
            'payment_status' => 'paid',
            'customer_email' => null,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.requests.complete', $booking))
            ->assertSessionHas('success');

        $document = BookingDocument::query()
            ->where('booking_id', $booking->id)
            ->where('document_type', 'receipt')
            ->latest('id')
            ->first();

        $this->assertNotNull($document, 'Completing a booking must ensure a receipt document exists.');
        $this->assertTrue(
            app(DocumentService::class)->isEncryptedAtRest($document->file_path),
            'The stored receipt must be encrypted at rest.'
        );
    }

    #[Test]
    public function completing_from_the_workspace_archives_the_operator_assignment(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();
        $booking = Booking::factory()->create([
            'status' => 'completion_review',
            'payment_status' => 'paid',
            'customer_email' => null,
        ]);

        $assignment = OperatorBooking::create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'in_progress',
            'accepted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.requests.complete', $booking))
            ->assertSessionHas('success');

        $this->assertSame('completed', $assignment->fresh()->status);
    }
}

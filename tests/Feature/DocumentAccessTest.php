<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\DocumentReplacement;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function booking_document_download_url_is_signed_and_usable_by_the_booking_owner(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $document = $this->createBookingDocument($booking, 'photo', 'identity.enc');

        $url = $document->url();

        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);

        $this->actingAs($owner)
            ->get($url)
            ->assertOk();
    }

    #[Test]
    public function booking_document_stream_url_is_signed_and_usable_by_the_booking_owner(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $document = $this->createBookingDocument($booking, 'photo', 'identity.enc');

        $url = $document->streamUrl();

        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);

        $this->actingAs($owner)
            ->get($url)
            ->assertOk();
    }

    #[Test]
    public function approved_replacement_stream_url_is_signed_but_not_usable_by_a_guest(): void
    {
        Storage::fake('documents_encrypted');

        $booking = Booking::factory()->create();
        $original = $this->createBookingDocument($booking, 'photo', 'original.enc');
        $replacement = $this->createReplacement($booking, $original, 'replacement.enc', 'approved');

        $url = $replacement->stream_url;

        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);

        // A tracking code is routinely shared over chat apps and appears in
        // browser history and proxy logs, so it must never authorise a guest
        // to read an identity document.
        $this->get($url)->assertForbidden();
    }

    #[Test]
    public function approved_replacement_stream_url_is_usable_by_the_booking_owner(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $original = $this->createBookingDocument($booking, 'photo', 'original.enc');
        $replacement = $this->createReplacement($booking, $original, 'replacement.enc', 'approved');

        $this->actingAs($owner)
            ->get($replacement->stream_url)
            ->assertOk();
    }

    #[Test]
    public function signed_link_cannot_expose_an_unregistered_file_in_an_owned_booking_path(): void
    {
        Storage::fake('documents_encrypted');

        $booking = Booking::factory()->create();
        $unregisteredPath = "{$booking->id}/photo/unregistered.enc";
        Storage::disk('documents_encrypted')->put($unregisteredPath, Crypt::encryptString('secret'));

        $url = URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes(15),
            ['encrypted_path' => $unregisteredPath]
        );

        $this->get($url)->assertForbidden();
    }

    #[Test]
    public function signed_document_link_remains_isolated_between_customers(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $document = $this->createBookingDocument($booking, 'photo', 'identity.enc');

        $url = URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes(15),
            ['encrypted_path' => $document->file_path]
        );

        $this->actingAs($otherCustomer)
            ->get($url)
            ->assertForbidden();
    }

    #[Test]
    public function signed_url_api_returns_a_url_for_a_registered_owned_document(): void
    {
        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $document = $this->createBookingDocument($booking, 'photo', 'identity.enc');

        $response = $this->actingAs($owner)->postJson('/documents/signed-url', [
            'encrypted_path' => $document->file_path,
            'action' => 'download',
            'ttl_minutes' => 10,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('action', 'download')
            ->assertJsonStructure(['signed_url', 'expires_at', 'action']);

        $this->assertStringContainsString('signature=', $response->json('signed_url'));
    }

    #[Test]
    public function signed_url_api_rejects_an_unregistered_path_owned_by_the_caller(): void
    {
        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->postJson('/documents/signed-url', [
                'encrypted_path' => "{$booking->id}/photo/unregistered.enc",
            ])
            ->assertForbidden();
    }

    #[Test]
    public function customer_can_stage_a_replacement_for_their_own_booking(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $original = $this->createBookingDocument($booking, 'photo', 'original.enc');

        $this->actingAs($owner)
            ->post("/bookings/{$booking->id}/documents/replacements", [
                'original_document_id' => $original->id,
                'replacement_file' => UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf'),
                'citizen_notes' => 'The scan is unreadable.',
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('document_replacements', [
            'booking_id' => $booking->id,
            'original_document_id' => $original->id,
            'submitted_by_user_id' => $owner->id,
            'status' => 'staged',
        ]);
    }

    #[Test]
    public function customer_cannot_stage_a_replacement_for_another_customers_booking(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $original = $this->createBookingDocument($booking, 'photo', 'original.enc');

        $this->actingAs($otherCustomer)
            ->post("/bookings/{$booking->id}/documents/replacements", [
                'original_document_id' => $original->id,
                'replacement_file' => UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf'),
                'citizen_notes' => 'The scan is unreadable.',
            ], ['Accept' => 'application/json'])
            ->assertForbidden();

        $this->assertDatabaseCount('document_replacements', 0);
    }

    #[Test]
    public function customer_cannot_list_replacements_for_another_customers_booking(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $original = $this->createBookingDocument($booking, 'photo', 'original.enc');
        $this->createReplacement($booking, $original, 'replacement.enc', 'staged');

        $this->actingAs($otherCustomer)
            ->getJson("/bookings/{$booking->id}/documents/replacements")
            ->assertForbidden();
    }

    #[Test]
    public function customer_cannot_cancel_a_replacement_for_another_customers_booking(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $original = $this->createBookingDocument($booking, 'photo', 'original.enc');
        $replacement = $this->createReplacement($booking, $original, 'replacement.enc', 'staged');

        $this->actingAs($otherCustomer)
            ->deleteJson("/bookings/{$booking->id}/documents/replacements/{$replacement->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('document_replacements', [
            'id' => $replacement->id,
            'status' => 'staged',
        ]);
    }

    #[Test]
    public function ordinary_customer_cannot_generate_a_receipt_for_another_booking(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => User::factory()->create()->id,
            'status' => 'completed',
        ]);

        $this->actingAs($customer)
            ->postJson("/bookings/{$booking->id}/receipt/generate")
            ->assertForbidden();

        $this->assertDatabaseCount('booking_documents', 0);
    }

    #[Test]
    public function an_operator_with_a_live_assignment_can_stream_a_document(): void
    {
        Storage::fake('documents_encrypted');

        $operator = Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
        ]);

        $booking = Booking::factory()->create();
        $document = $this->createBookingDocument($booking, 'photo', 'identity.enc');

        $booking->operatorAssignments()->create([
            'operator_id' => $operator->id,
            'status' => 'in_progress',
        ]);

        $url = URL::temporarySignedRoute(
            'documents.stream',
            now()->addMinutes(15),
            ['encrypted_path' => $document->file_path]
        );

        $this->withSession(['operator_id' => $operator->id])
            ->get($url)
            ->assertOk();
    }

    #[Test]
    public function an_operator_whose_assignment_was_closed_cannot_stream_a_document(): void
    {
        Storage::fake('documents_encrypted');

        $operator = Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
        ]);

        $booking = Booking::factory()->create();
        $document = $this->createBookingDocument($booking, 'photo', 'identity.enc');

        // The booking was reassigned: this operator's assignment is closed.
        $booking->operatorAssignments()->create([
            'operator_id' => $operator->id,
            'status' => 'rejected',
        ]);

        $url = URL::temporarySignedRoute(
            'documents.stream',
            now()->addMinutes(15),
            ['encrypted_path' => $document->file_path]
        );

        $this->withSession(['operator_id' => $operator->id])
            ->get($url)
            ->assertForbidden();
    }

    #[Test]
    public function the_operator_replacement_queue_only_shows_bookings_the_operator_is_assigned_to(): void
    {
        Storage::fake('documents_encrypted');

        $assignedOperator = Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
        ]);
        $otherOperator = Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
        ]);

        $assignedBooking = Booking::factory()->create([
            'customer_name' => 'Assigned Customer',
            'tracking_code' => 'TDP-ASSIGNED-0001',
        ]);
        $assignedBooking->operatorAssignments()->create([
            'operator_id' => $assignedOperator->id,
            'status' => 'accepted',
        ]);
        $original = $this->createBookingDocument($assignedBooking, 'photo', 'assigned.enc');
        $this->createReplacement($assignedBooking, $original, 'assigned-replacement.enc', 'staged');

        $foreignBooking = Booking::factory()->create([
            'customer_name' => 'Foreign Customer',
            'tracking_code' => 'TDP-FOREIGN-0001',
        ]);
        $foreignOriginal = $this->createBookingDocument($foreignBooking, 'photo', 'foreign.enc');
        $this->createReplacement($foreignBooking, $foreignOriginal, 'foreign-replacement.enc', 'staged');

        $response = $this->withSession(['operator_id' => $assignedOperator->id])
            ->getJson('/operator/replacements')
            ->assertOk();

        $payload = $response->json('replacements');

        $this->assertCount(1, $payload);
        $this->assertSame('TDP-ASSIGNED-0001', $payload[0]['tracking_code']);
        $this->assertStringNotContainsString('TDP-FOREIGN-0001', $response->getContent());
        $this->assertStringNotContainsString('Foreign Customer', $response->getContent());
    }

    private function createBookingDocument(Booking $booking, string $type, string $filename): BookingDocument
    {
        $path = "{$booking->id}/{$type}/{$filename}";

        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('document-content'));

        return BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => $type,
            'document_label' => 'Identity Document',
            'file_path' => $path,
            'original_name' => $filename,
            'mime_type' => 'application/pdf',
            'file_size' => 16,
        ]);
    }

    private function createReplacement(
        Booking $booking,
        BookingDocument $original,
        string $filename,
        string $status
    ): DocumentReplacement {
        $path = "{$booking->id}/replacement/{$filename}";

        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('replacement-content'));

        return DocumentReplacement::create([
            'booking_id' => $booking->id,
            'original_document_id' => $original->id,
            'encrypted_path' => $path,
            'original_name' => $filename,
            'mime_type' => 'application/pdf',
            'file_size' => 19,
            'status' => $status,
            'citizen_notes' => 'Replacement requested.',
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DocumentPrivacyHardeningTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_stored_receipt_always_receives_a_signed_url(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);

        $path = "{$booking->id}/receipt/legacy-shape.pdf";
        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('%PDF-1.4 receipt'));

        $document = BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'receipt',
            'document_label' => 'Official Receipt',
            'file_path' => $path,
            'original_name' => 'receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 18,
        ]);

        $url = $document->url();

        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);
        $this->assertStringNotContainsString('/storage/', $url);
    }

    #[Test]
    public function a_receipt_stream_url_is_ttl_bound_and_signed(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);

        $path = "receipts/{$booking->id}/ttl-bound.pdf";
        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('%PDF-1.4 receipt'));

        $document = BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'receipt',
            'document_label' => 'Official Receipt',
            'file_path' => $path,
            'original_name' => 'receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 18,
        ]);

        $url = $document->streamUrl(5);

        parse_str(parse_url($url, PHP_URL_QUERY), $queryParams);

        $this->assertArrayHasKey('signature', $queryParams);
        $this->assertArrayHasKey('expires', $queryParams);
        $this->assertLessThanOrEqual(
            now()->addMinutes(5)->getTimestamp() + 1,
            (int) $queryParams['expires']
        );
    }

    #[Test]
    public function a_plaintext_file_that_is_not_a_stored_receipt_is_never_served(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);

        $path = "receipts/{$booking->id}/plaintext-not-a-receipt.pdf";
        $secret = 'PLAINTEXT-SECRET-MARKER';

        Storage::disk('documents_encrypted')->put($path, '%PDF-1.4 '.$secret);

        $document = BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'photo',
            'document_label' => 'Passport Size Photo',
            'file_path' => $path,
            'original_name' => 'plaintext.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 32,
        ]);

        $response = $this->actingAs($owner)->get($document->url());

        $response->assertStatus(500);
        $this->assertStringNotContainsString($secret, (string) $response->getContent());
    }

    #[Test]
    public function a_signed_url_for_an_unregistered_plaintext_receipt_path_is_rejected(): void
    {
        Storage::fake('documents_encrypted');

        $booking = Booking::factory()->create();
        $path = "receipts/{$booking->id}/orphan.pdf";

        Storage::disk('documents_encrypted')->put($path, '%PDF-1.4 orphan');

        $url = URL::temporarySignedRoute(
            'documents.stream',
            now()->addMinutes(15),
            ['encrypted_path' => $path]
        );

        $this->get($url)->assertForbidden();
    }
}

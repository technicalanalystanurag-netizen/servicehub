<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\User;
use App\Services\ReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DocumentRevocationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    #[Test]
    public function revoked_signed_url_is_rejected_on_download(): void
    {
        Storage::fake('documents_encrypted');

        $admin = $this->admin();
        $booking = Booking::factory()->create(['user_id' => $admin->id]);

        $document = BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'receipt',
            'document_label' => 'Test Receipt',
            'file_path' => '1/receipt/test.enc',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        Storage::disk('documents_encrypted')->put('1/receipt/test.enc', Crypt::encryptString('content'));

        $signedUrl = URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes(15),
            ['encrypted_path' => '1/receipt/test.enc']
        );

        // Parse signature from the signed URL
        parse_str(parse_url($signedUrl, PHP_URL_QUERY), $queryParams);
        $signature = $queryParams['signature'] ?? '';

        // Revoke the signature
        $this->actingAs($admin)
            ->postJson('/documents/revoke-url', [
                'encrypted_path' => '1/receipt/test.enc',
                'signature' => $signature,
                'expires' => $queryParams['expires'],
            ])
            ->assertStatus(200);

        // Download should now be rejected
        $response = $this->actingAs($admin)->get($signedUrl);
        $response->assertStatus(403);
    }

    #[Test]
    public function non_revoked_signed_url_still_works(): void
    {
        Storage::fake('documents_encrypted');

        $admin = $this->admin();
        $booking = Booking::factory()->create(['user_id' => $admin->id]);

        $document = BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'receipt',
            'document_label' => 'Test Receipt',
            'file_path' => '1/receipt/test2.enc',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        Storage::disk('documents_encrypted')->put('1/receipt/test2.enc', Crypt::encryptString('content'));

        $signedUrl = URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes(15),
            ['encrypted_path' => '1/receipt/test2.enc']
        );

        $response = $this->actingAs($admin)->get($signedUrl);
        $response->assertStatus(200);
    }

    #[Test]
    public function revoked_receipt_signed_url_stays_revoked(): void
    {
        Storage::fake('documents_encrypted');

        $admin = $this->admin();
        $booking = Booking::factory()->create([
            'user_id' => $admin->id,
            'status' => 'completed',
        ]);

        $document = app(ReceiptService::class)->generateAndStoreReceipt($booking);

        $this->assertNotNull($document);

        $signedUrl = $document->url();

        parse_str(parse_url($signedUrl, PHP_URL_QUERY), $queryParams);
        $signature = $queryParams['signature'] ?? '';

        $this->assertNotSame('', $signature);

        $this->actingAs($admin)
            ->postJson('/documents/revoke-url', [
                'encrypted_path' => $document->file_path,
                'signature' => $signature,
                'expires' => $queryParams['expires'],
            ])
            ->assertStatus(200);

        $this->actingAs($admin)->get($signedUrl)->assertStatus(403);
    }
}

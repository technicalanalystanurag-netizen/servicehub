<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Storage and signed-URL integrity for sensitive documents.
 *
 * A failed storage write must never be reported as a successful upload, a
 * download must never leave plaintext bytes in the shared temp directory, and
 * a signed-URL revocation must only accept a signature that genuinely belongs
 * to the document being revoked.
 */
class DocumentStorageIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * Replace the documents disk with a double whose write always fails.
     */
    private function failStorageWrites(): void
    {
        $realManager = Storage::getFacadeRoot();

        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->andReturn(false);

        Storage::shouldReceive('disk')->andReturnUsing(function (string $name) use ($realManager, $disk) {
            return $name === 'documents_encrypted' ? $disk : $realManager->disk($name);
        });
    }

    #[Test]
    public function storing_an_upload_fails_closed_when_the_storage_write_is_rejected(): void
    {
        $this->failStorageWrites();

        $this->expectException(RuntimeException::class);

        app(DocumentService::class)->storeEncrypted(
            UploadedFile::fake()->create('proof.pdf', 8),
            '1',
            'payment_proof'
        );
    }

    #[Test]
    public function storing_generated_content_fails_closed_when_the_storage_write_is_rejected(): void
    {
        $this->failStorageWrites();

        $this->expectException(RuntimeException::class);

        app(DocumentService::class)->storeEncryptedContent(
            '%PDF-1.4 receipt bytes',
            'receipts/1',
            'receipt.pdf'
        );
    }

    #[Test]
    public function downloading_a_document_never_leaves_plaintext_bytes_in_the_shared_temp_directory(): void
    {
        Storage::fake('documents_encrypted');

        $admin = $this->admin();
        $booking = Booking::factory()->create(['user_id' => $admin->id]);

        $plaintext = 'SENSITIVE-RECEIPT-BYTES';
        $path = '1/receipt/secret.enc';

        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString($plaintext));

        BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'receipt',
            'document_label' => 'Official Receipt',
            'file_path' => $path,
            'original_name' => 'receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($plaintext),
        ]);

        $signedUrl = URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes(15),
            ['encrypted_path' => $path]
        );

        $before = $this->tempDirectorySnapshot();

        $response = $this->actingAs($admin)->get($signedUrl);
        $response->assertOk();

        $this->assertSame($plaintext, $response->streamedContent());

        $after = $this->tempDirectorySnapshot();

        $this->assertSame(
            [],
            array_values(array_diff($after, $before)),
            'A plaintext document copy was left behind in the shared temp directory.'
        );
    }

    #[Test]
    public function revoking_a_signed_url_rejects_a_signature_that_belongs_to_another_document(): void
    {
        Storage::fake('documents_encrypted');

        $admin = $this->admin();
        $booking = Booking::factory()->create(['user_id' => $admin->id]);

        foreach (['1/receipt/one.enc', '1/receipt/two.enc'] as $path) {
            Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('bytes'));

            BookingDocument::create([
                'booking_id' => $booking->id,
                'document_type' => 'receipt',
                'document_label' => 'Receipt',
                'file_path' => $path,
                'original_name' => 'receipt.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 5,
            ]);
        }

        $otherUrl = URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes(15),
            ['encrypted_path' => '1/receipt/two.enc']
        );

        parse_str(parse_url($otherUrl, PHP_URL_QUERY), $query);

        $this->actingAs($admin)
            ->postJson('/documents/revoke-url', [
                'encrypted_path' => '1/receipt/one.enc',
                'signature' => $query['signature'],
                'expires' => $query['expires'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // The document that was not targeted is still downloadable.
        $this->actingAs($admin)->get($otherUrl)->assertOk();
    }

    #[Test]
    public function revoking_a_signed_url_rejects_an_arbitrary_signature(): void
    {
        Storage::fake('documents_encrypted');

        $admin = $this->admin();
        $booking = Booking::factory()->create(['user_id' => $admin->id]);

        $path = '1/receipt/one.enc';
        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('bytes'));

        BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'receipt',
            'document_label' => 'Receipt',
            'file_path' => $path,
            'original_name' => 'receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
        ]);

        $this->actingAs($admin)
            ->postJson('/documents/revoke-url', [
                'encrypted_path' => $path,
                'signature' => str_repeat('a', 64),
                'expires' => now()->addMinutes(15)->timestamp,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    #[Test]
    public function revoking_a_signed_url_requires_the_signature_expiry(): void
    {
        Storage::fake('documents_encrypted');

        $admin = $this->admin();
        $booking = Booking::factory()->create(['user_id' => $admin->id]);

        $path = '1/receipt/one.enc';
        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('bytes'));

        BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'receipt',
            'document_label' => 'Receipt',
            'file_path' => $path,
            'original_name' => 'receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
        ]);

        $signedUrl = URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes(15),
            ['encrypted_path' => $path]
        );

        parse_str(parse_url($signedUrl, PHP_URL_QUERY), $query);

        $this->actingAs($admin)
            ->postJson('/documents/revoke-url', [
                'encrypted_path' => $path,
                'signature' => $query['signature'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('expires');

        // The signed URL is untouched because the revocation never happened.
        $this->actingAs($admin)->get($signedUrl)->assertOk();
    }

    /**
     * @return array<int, string>
     */
    private function tempDirectorySnapshot(): array
    {
        $entries = @scandir(sys_get_temp_dir());

        if ($entries === false) {
            return [];
        }

        return array_values(array_filter(
            $entries,
            fn (string $entry) => $entry !== '.' && $entry !== '..'
        ));
    }
}

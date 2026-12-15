<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Historical receipt PDFs were written without encryption.
 *
 * The read path can only migrate a receipt that is bound to a stored
 * `booking_documents` row, so an orphaned plaintext file is never reached
 * and stays plaintext on disk forever. The sweep encrypts every plaintext
 * receipt under the receipts prefix, whether or not a row exists, and
 * records what it touched.
 */
class ReceiptSecurityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_sweep_encrypts_a_plaintext_receipt_that_has_no_database_binding(): void
    {
        Storage::fake('documents_encrypted');

        $path = 'receipts/1/receipt-EFA-LEGACY-0001.pdf';
        Storage::disk('documents_encrypted')->put($path, "%PDF-1.7\nlegacy receipt bytes");

        $this->artisan('documents:encrypt-legacy-receipts')->assertSuccessful();

        $stored = Storage::disk('documents_encrypted')->get($path);

        $this->assertFalse(str_starts_with($stored, '%PDF'));
        $this->assertSame(
            "%PDF-1.7\nlegacy receipt bytes",
            Crypt::decryptString($stored)
        );
    }

    #[Test]
    public function the_sweep_leaves_no_plaintext_receipt_behind(): void
    {
        Storage::fake('documents_encrypted');

        Storage::disk('documents_encrypted')->put('receipts/1/a.pdf', '%PDF-1.7 one');
        Storage::disk('documents_encrypted')->put('receipts/2/b.pdf', '%PDF-1.7 two');
        Storage::disk('documents_encrypted')->put('receipts/3/c.pdf', Crypt::encryptString('%PDF-1.7 three'));

        $this->artisan('documents:encrypt-legacy-receipts')->assertSuccessful();

        foreach (['receipts/1/a.pdf', 'receipts/2/b.pdf', 'receipts/3/c.pdf'] as $path) {
            $this->assertFalse(
                str_starts_with(Storage::disk('documents_encrypted')->get($path), '%PDF'),
                "{$path} must not remain plaintext."
            );
        }
    }

    #[Test]
    public function the_sweep_writes_an_audit_row_for_every_file_it_encrypts(): void
    {
        Storage::fake('documents_encrypted');

        $path = 'receipts/1/receipt-EFA-LEGACY-0002.pdf';
        Storage::disk('documents_encrypted')->put($path, '%PDF-1.7 legacy receipt bytes');

        $this->artisan('documents:encrypt-legacy-receipts')->assertSuccessful();

        $audit = AuditLog::query()->where('action', 'document.encrypted')->first();

        $this->assertNotNull($audit, 'The sweep must record what it encrypted.');
        $this->assertNotNull($audit->meta['path_hash'] ?? null);
        $this->assertStringNotContainsString($path, (string) json_encode($audit->meta));
    }

    #[Test]
    public function a_dry_run_reports_the_file_without_changing_it(): void
    {
        Storage::fake('documents_encrypted');

        $path = 'receipts/1/receipt-EFA-LEGACY-0003.pdf';
        Storage::disk('documents_encrypted')->put($path, '%PDF-1.7 legacy receipt bytes');

        $this->artisan('documents:encrypt-legacy-receipts --dry-run')->assertSuccessful();

        $this->assertStringStartsWith(
            '%PDF',
            Storage::disk('documents_encrypted')->get($path)
        );

        $this->assertDatabaseMissing('audit_logs', ['action' => 'document.encrypted']);
    }

    #[Test]
    public function the_sweep_never_touches_files_outside_the_receipts_prefix(): void
    {
        Storage::fake('documents_encrypted');

        $path = '1/photo/plaintext.pdf';
        Storage::disk('documents_encrypted')->put($path, '%PDF-1.7 not a receipt');

        $this->artisan('documents:encrypt-legacy-receipts')->assertSuccessful();

        $this->assertStringStartsWith(
            '%PDF',
            Storage::disk('documents_encrypted')->get($path)
        );
    }

    #[Test]
    public function the_receipt_download_route_issues_a_short_lived_signed_url(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $owner->id,
            'status' => 'completed',
        ]);

        $document = $this->createOfficialReceipt($booking);

        $response = $this->actingAs($owner)
            ->get(route('bookings.receipt.download', $booking));

        $response->assertRedirect();

        $target = $response->headers->get('Location');

        $this->assertNotNull($target);
        $this->assertStringContainsString('documents/download', $target);
        $this->assertStringContainsString('signature=', $target);
        $this->assertStringContainsString('expires=', $target);

        // The bytes are served by the signed document route, not by the
        // receipt route itself.
        $this->actingAs($owner)->get($target)->assertOk();
    }

    #[Test]
    public function a_revoked_receipt_signature_blocks_the_download(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $owner->id,
            'status' => 'completed',
        ]);

        $document = $this->createOfficialReceipt($booking);

        $response = $this->actingAs($owner)
            ->get(route('bookings.receipt.download', $booking));

        $target = $response->headers->get('Location');
        $this->assertNotNull($target);

        parse_str((string) parse_url($target, PHP_URL_QUERY), $query);

        $revocation = $this->actingAs($owner)->postJson('/documents/revoke-url', [
            'encrypted_path' => $document->file_path,
            'signature' => $query['signature'],
            'expires' => $query['expires'],
        ]);

        $revocation->assertOk()->assertJsonPath('success', true);

        $this->actingAs($owner)->get($target)->assertForbidden();
    }

    #[Test]
    public function a_customer_cannot_reach_another_customers_receipt(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $owner->id,
            'status' => 'completed',
        ]);

        $this->createOfficialReceipt($booking);

        $this->actingAs($other)
            ->get(route('bookings.receipt.download', $booking))
            ->assertForbidden();
    }

    private function createOfficialReceipt(Booking $booking): BookingDocument
    {
        $path = "receipts/{$booking->id}/official-receipt.enc";

        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('%PDF-1.7 receipt'));

        return BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'receipt',
            'document_label' => 'Official Receipt',
            'file_path' => $path,
            'original_name' => 'receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 18,
            'is_verified' => true,
        ]);
    }
}

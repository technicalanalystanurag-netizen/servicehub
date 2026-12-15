<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\DocumentReplacement;
use App\Models\User;
use App\Services\DocumentDeletionService;
use App\Services\DocumentReplacementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A deleted document must leave durable evidence behind.
 *
 * Unlinking the bytes and hard-deleting the row left no record of what was
 * deleted, when, by whom, or whether it ever existed. These regressions pin
 * the tombstone and the audit evidence.
 */
class DocumentDeletionAuditTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function cancelling_a_staged_replacement_keeps_a_tombstone_and_writes_an_audit_row(): void
    {
        Storage::fake('documents_encrypted');

        $booking = Booking::factory()->create();
        $original = $this->createBookingDocument($booking, 'photo', 'original.enc');
        $replacement = $this->createReplacement($booking, $original, 'replacement.enc');

        app(DocumentReplacementService::class)->cancelReplacement($replacement);

        // The bytes are gone.
        Storage::disk('documents_encrypted')->assertMissing($replacement->encrypted_path);

        // The row survives as a tombstone.
        $this->assertSoftDeleted('document_replacements', [
            'id' => $replacement->id,
        ]);

        $tombstone = DocumentReplacement::withTrashed()->findOrFail($replacement->id);
        $this->assertNotNull($tombstone->deleted_at);
        $this->assertSame('customer_erasure', $tombstone->deletion_reason);

        // The audit evidence exists and never leaks the raw storage path.
        $audit = AuditLog::query()
            ->where('action', 'document.deleted')
            ->where('subject_id', $replacement->id)
            ->first();

        $this->assertNotNull($audit, 'A document.deleted audit row is required.');
        $this->assertNotNull($audit->meta['path_hash'] ?? null);
        $this->assertStringNotContainsString($replacement->encrypted_path, (string) json_encode($audit->meta));
    }

    #[Test]
    public function committing_an_approved_replacement_records_the_superseded_file(): void
    {
        Storage::fake('documents_encrypted');

        $booking = Booking::factory()->create();
        $original = $this->createBookingDocument($booking, 'photo', 'original.enc');
        $replacement = $this->createReplacement($booking, $original, 'replacement.enc', 'approved');

        $document = app(DocumentReplacementService::class)->commitReplacement($replacement);

        Storage::disk('documents_encrypted')->assertMissing($original->file_path);
        $this->assertSame($replacement->encrypted_path, $document->file_path);

        $audit = AuditLog::query()
            ->where('action', 'document.replaced')
            ->where('subject_id', $original->id)
            ->first();

        $this->assertNotNull($audit, 'A document.replaced audit row is required.');
        $this->assertStringNotContainsString($original->file_path, (string) json_encode($audit->meta));
    }

    #[Test]
    public function a_citizen_erasure_request_tombstones_the_documents_and_records_the_deletion(): void
    {
        Storage::fake('documents_encrypted');

        $booking = Booking::factory()->create([
            'tracking_code' => 'TDP-DEL1-0001',
            'whatsapp_number' => '9998887776',
        ]);
        $document = $this->createBookingDocument($booking, 'photo', 'identity.enc');

        $this->post(route('data.deletion.submit'), [
            'tracking_code' => 'TDP-DEL1-0001',
            'mobile_number' => '9998887776',
        ])->assertRedirect();

        Storage::disk('documents_encrypted')->assertMissing($document->file_path);

        $this->assertSoftDeleted('booking_documents', ['id' => $document->id]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'document.deleted',
            'subject_id' => $document->id,
        ]);
    }

    #[Test]
    public function a_deleted_document_is_no_longer_served_over_a_signed_url(): void
    {
        Storage::fake('documents_encrypted');

        $owner = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $document = $this->createBookingDocument($booking, 'photo', 'identity.enc');

        $url = $document->url();

        app(DocumentDeletionService::class)->deleteBookingDocument(
            $document,
            $owner,
            'customer_erasure'
        );

        // The tombstone removes the row from the authorization lookup, so a
        // previously issued signed link no longer opens the document.
        $this->actingAs($owner)->get($url)->assertForbidden();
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
        string $status = 'staged'
    ): DocumentReplacement {
        $path = "{$booking->id}/replacement/{$filename}";

        Storage::disk('documents_encrypted')->put($path, Crypt::encryptString('replacement-content'));

        return DocumentReplacement::create([
            'booking_id' => $booking->id,
            'original_document_id' => $original->id,
            'encrypted_path' => $path,
            'original_name' => $filename,
            'mime_type' => 'application/pdf',
            'file_size' => 16,
            'status' => $status,
            'citizen_notes' => 'Please review this replacement.',
        ]);
    }
}

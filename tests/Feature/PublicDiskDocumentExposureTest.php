<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Operator;
use App\Models\Service;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Customer receipts and proof-of-work images must never be written to the
 * web-served `public` disk.
 *
 * Everything under `storage/app/public` is reachable through the
 * `public/storage` symlink without a login, a signature, an expiry or a
 * revocation, so a customer payment receipt written there is a permanent
 * bearer URL.
 */
class PublicDiskDocumentExposureTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_booking_receipt_is_stored_encrypted_and_never_on_the_public_disk(): void
    {
        Storage::fake('public');
        Storage::fake('documents_encrypted');

        $customer = User::factory()->create(['role' => 'user']);
        $service = Service::factory()->create([
            'is_active' => true,
            'price' => 100,
            'cafe_service_charge' => 100,
            'cafe_charge_approved_at' => now(),
        ]);

        $this->actingAs($customer)->post('/bookings', [
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
        ])->assertRedirect('/bookings');

        $booking = Booking::where('user_id', $customer->id)->firstOrFail();

        $this->assertNotNull($booking->receipt_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $document = BookingDocument::query()
            ->where('booking_id', $booking->id)
            ->where('file_path', $booking->receipt_path)
            ->first();

        $this->assertNotNull($document, 'The receipt must be bound to a booking document.');
        $this->assertTrue(
            app(DocumentService::class)->isEncryptedAtRest($document->file_path),
            'The stored receipt must be encrypted at rest.'
        );
    }

    #[Test]
    public function the_booking_page_serves_the_receipt_through_a_signed_document_url(): void
    {
        Storage::fake('public');
        Storage::fake('documents_encrypted');

        $customer = User::factory()->create(['role' => 'user']);
        $service = Service::factory()->create([
            'is_active' => true,
            'price' => 100,
            'cafe_service_charge' => 100,
            'cafe_charge_approved_at' => now(),
        ]);

        $this->actingAs($customer)->post('/bookings', [
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
        ]);

        $booking = Booking::where('user_id', $customer->id)->firstOrFail();

        $response = $this->actingAs($customer)->get(route('bookings.show', $booking));
        $response->assertOk();

        $content = $response->getContent();

        $this->assertStringContainsString('documents/download', $content);
        $this->assertStringNotContainsString('/storage/'.$booking->receipt_path, $content);
        $this->assertStringNotContainsString('storage/receipts/', $content);
    }

    #[Test]
    public function a_re_uploaded_receipt_is_stored_encrypted_and_never_on_the_public_disk(): void
    {
        Storage::fake('public');
        Storage::fake('documents_encrypted');

        $customer = User::factory()->create(['role' => 'user']);
        $service = Service::factory()->create([
            'is_active' => true,
            'price' => 100,
            'cafe_service_charge' => 100,
            'cafe_charge_approved_at' => now(),
        ]);

        $this->actingAs($customer)->post('/bookings', [
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
        ]);

        $booking = Booking::where('user_id', $customer->id)->firstOrFail();
        $booking->update(['payment_status' => 'rejected']);

        $this->actingAs($customer)
            ->patch(route('bookings.receipt.update', $booking), [
                'receipt' => UploadedFile::fake()->create('receipt-2.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect();

        $booking->refresh();

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertTrue(
            app(DocumentService::class)->isEncryptedAtRest((string) $booking->receipt_path),
            'The re-uploaded receipt must be encrypted at rest.'
        );
    }

    #[Test]
    public function an_operator_proof_image_is_stored_encrypted_and_never_on_the_public_disk(): void
    {
        Storage::fake('public');
        Storage::fake('documents_encrypted');

        $operator = Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
        ]);

        $booking = Booking::factory()->create(['status' => 'in_progress']);
        $booking->operatorAssignments()->create([
            'operator_id' => $operator->id,
            'status' => 'in_progress',
        ]);

        $this->withSession([
            'operator_id' => $operator->id,
            'operator_name' => $operator->name,
        ])->patch(route('operator.tasks.proof', $booking), [
            'proof_image' => UploadedFile::fake()->create('proof.jpg', 10, 'image/jpeg'),
        ])->assertRedirect();

        $booking->refresh();

        $this->assertNotNull($booking->proof_image);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertTrue(
            app(DocumentService::class)->isEncryptedAtRest((string) $booking->proof_image),
            'The proof image must be encrypted at rest.'
        );
    }
}

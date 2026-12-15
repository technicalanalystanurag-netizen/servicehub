<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_can_track_order_by_code(): void
    {
        $booking = Booking::factory()->create([
            'tracking_code' => 'EFA-ABC123',
            'customer_name' => 'John Doe',
            'service_id' => Service::factory()->create()->id,
        ]);

        $response = $this->get('/track?code='.$booking->tracking_code);
        $response->assertOk();
        $response->assertSee($booking->tracking_code);
        $response->assertSee($booking->service->name);
    }

    #[Test]
    public function tracking_page_shows_not_found_for_invalid_code(): void
    {
        $response = $this->get('/track?code=NONEXISTENT');
        $response->assertOk();
        $response->assertSee('No application found');
    }

    #[Test]
    public function tracking_page_shows_empty_when_no_code_provided(): void
    {
        $response = $this->get('/track');
        $response->assertOk();
        $response->assertSee('Track Your Order');
    }

    #[Test]
    public function tracking_page_shows_service_details(): void
    {
        // The catalogue price is authoritative, so the fixture is pinned to a
        // verified ₹80.00 breakdown instead of the factory's random values.
        $service = Service::factory()->create([
            'name' => 'PAN Card Service',
            'price' => 80.00,
            'cafe_service_charge' => 80.00,
            'cafe_charge_approved_at' => now(),
            'government_fee' => 0,
            'government_fee_source_url' => 'https://example.test/government-fee',
            'government_fee_verified_at' => now(),
            'tax_amount' => 0,
            'tax_source_url' => 'https://example.test/tax',
            'tax_verified_at' => now(),
            'tax_treatment_type' => 'not_applicable',
        ]);
        $booking = Booking::factory()->create([
            'tracking_code' => 'EFA-TEST123',
            'service_id' => $service->id,
            'total_amount' => 80.00,
        ]);

        $response = $this->get('/track?code='.$booking->tracking_code);
        $response->assertOk();
        $response->assertSee($service->name);
        $response->assertSee('₹80.00');
    }

    #[Test]
    public function tracking_shows_status_badge(): void
    {
        $booking = Booking::factory()->create([
            'tracking_code' => 'EFA-STATUS01',
            'status' => 'approved',
        ]);

        $response = $this->get('/track?code='.$booking->tracking_code);
        $response->assertOk();
        $response->assertSee('Approved');
    }

    #[Test]
    public function tracking_shows_documents_uploaded(): void
    {
        $booking = Booking::factory()->create([
            'tracking_code' => 'EFA-DOCS01',
        ]);
        $booking->documents()->create([
            'document_type' => 'aadhaar',
            'document_label' => 'Aadhaar Card / ID Proof',
            'file_path' => 'booking_documents/test.jpg',
            'original_name' => 'aadhaar.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
        ]);

        $response = $this->get('/track?code='.$booking->tracking_code);
        $response->assertOk();
        $response->assertSee('Aadhaar Card / ID Proof');
    }
}

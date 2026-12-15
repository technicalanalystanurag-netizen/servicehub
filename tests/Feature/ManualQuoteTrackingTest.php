<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A manual-quote booking has no confirmed charge, so the tracking page must
 * not ask the customer to pay ₹0.00 or to upload payment evidence for an
 * amount that was never quoted.
 */
class ManualQuoteTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function manualQuoteBooking(): Booking
    {
        $category = ServiceCategory::factory()->create(['is_active' => true]);

        $service = Service::factory()->create([
            'category_id' => $category->id,
            'name' => 'Manual Quote Service',
            'pricing_type' => 'manual_quote',
            'request_mode' => 'manual_quote',
            'cafe_service_charge' => null,
            'cafe_charge_approved_at' => null,
        ]);

        return Booking::factory()->create([
            'user_id' => User::factory()->create(),
            'service_id' => $service->id,
            'status' => 'pending',
            'payment_status' => Booking::PAYMENT_STATUS_CREATED,
            'total_amount' => null,
            'tracking_code' => 'TDP-QUOTE-0001',
        ]);
    }

    #[Test]
    public function the_tracking_page_shows_a_quote_in_progress_block_instead_of_a_payment_block(): void
    {
        $booking = $this->manualQuoteBooking();

        $response = $this->get(route('orders.track', ['code' => $booking->tracking_code]));

        $response->assertOk();
        $response->assertSee('Quote in progress');
        $response->assertDontSee('Step 2: Payment');
        $response->assertDontSee('Demo payment QR');
        $response->assertDontSee('Upload payment screenshot', false);
    }

    #[Test]
    public function the_tracking_page_renders_no_payment_qr_or_screenshot_form_for_a_manual_quote(): void
    {
        $booking = $this->manualQuoteBooking();

        $content = (string) $this->get(route('orders.track', ['code' => $booking->tracking_code]))->getContent();

        $this->assertStringNotContainsString('data:image/svg+xml;base64', $content);
        $this->assertStringNotContainsString('name="payment_screenshot"', $content);
        $this->assertStringNotContainsString('Amount: Rs 0.00', $content);
    }

    #[Test]
    public function a_manual_quote_booking_rejects_payment_evidence_uploads(): void
    {
        Storage::fake('documents_encrypted');

        $booking = $this->manualQuoteBooking();

        // The owner is authorised for this booking, so the rejection has to
        // come from the "no confirmed charge" rule and not from authorisation.
        $response = $this->actingAs(User::findOrFail($booking->user_id))
            ->post(route('bookings.payment-screenshot', $booking), [
                'payment_screenshot' => File::image('payment.png')->size(10),
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertSame(0, BookingDocument::query()->count());
        $this->assertNull($booking->fresh()->payment_screenshot_path);
    }
}

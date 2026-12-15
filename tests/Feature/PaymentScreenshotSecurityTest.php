<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentScreenshotSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('documents_encrypted');
        Storage::fake('public');

        $this->owner = User::factory()->create();
        $this->booking = Booking::factory()->create([
            'user_id' => $this->owner->id,
            'customer_name' => 'Priya Sharma',
            'payment_status' => Booking::PAYMENT_STATUS_PENDING,
        ]);
    }

    #[Test]
    public function an_unauthenticated_unsigned_upload_is_rejected(): void
    {
        $response = $this->post(route('bookings.payment-screenshot', $this->booking->tracking_code), [
            'payment_screenshot' => File::fake()->image('payment.png'),
        ]);

        $response->assertForbidden();

        $booking = $this->booking->fresh();

        $this->assertNull($booking->payment_screenshot_path);
        $this->assertSame(Booking::PAYMENT_STATUS_PENDING, $booking->payment_status);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    #[Test]
    public function the_booking_owner_can_upload_an_encrypted_payment_screenshot(): void
    {
        $file = File::fake()->image('payment.png');
        $plaintext = file_get_contents($file->getRealPath());

        $response = $this->actingAs($this->owner)
            ->post(route('bookings.payment-screenshot', $this->booking->tracking_code), [
                'payment_screenshot' => $file,
            ]);

        $response->assertRedirect(route('orders.track', ['code' => $this->booking->tracking_code]));

        $booking = $this->booking->fresh();

        $this->assertNotNull($booking->payment_screenshot_path);
        $this->assertNotNull($booking->payment_screenshot_submitted_at);
        $this->assertSame(Booking::PAYMENT_STATUS_PENDING_REVIEW, $booking->payment_status);

        Storage::disk('documents_encrypted')->assertExists($booking->payment_screenshot_path);
        $this->assertSame(
            $plaintext,
            Crypt::decryptString(Storage::disk('documents_encrypted')->get($booking->payment_screenshot_path))
        );
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $booking->id,
            'document_type' => 'payment_screenshot',
            'file_path' => $booking->payment_screenshot_path,
            'is_verified' => false,
        ]);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    #[Test]
    public function an_existing_payment_screenshot_is_never_overwritten(): void
    {
        $this->actingAs($this->owner)
            ->post(route('bookings.payment-screenshot', $this->booking->tracking_code), [
                'payment_screenshot' => File::fake()->image('first-payment.png'),
            ])
            ->assertRedirect();

        $originalPath = $this->booking->fresh()->payment_screenshot_path;

        $filesBefore = Storage::disk('documents_encrypted')->allFiles();
        sort($filesBefore);

        $this->actingAs($this->owner)
            ->post(route('bookings.payment-screenshot', $this->booking->tracking_code), [
                'payment_screenshot' => File::fake()->image('replacement-payment.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $filesAfter = Storage::disk('documents_encrypted')->allFiles();
        sort($filesAfter);

        $this->assertSame($originalPath, $this->booking->fresh()->payment_screenshot_path);
        $this->assertSame(1, BookingDocument::query()
            ->where('booking_id', $this->booking->id)
            ->where('document_type', 'payment_screenshot')
            ->count());
        $this->assertSame($filesBefore, $filesAfter, 'The rejected upload left a file behind.');
    }

    #[Test]
    public function a_rejected_payment_can_submit_new_evidence_without_deleting_the_prior_evidence(): void
    {
        $this->actingAs($this->owner)
            ->post(route('bookings.payment-screenshot', $this->booking->tracking_code), [
                'payment_screenshot' => File::fake()->image('first-payment.png'),
            ])
            ->assertRedirect();

        $firstPath = $this->booking->fresh()->payment_screenshot_path;
        $this->booking->update(['payment_status' => 'rejected']);

        $this->actingAs($this->owner)
            ->post(route('bookings.payment-screenshot', $this->booking->tracking_code), [
                'payment_screenshot' => File::fake()->image('replacement-payment.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $secondPath = $this->booking->fresh()->payment_screenshot_path;

        $this->assertNotSame($firstPath, $secondPath);
        $this->assertSame(2, BookingDocument::query()
            ->where('booking_id', $this->booking->id)
            ->where('document_type', 'payment_screenshot')
            ->count());
        Storage::disk('documents_encrypted')->assertExists($firstPath);
        Storage::disk('documents_encrypted')->assertExists($secondPath);
    }

    #[Test]
    public function a_short_lived_signed_tracking_token_allows_the_upload(): void
    {
        $url = URL::temporarySignedRoute('bookings.payment-screenshot', now()->addMinutes(15), [
            'booking' => $this->booking->tracking_code,
        ]);

        $this->post($url, [
            'payment_screenshot' => File::fake()->image('payment.png'),
        ])->assertRedirect();

        $this->assertNotNull($this->booking->fresh()->payment_screenshot_path);
    }

    #[Test]
    public function an_expired_signed_tracking_token_is_rejected(): void
    {
        $url = URL::temporarySignedRoute('bookings.payment-screenshot', now()->subMinute(), [
            'booking' => $this->booking->tracking_code,
        ]);

        $this->post($url, [
            'payment_screenshot' => File::fake()->image('payment.png'),
        ])->assertForbidden();

        $this->assertNull($this->booking->fresh()->payment_screenshot_path);
    }

    #[Test]
    public function a_settled_payment_state_is_never_overwritten_by_an_upload(): void
    {
        foreach ([
            Booking::PAYMENT_STATUS_PAID,
            Booking::PAYMENT_STATUS_REFUNDED,
            Booking::PAYMENT_STATUS_PARTIALLY_REFUNDED,
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            Booking::PAYMENT_STATUS_CANCELLED,
        ] as $status) {
            $booking = Booking::factory()->create([
                'user_id' => $this->owner->id,
                'payment_status' => $status,
            ]);

            $response = $this->actingAs($this->owner)
                ->post(route('bookings.payment-screenshot', $booking->tracking_code), [
                    'payment_screenshot' => File::fake()->image('payment.png'),
                ]);

            $response->assertRedirect();
            $response->assertSessionHas('error');

            $fresh = $booking->fresh();

            $this->assertSame($status, $fresh->payment_status, "Payment status was overwritten for [{$status}].");
            $this->assertNull($fresh->payment_screenshot_path, "A screenshot was stored for [{$status}].");
        }
    }

    #[Test]
    public function the_track_page_only_offers_the_upload_form_to_the_booking_owner(): void
    {
        $this->get(route('orders.track', ['code' => $this->booking->tracking_code]))
            ->assertOk()
            ->assertDontSee('name="payment_screenshot"', false);

        $this->actingAs($this->owner)
            ->get(route('orders.track', ['code' => $this->booking->tracking_code]))
            ->assertOk()
            ->assertSee('name="payment_screenshot"', false);
    }

    #[Test]
    public function the_track_page_never_exposes_a_public_payment_screenshot_asset(): void
    {
        $this->actingAs($this->owner)
            ->post(route('bookings.payment-screenshot', $this->booking->tracking_code), [
                'payment_screenshot' => File::fake()->image('payment.png'),
            ])
            ->assertRedirect();

        $path = $this->booking->fresh()->payment_screenshot_path;

        $this->get(route('orders.track', ['code' => $this->booking->tracking_code]))
            ->assertOk()
            ->assertDontSee('storage/'.$path, false);

        $this->actingAs($this->owner)
            ->get(route('orders.track', ['code' => $this->booking->tracking_code]))
            ->assertOk()
            ->assertSee('documents/download', false)
            ->assertDontSee('storage/'.$path, false);
    }

    #[Test]
    public function the_track_page_does_not_expose_a_live_admin_whatsapp_in_qa(): void
    {
        config(['services.whatsapp.admin_number' => '+919999999999']);

        $this->app['env'] = 'qa';

        $this->get(route('orders.track', ['code' => $this->booking->tracking_code]))
            ->assertOk()
            ->assertDontSee('wa.me', false)
            ->assertDontSee('9999999999', false);
    }

    #[Test]
    public function the_whatsapp_share_link_uses_the_configured_admin_number_without_customer_pii(): void
    {
        config(['services.whatsapp.admin_number' => '+919876543210']);

        $this->get(route('orders.track', ['code' => $this->booking->tracking_code]))
            ->assertOk()
            ->assertSee('wa.me/919876543210', false)
            ->assertDontSee('917991682074', false)
            ->assertDontSee('Priya', false);
    }

    #[Test]
    public function the_whatsapp_share_link_is_omitted_when_no_admin_number_is_configured(): void
    {
        config(['services.whatsapp.admin_number' => null]);

        $this->get(route('orders.track', ['code' => $this->booking->tracking_code]))
            ->assertOk()
            ->assertDontSee('wa.me', false);
    }
}

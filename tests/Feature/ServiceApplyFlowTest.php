<?php

namespace Tests\Feature;

use App\Mail\BookingStatusUpdatedMail;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Covers the customer-facing "Apply Now" flow that mirrors the EasyFormApply
 * reference intake: service-specific document checklist, custom work
 * description, payment QR + screenshot, WhatsApp share, final submit to the
 * admin desk, and the admin "start work" notification.
 */
class ServiceApplyFlowTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'customer',
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function service(array $attributes = []): Service
    {
        return Service::factory()->create(array_merge([
            'is_active' => true,
            'name' => 'Caste Certificate Assistance',
            'document_checklist' => "1. Aadhaar Card\n2. Father's Caste Certificate\n3. Genealogy (Vanshavali)",
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function submitApplication(Service $service, array $overrides = [], ?User $applicant = null): Booking
    {
        $response = $this->actingAs($applicant ?? $this->customer())
            ->post(route('services.apply.store', $service), array_merge([
                'customer_name' => 'Ramesh Kumar',
                'whatsapp_number' => '+91 90000 11111',
                'customer_email' => 'ramesh@example.com',
                'booking_date' => now()->addDay()->toDateString(),
                'booking_time' => '10:30',
                'work_description' => 'Caste certificate needed for my father.',
                'other_work' => 'Please prepare two photocopies.',
                'notification_opt_in' => '1',
                'documents' => [
                    0 => UploadedFile::fake()->image('aadhaar.jpg')->size(100),
                ],
            ], $overrides));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        return Booking::latest('id')->firstOrFail();
    }

    #[Test]
    public function catalogue_card_offers_apply_now_for_a_bookable_service(): void
    {
        $service = $this->service(['name' => 'Apply Now Catalogue Service']);

        $response = $this->get('/services?q='.urlencode($service->name));

        $response->assertOk();
        $response->assertSee('Apply Now');
        $response->assertSee(route('services.apply', $service), false);
        $response->assertDontSee('Request Service');
    }

    #[Test]
    public function apply_page_lists_the_service_specific_document_checklist(): void
    {
        $service = $this->service();

        $response = $this->actingAs($this->customer())->get(route('services.apply', $service));

        $response->assertOk();
        $response->assertSee('Describe Specific Work');
        $response->assertSee('Other Work');
        $response->assertSee('Full Legal Name');
        $response->assertSee('Aadhaar Card');
        $response->assertSee("Father's Caste Certificate");
        $response->assertSee('Genealogy (Vanshavali)');
        $response->assertSee('Upload Photo/PDF');
        $response->assertSee('Click or Drag & Drop Documents Here', false);
        $response->assertSee('name="documents[0]"', false);
        $response->assertSee('name="documents[2]"', false);
    }

    #[Test]
    public function apply_page_falls_back_to_a_generic_checklist_when_the_service_has_none(): void
    {
        $service = $this->service(['document_checklist' => '']);

        $response = $this->actingAs($this->customer())->get(route('services.apply', $service));

        $response->assertOk();
        $response->assertSee('Upload Photo/PDF');
        $response->assertSee('name="documents[0]"', false);
    }

    #[Test]
    public function customer_submission_records_custom_work_and_checklist_documents(): void
    {
        $service = $this->service();

        $booking = $this->submitApplication($service);

        $this->assertSame('Caste certificate needed for my father.', $booking->work_description);
        $this->assertSame('Please prepare two photocopies.', $booking->other_work);
        $this->assertTrue((bool) $booking->notification_opt_in);

        $document = $booking->documents()->firstOrFail();
        $this->assertSame('Aadhaar Card', $document->document_label);
        $this->assertSame('checklist', $document->document_type);
    }

    #[Test]
    public function customer_submission_falls_back_to_the_signed_in_email(): void
    {
        $service = $this->service();
        $customer = $this->customer();

        // The work-started notification is sent to the booking's customer
        // email, so a request must never end up without one.
        $booking = $this->submitApplication($service, [
            'customer_email' => null,
        ], $customer);

        $this->assertSame($customer->email, $booking->customer_email);
    }

    #[Test]
    public function apply_page_prefills_the_signed_in_customer_email(): void
    {
        $service = $this->service();
        $customer = $this->customer();

        $response = $this->actingAs($customer)->get(route('services.apply', $service));

        $response->assertOk();
        $response->assertSee('value="'.$customer->email.'"', false);
    }

    #[Test]
    public function tracking_page_offers_demo_qr_payment_screenshot_and_whatsapp_share(): void
    {
        config(['services.whatsapp.admin_number' => '+919876543210']);

        $booking = $this->submitApplication($this->service());

        $response = $this->get(route('orders.track', ['code' => $booking->tracking_code]));

        $response->assertOk();
        $response->assertSee('Demo payment QR');
        $response->assertSee('Upload payment screenshot');
        $response->assertSee('Share Screenshot on WhatsApp');
        $response->assertSee('wa.me', false);
        $response->assertSee('Submit to Admin Desk');
    }

    #[Test]
    public function the_whatsapp_share_link_asks_for_the_payment_screenshot(): void
    {
        config(['services.whatsapp.admin_number' => '+919876543210']);

        $booking = $this->submitApplication($this->service());

        $response = $this->get(route('orders.track', ['code' => $booking->tracking_code]));

        $response->assertOk();

        // The deep link has to carry both the tracking details and the
        // instruction, because WhatsApp cannot attach an image on the
        // customer's behalf — the user has to add the screenshot themselves.
        // The message travels inside the query string, so it is URL encoded.
        $response->assertSee(rawurlencode('attach the payment screenshot'), false);
        $response->assertSee($booking->tracking_code, false);
    }

    #[Test]
    public function customer_can_attach_a_payment_screenshot_to_their_booking(): void
    {
        Storage::fake('documents_encrypted');

        $booking = $this->submitApplication($this->service());

        $response = $this->post(route('bookings.payment-screenshot', $booking), [
            'payment_screenshot' => UploadedFile::fake()->image('payment.png')->size(50),
        ]);

        $response->assertRedirect(route('orders.track', ['code' => $booking->tracking_code]));

        $booking->refresh();
        $this->assertNotNull($booking->payment_screenshot_path);
        $this->assertNotNull($booking->payment_screenshot_submitted_at);
        Storage::disk('documents_encrypted')->assertExists($booking->payment_screenshot_path);
    }

    #[Test]
    public function an_unsigned_guest_cannot_attach_a_payment_screenshot(): void
    {
        $booking = $this->submitApplication($this->service());

        $this->actingAsGuest()->post(route('bookings.payment-screenshot', $booking), [
            'payment_screenshot' => UploadedFile::fake()->image('payment.png')->size(50),
        ])->assertForbidden();

        $this->assertNull($booking->fresh()->payment_screenshot_path);
    }

    #[Test]
    public function a_signed_tracking_link_allows_the_guest_to_attach_a_payment_screenshot(): void
    {
        Storage::fake('documents_encrypted');

        $booking = $this->submitApplication($this->service());

        $signedUrl = URL::temporarySignedRoute(
            'bookings.payment-screenshot',
            now()->addMinutes(15),
            ['booking' => $booking->tracking_code]
        );

        $this->post($signedUrl, [
            'payment_screenshot' => UploadedFile::fake()->image('payment.png')->size(50),
        ])->assertRedirect();

        $this->assertNotNull($booking->fresh()->payment_screenshot_path);
    }

    #[Test]
    public function customer_can_finalise_the_request_for_the_admin_desk(): void
    {
        $booking = $this->submitApplication($this->service());

        $response = $this->post(route('orders.submit', $booking));

        $response->assertRedirect(route('orders.track', ['code' => $booking->tracking_code]));
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertNotNull($booking->customer_submitted_at);
    }

    #[Test]
    public function an_unsigned_guest_cannot_finalise_someone_elses_request(): void
    {
        $booking = $this->submitApplication($this->service());

        $this->actingAsGuest()->post(route('orders.submit', $booking))->assertForbidden();

        $this->assertNull($booking->fresh()->customer_submitted_at);
    }

    #[Test]
    public function admin_queue_shows_every_submitted_detail_before_work_starts(): void
    {
        $booking = $this->submitApplication($this->service());
        $booking->update(['payment_screenshot_path' => 'payment-screenshots/demo.png']);

        $response = $this->actingAs($this->admin())->get(route('admin.requests'));

        $response->assertOk();
        $response->assertSee('Describe Specific Work');
        $response->assertSee('Caste certificate needed for my father.');
        $response->assertSee('Aadhaar Card');
        $response->assertSee('Payment screenshot');
        $response->assertSee('Uploaded');
    }

    #[Test]
    public function admin_booking_detail_shows_the_uploaded_documents_and_custom_work(): void
    {
        $booking = $this->submitApplication($this->service());

        $response = $this->actingAs($this->admin())->get(route('admin.bookings.show', $booking));

        $response->assertOk();
        $response->assertSee('Customer Submission');
        $response->assertSee('Caste certificate needed for my father.');
        $response->assertSee('Please prepare two photocopies.');
        $response->assertSee('Aadhaar Card');
    }

    #[Test]
    public function admin_start_work_notifies_the_customer_with_an_estimated_completion_time(): void
    {
        Mail::fake();

        $service = $this->service();
        $booking = $this->submitApplication($service);
        $booking->update(['status' => 'approved']);

        $response = $this->actingAs($this->admin())->patch(route('admin.requests.progress', $booking), [
            'estimated_completion_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ]);

        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('in_progress', $booking->status);
        $this->assertNotNull($booking->work_started_at);
        $this->assertNotNull($booking->estimated_completion_at);

        Mail::assertSent(BookingStatusUpdatedMail::class, function (BookingStatusUpdatedMail $mail) use ($booking) {
            return $mail->hasTo($booking->customer_email)
                && str_contains($mail->note, 'work has started')
                && str_contains($mail->note, 'Estimated completion');
        });
    }
}

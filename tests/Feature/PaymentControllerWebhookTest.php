<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Services\CashfreeService;
use Cashfree\PGWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentControllerWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function makePayload(string $type, array $data): object
    {
        return (object) [
            'type' => $type,
            'object' => (object) $data,
        ];
    }

    private function mockWebhook(array $payload): void
    {
        // Ensure Cashfree.php is loaded (it defines both Cashfree and PGWebhookEvent).
        class_exists('Cashfree\Cashfree');

        // Deep-convert to stdClass so $eventData->data->order->order_id works.
        $object = json_decode(json_encode($payload));

        $webhookEvent = new PGWebhookEvent(
            $payload['type'],
            json_encode($payload),
            $object
        );

        $mock = Mockery::mock(CashfreeService::class);
        $mock->shouldReceive('verifyWebhookSignature')
            ->andReturn($webhookEvent);

        $this->app->instance(CashfreeService::class, $mock);
    }

    #[Test]
    public function webhook_payment_success_sets_booking_paid_once(): void
    {
        $booking = Booking::factory()->create([
            // Guest bookings skip auto-quotation, which would otherwise replace
            // the amount under test with the generated quotation total.
            'user_id' => null,
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'cashfree_order_id' => 'cf_order_123',
            'total_amount' => 100.00,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'cf_order_123',
                    'order_amount' => 100.00,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'cf_pay_999',
                    'payment_amount' => 100.00,
                    'payment_currency' => 'INR',
                ],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(200);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'paid',
            'payment_id' => 'cf_pay_999',
        ]);
        $this->assertNotNull($booking->fresh()->paid_at);
    }

    #[Test]
    public function webhook_payment_success_is_idempotent(): void
    {
        $booking = Booking::factory()->create([
            // Keep webhook tests independent of auto-generated quotations.
            'user_id' => null,
            'status' => 'pending',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'cashfree_order_id' => 'cf_order_idem',
            'total_amount' => 200.00,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_idem'],
                'payment' => ['cf_payment_id' => 'cf_pay_dup'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(200);

        $this->assertDatabaseMissing('bookings', [
            'id' => $booking->id,
            'payment_id' => 'cf_pay_dup',
        ]);
    }

    #[Test]
    public function webhook_payment_success_amount_mismatch_is_rejected(): void
    {
        $booking = Booking::factory()->create([
            // Keep webhook tests independent of auto-generated quotations.
            'user_id' => null,
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'cashfree_order_id' => 'cf_order_mismatch',
            'total_amount' => 100.00,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'cf_order_mismatch',
                    'order_amount' => 100.00,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'cf_pay_bad',
                    'payment_amount' => 9999.00,
                    'payment_currency' => 'INR',
                ],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(200);

        $this->assertDatabaseMissing('bookings', [
            'id' => $booking->id,
            'payment_status' => 'paid',
        ]);
    }

    #[Test]
    public function webhook_payment_failed_sets_failed_without_touching_status(): void
    {
        $booking = Booking::factory()->create([
            // Keep webhook tests independent of auto-generated quotations.
            'user_id' => null,
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'cashfree_order_id' => 'cf_order_fail',
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_fail'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(200);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'failed',
        ]);
        $this->assertDatabaseMissing('bookings', [
            'id' => $booking->id,
            'status' => 'payment_failed',
        ]);
    }

    #[Test]
    public function webhook_order_expired_sets_expired_without_touching_status(): void
    {
        $booking = Booking::factory()->create([
            // Keep webhook tests independent of auto-generated quotations.
            'user_id' => null,
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'cashfree_order_id' => 'cf_order_expire',
        ]);

        $this->mockWebhook([
            'type' => 'ORDER_EXPIRED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_expire'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(200);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'expired',
        ]);
        $this->assertDatabaseMissing('bookings', [
            'id' => $booking->id,
            'status' => 'payment_expired',
        ]);
    }
}

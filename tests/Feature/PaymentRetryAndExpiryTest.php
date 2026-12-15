<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\Quotation;
use App\Models\User;
use App\Services\CashfreeService;
use App\Services\PaymentTransitionService;
use Cashfree\PGWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A customer must never be stranded by a gateway event.
 *
 * Three related defects left a customer unable to pay or unable to have
 * their money accounted for:
 *
 *   - a failed payment left its transaction `pending`, so the retry guard
 *     rejected every later attempt with "A payment transaction already
 *     exists for this quotation";
 *   - a `PAYMENT_SUCCESS` for a gateway order that the booking no longer
 *     points at was dropped silently, leaving captured money with no
 *     internal record;
 *   - `expired` was written as a payment status that no state machine
 *     declared, so the booking could never be resolved again.
 */
class PaymentRetryAndExpiryTest extends TestCase
{
    use RefreshDatabase;

    private function mockWebhook(array $payload): void
    {
        class_exists('Cashfree\Cashfree');

        $object = json_decode(json_encode($payload));

        $webhookEvent = new PGWebhookEvent(
            $payload['type'],
            json_encode($payload),
            $object
        );

        $mock = Mockery::mock(CashfreeService::class);
        $mock->shouldReceive('verifyWebhookSignature')->andReturn($webhookEvent);

        $this->app->instance(CashfreeService::class, $mock);
    }

    /**
     * Mock the gateway so a retry attempt reaches the order creation step.
     */
    private function mockGateway(): void
    {
        $mock = Mockery::mock(CashfreeService::class);
        $mock->shouldReceive('createOrder')->andReturn([
            'cf_order_id' => 'cf_retry_order',
            'payment_session_id' => 'cf_retry_session',
        ]);
        $mock->shouldReceive('initiatePayment')->andReturn([
            'payment_link' => 'https://payments.example/cf_retry_session',
        ]);

        $this->app->instance(CashfreeService::class, $mock);
    }

    #[Test]
    public function a_failed_payment_marks_the_transaction_failed_so_the_customer_can_retry(): void
    {
        [$booking, $quotation] = $this->bookingWithAcceptedQuotation();

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'quotation_id' => $quotation->id,
            'customer_id' => $booking->user_id,
            'gateway_order_id' => 'cf_failed_order',
            'gateway_payment_id' => null,
            'amount' => 150.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $booking->update([
            'cashfree_order_id' => 'cf_failed_order',
            'payment_status' => PaymentTransitionService::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_failed_order'],
                'payment' => ['cf_payment_id' => 'cf_failed_payment'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $booking->refresh();

        $this->assertSame(PaymentTransitionService::STATUS_FAILED, $booking->payment_status);

        // The workflow status must not inherit gateway vocabulary.
        $this->assertSame('pending', $booking->status);

        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_failed_order',
            'status' => PaymentTransaction::STATUS_FAILED,
        ]);
    }

    #[Test]
    public function the_customer_can_start_a_new_payment_after_a_gateway_failure(): void
    {
        [$booking, $quotation] = $this->bookingWithAcceptedQuotation();

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'quotation_id' => $quotation->id,
            'customer_id' => $booking->user_id,
            'gateway_order_id' => 'cf_failed_order',
            'gateway_payment_id' => null,
            'amount' => 150.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $booking->update([
            'cashfree_order_id' => 'cf_failed_order',
            'payment_status' => PaymentTransitionService::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_failed_order'],
                'payment' => ['cf_payment_id' => 'cf_failed_payment'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $this->mockGateway();

        $response = $this->actingAs($booking->user)
            ->postJson(route('bookings.payment.initiate', $booking));

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('cf_order_id', 'cf_retry_order');

        // A fresh pending transaction now exists for the same quotation.
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'quotation_id' => $quotation->id,
            'gateway_order_id' => 'cf_retry_order',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);
    }

    #[Test]
    public function a_success_webhook_for_an_orphaned_gateway_order_requires_reconciliation(): void
    {
        [$booking] = $this->bookingWithAcceptedQuotation();

        // The booking points at a newer gateway order; the older one is only
        // reachable through the transaction table.
        $booking->update([
            'cashfree_order_id' => 'cf_new_order',
            'payment_status' => PaymentTransitionService::STATUS_PENDING,
        ]);

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'quotation_id' => $booking->quotation_id,
            'customer_id' => $booking->user_id,
            'gateway_order_id' => 'cf_old_order',
            'gateway_payment_id' => null,
            'amount' => 150.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'cf_old_order',
                    'order_amount' => 150.00,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'cf_late_payment',
                    'payment_amount' => 150.00,
                    'payment_currency' => 'INR',
                ],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $booking->refresh();

        $this->assertSame(
            PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
            $booking->payment_status,
            'Captured money on an orphaned gateway order must be flagged for reconciliation.'
        );

        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
        ]);

        // No money side effects may be applied for an unmatched order.
        $this->assertDatabaseMissing('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => 'customer_payment',
        ]);
    }

    #[Test]
    public function an_expired_order_uses_a_declared_payment_status(): void
    {
        [$booking] = $this->bookingWithAcceptedQuotation();

        $booking->update([
            'cashfree_order_id' => 'cf_expired_order',
            'payment_status' => PaymentTransitionService::STATUS_PENDING,
        ]);

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'quotation_id' => $booking->quotation_id,
            'customer_id' => $booking->user_id,
            'gateway_order_id' => 'cf_expired_order',
            'gateway_payment_id' => null,
            'amount' => 150.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'ORDER_EXPIRED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_expired_order'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $booking->refresh();

        $this->assertContains(
            $booking->payment_status,
            Booking::ALL_PAYMENT_STATUSES,
            'Every payment status written by the application must be part of the declared contract.'
        );

        $this->assertSame(Booking::PAYMENT_STATUS_EXPIRED, $booking->payment_status);
    }

    #[Test]
    public function a_later_failure_webhook_cannot_overwrite_an_expired_order(): void
    {
        [$booking] = $this->bookingWithAcceptedQuotation();

        $booking->update([
            'cashfree_order_id' => 'cf_expired_order',
            'payment_status' => PaymentTransitionService::STATUS_PENDING,
        ]);

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'quotation_id' => $booking->quotation_id,
            'customer_id' => $booking->user_id,
            'gateway_order_id' => 'cf_expired_order',
            'gateway_payment_id' => null,
            'amount' => 150.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'ORDER_EXPIRED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_expired_order'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_expired_order'],
                'payment' => ['cf_payment_id' => 'cf_late_failure'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $booking->refresh();

        $this->assertSame(
            Booking::PAYMENT_STATUS_EXPIRED,
            $booking->payment_status,
            'A late failure must not overwrite the original expiry cause.'
        );
    }

    /**
     * Create a paid-ready booking whose accepted quotation and frozen
     * snapshot agree, so the payment initiation guard is satisfied.
     *
     * @return array{0: Booking, 1: Quotation}
     */
    private function bookingWithAcceptedQuotation(): array
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => PaymentTransitionService::STATUS_PENDING,
            'total_amount' => 150.00,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_ACCEPTED,
            'government_fee' => 0.00,
            'cafe_service_charge' => 150.00,
            'additional_charges' => 0.00,
            'tax_amount' => 0.00,
            'discount_amount' => 0.00,
            'total_payable' => 150.00,
            'currency' => 'INR',
        ]);

        $booking->update([
            'quotation_id' => $quotation->id,
            'quotation_version' => $quotation->version,
            'total_amount' => 150.00,
            'quotation_snapshot' => json_encode([
                'reference_number' => $quotation->reference_number,
                'government_fee' => 0.00,
                'cafe_service_charge' => 150.00,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => 150.00,
                'currency' => 'INR',
            ]),
        ]);

        return [$booking->fresh(), $quotation->fresh()];
    }
}

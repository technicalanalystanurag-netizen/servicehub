<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\User;
use App\Services\CashfreeService;
use Cashfree\PGWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentSnapshotIntegrityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function fixed_price_booking_persists_the_accepted_pricing_snapshot_and_total(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $service = $this->fixedService();

        $booking = $service->bookings()->create([
            'user_id' => $customer->id,
            'customer_name' => 'Snapshot Customer',
            'whatsapp_number' => '9876543210',
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:30',
            'tracking_code' => 'TDP-SNAPSHOT-0001',
            'receipt_number' => 'RCP-SNAPSHOT-0001',
            'total_amount' => 100.00,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        $booking->refresh();
        $snapshot = json_decode((string) $booking->quotation_snapshot, true);

        $this->assertSame('618.00', $booking->total_amount);
        $this->assertIsArray($snapshot);
        $this->assertSame(500.00, (float) $snapshot['government_fee']);
        $this->assertSame(100.00, (float) $snapshot['cafe_service_charge']);
        $this->assertSame(18.00, (float) $snapshot['tax_amount']);
        $this->assertSame(618.00, (float) $snapshot['total_payable']);
        $this->assertSame('INR', $snapshot['currency']);
        $this->assertSame('percentage_of_cafe_charge', $snapshot['operator_earning_rule']);
        $this->assertSame(80.00, (float) $snapshot['operator_earning_value']);
        $this->assertSame(80.00, (float) $snapshot['operator_earning_amount']);
        $this->assertSame(20.00, (float) $snapshot['company_share']);
        $this->assertSame(
            Quotation::STATUS_ACCEPTED,
            $booking->quotation?->status
        );
        $this->assertSame('618.00', $booking->quotation?->total_payable);
    }

    /**
     * @return array<string, array{paymentAmount: float, paymentCurrency: string}>
     */
    public static function mismatchedGatewayPaymentData(): array
    {
        return [
            'amount' => ['paymentAmount' => 617.00, 'paymentCurrency' => 'INR'],
            'currency' => ['paymentAmount' => 618.00, 'paymentCurrency' => 'USD'],
        ];
    }

    #[Test]
    #[DataProvider('mismatchedGatewayPaymentData')]
    public function signed_payment_webhook_mismatch_requires_reconciliation(
        float $paymentAmount,
        string $paymentCurrency
    ): void {
        [$booking, $transaction] = $this->paidBookingWithPendingTransaction();

        $this->mockWebhook([
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'TDP-SNAPSHOT-0002',
                    'order_amount' => 618.00,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'pay_snapshot_mismatch',
                    'payment_amount' => $paymentAmount,
                    'payment_currency' => $paymentCurrency,
                ],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $booking->refresh();
        $transaction->refresh();

        $this->assertSame('reconciliation_required', $booking->payment_status);
        $this->assertNotSame('paid', $booking->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_PENDING, $transaction->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'reconciliation_required',
        ]);
    }

    #[Test]
    public function signed_payment_webhook_cannot_use_a_transaction_from_another_order(): void
    {
        [$booking, $matchingTransaction] = $this->paidBookingWithPendingTransaction();
        $matchingTransaction->delete();

        $otherBooking = Booking::withoutEvents(fn () => Booking::factory()->create([
            'user_id' => $booking->user_id,
            'service_id' => $booking->service_id,
            'status' => 'pending',
            'payment_status' => 'pending',
            'cashfree_order_id' => 'TDP-OTHER-0002',
            'total_amount' => 618.00,
        ]));

        PaymentTransaction::factory()->create([
            'booking_id' => $otherBooking->id,
            'gateway_order_id' => 'TDP-SNAPSHOT-0002',
            'gateway_payment_id' => null,
            'amount' => 618.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'TDP-SNAPSHOT-0002',
                    'order_amount' => 618.00,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'pay_snapshot_orphan',
                    'payment_amount' => 618.00,
                    'payment_currency' => 'INR',
                ],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $this->assertSame('reconciliation_required', $booking->refresh()->payment_status);
        $this->assertDatabaseMissing('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'paid',
        ]);
    }

    #[Test]
    public function booking_snapshot_divergence_requires_reconciliation_instead_of_silent_rejection(): void
    {
        [$booking, $transaction] = $this->paidBookingWithPendingTransaction();
        $booking->update(['total_amount' => 100.00]);

        $this->mockWebhook([
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'TDP-SNAPSHOT-0002',
                    'order_amount' => 618.00,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'pay_snapshot_divergent',
                    'payment_amount' => 618.00,
                    'payment_currency' => 'INR',
                ],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => (string) now()->timestamp,
        ])->assertOk();

        $this->assertSame('reconciliation_required', $booking->refresh()->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_PENDING, $transaction->refresh()->status);
    }

    #[Test]
    public function gateway_return_amount_mismatch_requires_reconciliation(): void
    {
        [$booking, $transaction] = $this->paidBookingWithPendingTransaction();

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('fetchPaymentStatus')
            ->once()
            ->with('TDP-SNAPSHOT-0002', 'pay_snapshot_return')
            ->andReturn([
                'payment_status' => 'SUCCESS',
                'payment_id' => 'pay_snapshot_return',
                'payment_amount' => 999.00,
                'payment_currency' => 'INR',
            ]);
        $this->app->instance(CashfreeService::class, $cashfree);

        $this->actingAs($booking->user)
            ->get(route('bookings.payment.return', [
                'booking' => $booking,
                'order_id' => 'TDP-SNAPSHOT-0002',
                'payment_id' => 'pay_snapshot_return',
            ]))->assertRedirect();

        $this->assertSame('reconciliation_required', $booking->refresh()->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_PENDING, $transaction->refresh()->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'reconciliation_required',
        ]);
    }

    private function fixedService(): Service
    {
        return Service::factory()->create([
            'pricing_type' => 'fixed',
            'request_mode' => 'standard',
            'cafe_service_charge' => 100.00,
            'government_fee' => 500.00,
            'tax_treatment_type' => 'exclusive',
            'tax_rate' => 3.00,
            'tax_jurisdiction' => 'IN',
            'discount_eligible' => false,
            'operator_earning_rule' => 'percentage_of_cafe_charge',
            'operator_earning_value' => 80.00,
        ]);
    }

    /**
     * @return array{0: Booking, 1: PaymentTransaction}
     */
    private function paidBookingWithPendingTransaction(): array
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $service = $this->fixedService();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'payment_status' => 'pending',
            'cashfree_order_id' => 'TDP-SNAPSHOT-0002',
            'total_amount' => 618.00,
            'quotation_snapshot' => json_encode([
                'reference_number' => 'Q-SNAPSHOT-0002',
                'government_fee' => 500.00,
                'cafe_service_charge' => 100.00,
                'additional_charges' => 0.00,
                'tax_amount' => 18.00,
                'discount_amount' => 0.00,
                'total_payable' => 618.00,
                'currency' => 'INR',
                'accepted_at' => now()->subMinute()->toIso8601String(),
            ]),
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'government_fee' => 500.00,
            'cafe_service_charge' => 100.00,
            'additional_charges' => 0.00,
            'tax_amount' => 18.00,
            'discount_amount' => 0.00,
            'total_payable' => 618.00,
            'currency' => 'INR',
            'status' => Quotation::STATUS_ACCEPTED,
        ]);
        $booking->update(['quotation_id' => $quotation->id, 'quotation_version' => 1]);

        $transaction = PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'quotation_id' => $quotation->id,
            'customer_id' => $customer->id,
            'gateway_order_id' => 'TDP-SNAPSHOT-0002',
            'gateway_payment_id' => null,
            'amount' => 618.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        return [$booking, $transaction];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function mockWebhook(array $payload): void
    {
        class_exists('Cashfree\Cashfree');

        $object = json_decode(json_encode($payload));
        $event = new PGWebhookEvent(
            $payload['type'],
            json_encode($payload),
            $object
        );

        $mock = Mockery::mock(CashfreeService::class);
        $mock->shouldReceive('verifyWebhookSignature')->andReturn($event);

        $this->app->instance(CashfreeService::class, $mock);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\BusinessLedgerEntry;
use App\Models\PaymentTransaction;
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

        $snapshot = json_decode((string) $booking->quotation_snapshot, true);
        $amount = (float) ($snapshot['total_payable'] ?? $booking->total_amount);

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_order_123',
            'gateway_payment_id' => null,
            'amount' => $amount,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'cf_order_123',
                    'order_amount' => $amount,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'cf_pay_999',
                    'payment_amount' => $amount,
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

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_order_mismatch',
            'gateway_payment_id' => null,
            'amount' => 100.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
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

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'reconciliation_required',
        ]);
        $this->assertDatabaseMissing('bookings', [
            'id' => $booking->id,
            'payment_status' => 'paid',
        ]);
    }

    #[Test]
    public function duplicate_success_webhook_does_not_clear_reconciliation_or_duplicate_ledger_entries(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'cashfree_order_id' => 'cf_order_replayed',
            'total_amount' => 100.00,
        ]);

        $snapshot = json_decode((string) $booking->quotation_snapshot, true);
        $amount = (float) ($snapshot['total_payable'] ?? $booking->total_amount);

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_order_replayed',
            'gateway_payment_id' => null,
            'amount' => $amount,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $payload = [
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'cf_order_replayed',
                    'order_amount' => $amount,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'cf_pay_replayed',
                    'payment_amount' => $amount,
                    'payment_currency' => 'INR',
                ],
            ],
        ];

        $this->mockWebhook($payload);
        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $ledgerCount = BusinessLedgerEntry::where('booking_id', $booking->id)->count();
        $this->assertGreaterThan(0, $ledgerCount);

        $booking->update(['payment_status' => Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED]);

        $this->mockWebhook($payload);
        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame(
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            $booking->fresh()->payment_status
        );
        $this->assertSame(
            $ledgerCount,
            BusinessLedgerEntry::where('booking_id', $booking->id)->count()
        );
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
    public function payment_failure_webhook_does_not_downgrade_reconciliation_required(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'payment_status' => Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            'cashfree_order_id' => 'cf_order_reconcile_failure',
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_reconcile_failure'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame(
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            $booking->fresh()->payment_status
        );
    }

    #[Test]
    public function order_expiry_webhook_does_not_downgrade_reconciliation_required(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'payment_status' => Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            'cashfree_order_id' => 'cf_order_reconcile_expiry',
        ]);

        $this->mockWebhook([
            'type' => 'ORDER_EXPIRED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_reconcile_expiry'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame(
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            $booking->fresh()->payment_status
        );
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

    #[Test]
    public function late_payment_failure_webhook_does_not_downgrade_a_refunded_booking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'paid',
            'payment_status' => Booking::PAYMENT_STATUS_REFUNDED,
            'cashfree_order_id' => 'cf_order_refunded_failure',
        ]);

        $transaction = PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_order_refunded_failure',
            'gateway_payment_id' => 'cf_pay_refunded',
            'amount' => 100.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_SUCCESS,
        ]);

        $historyCount = BookingStatusHistory::where('booking_id', $booking->id)->count();
        $auditCount = AuditLog::where('booking_id', $booking->id)->count();

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_refunded_failure'],
                'payment' => ['cf_payment_id' => 'cf_pay_refunded'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $booking->refresh();
        $transaction->refresh();

        $this->assertSame(Booking::PAYMENT_STATUS_REFUNDED, $booking->payment_status);
        $this->assertSame('paid', $booking->status);
        $this->assertSame(PaymentTransaction::STATUS_SUCCESS, $transaction->status);
        $this->assertSame(
            $historyCount,
            BookingStatusHistory::where('booking_id', $booking->id)->count(),
            'An ignored failure webhook must not write a payment history row.'
        );
        $this->assertSame(
            $auditCount,
            AuditLog::where('booking_id', $booking->id)->count(),
            'An ignored failure webhook must not write a payment audit row.'
        );
    }

    #[Test]
    public function late_payment_failure_webhook_does_not_downgrade_a_partially_refunded_booking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'paid',
            'payment_status' => Booking::PAYMENT_STATUS_PARTIALLY_REFUNDED,
            'cashfree_order_id' => 'cf_order_partial_failure',
        ]);

        $historyCount = BookingStatusHistory::where('booking_id', $booking->id)->count();
        $auditCount = AuditLog::where('booking_id', $booking->id)->count();

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_partial_failure'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $booking->refresh();

        $this->assertSame(Booking::PAYMENT_STATUS_PARTIALLY_REFUNDED, $booking->payment_status);
        $this->assertSame('paid', $booking->status);
        $this->assertSame(
            $historyCount,
            BookingStatusHistory::where('booking_id', $booking->id)->count()
        );
        $this->assertSame(
            $auditCount,
            AuditLog::where('booking_id', $booking->id)->count()
        );
    }

    #[Test]
    public function payment_failure_webhook_marks_the_matching_pending_transaction_failed(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'payment_status' => Booking::PAYMENT_STATUS_PENDING_REVIEW,
            'cashfree_order_id' => 'cf_order_txn_failed',
        ]);

        $transaction = PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_order_txn_failed',
            'gateway_payment_id' => null,
            'amount' => 100.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_txn_failed'],
                'payment' => ['cf_payment_id' => 'cf_pay_txn_failed'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame(
            Booking::PAYMENT_STATUS_FAILED,
            $booking->refresh()->payment_status
        );
        $this->assertSame(
            PaymentTransaction::STATUS_FAILED,
            $transaction->refresh()->status
        );
    }

    #[Test]
    public function payment_failure_webhook_never_marks_a_successful_transaction_failed(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'payment_status' => Booking::PAYMENT_STATUS_PENDING_REVIEW,
            'cashfree_order_id' => 'cf_order_txn_success',
        ]);

        $transaction = PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_order_txn_success',
            'gateway_payment_id' => 'cf_pay_txn_success',
            'amount' => 100.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_SUCCESS,
        ]);

        $this->mockWebhook([
            'type' => 'PAYMENT_FAILED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_txn_success'],
                'payment' => ['cf_payment_id' => 'cf_pay_txn_success'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame(
            Booking::PAYMENT_STATUS_FAILED,
            $booking->refresh()->payment_status
        );
        $this->assertSame(
            PaymentTransaction::STATUS_SUCCESS,
            $transaction->refresh()->status,
            'A settled transaction must never be rewritten as failed.'
        );
    }

    #[Test]
    public function late_order_expiry_webhook_does_not_downgrade_a_refunded_booking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'paid',
            'payment_status' => Booking::PAYMENT_STATUS_REFUNDED,
            'cashfree_order_id' => 'cf_order_refunded_expiry',
        ]);

        $historyCount = BookingStatusHistory::where('booking_id', $booking->id)->count();
        $auditCount = AuditLog::where('booking_id', $booking->id)->count();

        $this->mockWebhook([
            'type' => 'ORDER_EXPIRED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_refunded_expiry'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $booking->refresh();

        $this->assertSame(Booking::PAYMENT_STATUS_REFUNDED, $booking->payment_status);
        $this->assertSame('paid', $booking->status);
        $this->assertSame(
            $historyCount,
            BookingStatusHistory::where('booking_id', $booking->id)->count(),
            'An ignored expiry webhook must not write a payment history row.'
        );
        $this->assertSame(
            $auditCount,
            AuditLog::where('booking_id', $booking->id)->count(),
            'An ignored expiry webhook must not write a payment audit row.'
        );
    }

    #[Test]
    public function order_expiry_webhook_does_not_downgrade_an_already_failed_booking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'payment_status' => Booking::PAYMENT_STATUS_FAILED,
            'cashfree_order_id' => 'cf_order_failed_expiry',
        ]);

        $historyCount = BookingStatusHistory::where('booking_id', $booking->id)->count();
        $auditCount = AuditLog::where('booking_id', $booking->id)->count();

        $this->mockWebhook([
            'type' => 'ORDER_EXPIRED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_failed_expiry'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $booking->refresh();

        $this->assertSame(Booking::PAYMENT_STATUS_FAILED, $booking->payment_status);
        $this->assertSame(
            $historyCount,
            BookingStatusHistory::where('booking_id', $booking->id)->count()
        );
        $this->assertSame(
            $auditCount,
            AuditLog::where('booking_id', $booking->id)->count()
        );
    }

    #[Test]
    public function order_expiry_webhook_marks_the_matching_pending_transaction_expired(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'payment_status' => Booking::PAYMENT_STATUS_PENDING_REVIEW,
            'cashfree_order_id' => 'cf_order_txn_expired',
        ]);

        $transaction = PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_order_txn_expired',
            'gateway_payment_id' => null,
            'amount' => 100.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        $this->mockWebhook([
            'type' => 'ORDER_EXPIRED_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_txn_expired'],
            ],
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame('expired', $booking->refresh()->payment_status);
        $this->assertSame(
            PaymentTransaction::STATUS_EXPIRED,
            $transaction->refresh()->status
        );
    }
}

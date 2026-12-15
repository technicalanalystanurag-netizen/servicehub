<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BusinessLedgerEntry;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\PaymentTransaction;
use App\Models\Quotation;
use App\Models\Refund;
use App\Models\User;
use App\Services\CashfreeService;
use App\Services\PaymentTransitionService;
use App\Services\RefundService;
use App\Services\RefundTransitionService;
use Cashfree\Cashfree;
use Cashfree\Model\RefundEntity;
use Cashfree\PGWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;
use Tests\TestCase;

class CashfreeRefundLifecycleTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function cashfree_refund_creation_uses_a_stable_idempotency_key_and_normalizes_the_response(): void
    {
        config([
            'services.cashfree.client_id' => 'test-client-id',
            'services.cashfree.client_secret' => 'test-client-secret',
            'services.cashfree.environment' => 'sandbox',
        ]);

        $entity = new RefundEntity;
        $entity->setOrderId('TDP-TEST-0001');
        $entity->setRefundId('refund_42');
        $entity->setCfRefundId('99881');
        $entity->setCfPaymentId('pay_123');
        $entity->setRefundAmount(125.50);
        $entity->setRefundCurrency('INR');
        $entity->setRefundStatus('SUCCESS');
        $entity->setStatusDescription('Refund processed successfully');

        $client = Mockery::mock(Cashfree::class);
        $client->shouldReceive('PGOrderCreateRefund')
            ->once()
            ->withArgs(function (string $orderId, $request, ?string $requestId, ?string $idempotencyKey): bool {
                return $orderId === 'TDP-TEST-0001'
                    && (float) $request->getRefundAmount() === 125.50
                    && $request->getRefundId() === 'refund_42'
                    && $request->getRefundSpeed() === 'STANDARD'
                    && $requestId === null
                    && $idempotencyKey === 'refund_42';
            })
            ->andReturn([$entity, 200, []]);

        $service = new CashfreeService;
        $clientProperty = new ReflectionProperty($service, 'cashfree');
        $clientProperty->setAccessible(true);
        $clientProperty->setValue($service, $client);

        $result = $service->createRefund('TDP-TEST-0001', 'pay_123', 125.50, 'refund_42');

        $this->assertSame('refund_42', $result['refund_id']);
        $this->assertSame('99881', $result['cf_refund_id']);
        $this->assertSame('TDP-TEST-0001', $result['order_id']);
        $this->assertSame('pay_123', $result['payment_id']);
        $this->assertSame(125.50, $result['refund_amount']);
        $this->assertSame('INR', $result['refund_currency']);
        $this->assertSame('SUCCESS', $result['refund_status']);
    }

    #[Test]
    public function cashfree_refund_status_can_be_fetched_by_the_stable_refund_identifier(): void
    {
        config([
            'services.cashfree.client_id' => 'test-client-id',
            'services.cashfree.client_secret' => 'test-client-secret',
            'services.cashfree.environment' => 'sandbox',
        ]);

        $entity = new RefundEntity;
        $entity->setOrderId('TDP-TEST-0001');
        $entity->setRefundId('refund_42');
        $entity->setCfRefundId('99881');
        $entity->setCfPaymentId('pay_123');
        $entity->setRefundAmount(125.50);
        $entity->setRefundCurrency('INR');
        $entity->setRefundStatus('PENDING');
        $entity->setStatusDescription('Refund is pending');

        $client = Mockery::mock(Cashfree::class);
        $client->shouldReceive('PGOrderFetchRefund')
            ->once()
            ->with('TDP-TEST-0001', 'refund_42', null, null)
            ->andReturn([$entity, 200, []]);

        $service = new CashfreeService;
        $clientProperty = new ReflectionProperty($service, 'cashfree');
        $clientProperty->setAccessible(true);
        $clientProperty->setValue($service, $client);

        $result = $service->fetchRefundStatus('TDP-TEST-0001', 'refund_42');

        $this->assertSame('refund_42', $result['refund_id']);
        $this->assertSame('PENDING', $result['refund_status']);
        $this->assertSame(125.50, $result['refund_amount']);
        $this->assertSame('INR', $result['refund_currency']);
    }

    #[Test]
    public function approved_refund_becomes_terminal_only_after_a_verified_gateway_success(): void
    {
        [$booking, $refund, $transaction] = $this->paidBookingWithApprovedRefund(250.00);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createRefund')
            ->once()
            ->withArgs(function (string $orderId, string $paymentId, float $amount, string $refundId) use ($refund): bool {
                return $orderId === 'TDP-TEST-0002'
                    && $paymentId === 'pay_test_2'
                    && $amount === 250.00
                    && $refundId === 'refund_'.$refund->id;
            })
            ->andReturn($this->gatewayRefund('SUCCESS', 250.00, 'TDP-TEST-0002', 'pay_test_2', 'refund_'.$refund->id));
        $this->app->instance(CashfreeService::class, $cashfree);

        $processed = app(RefundService::class)->processRefund($refund->id);

        $this->assertSame('refunded', $processed->status);
        $this->assertSame('refund_'.$refund->id, $processed->cashfree_refund_id);
        $this->assertSame('refunded', $booking->refresh()->payment_status);
        $this->assertSame('refunded', $booking->refresh()->refund_status);
        $this->assertSame('refunded', $transaction->refresh()->status);
        $this->assertDatabaseHas('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'amount' => 250.00,
            'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
            'reference' => 'refund_'.$refund->id,
        ]);
    }

    #[Test]
    public function pending_gateway_refund_remains_processing_and_is_not_terminal(): void
    {
        [$booking, $refund] = $this->paidBookingWithApprovedRefund(250.00);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createRefund')
            ->once()
            ->andReturn($this->gatewayRefund('PENDING', 250.00, 'TDP-TEST-0002', 'pay_test_2', 'refund_'.$refund->id));
        $this->app->instance(CashfreeService::class, $cashfree);

        $processed = app(RefundService::class)->processRefund($refund->id);

        $this->assertSame('processing', $processed->status);
        $this->assertSame('refund_processing', $booking->refresh()->refund_status);
        $this->assertSame('paid', $booking->refresh()->payment_status);
        $this->assertDatabaseMissing('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
        ]);
    }

    #[Test]
    public function uncertain_gateway_failure_does_not_fabricate_a_failed_or_refunded_outcome(): void
    {
        [$booking, $refund] = $this->paidBookingWithApprovedRefund(250.00);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createRefund')
            ->once()
            ->andThrow(new RuntimeException('Gateway timeout after request was sent.'));
        $this->app->instance(CashfreeService::class, $cashfree);

        try {
            app(RefundService::class)->processRefund($refund->id);
            $this->fail('The gateway exception should be surfaced to the administrator.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Gateway timeout after request was sent.', $exception->getMessage());
        }

        $this->assertSame('processing', $refund->refresh()->status);
        $this->assertSame('refund_'.$refund->id, $refund->refresh()->cashfree_refund_id);
        $this->assertSame('reconciliation_required', $booking->refresh()->payment_status);
        $this->assertDatabaseMissing('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
        ]);
    }

    #[Test]
    public function reconciliation_fallback_preserves_status_history_audit_evidence_and_the_reason(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'pending_review',
        ]);
        $reason = 'Cashfree evidence could not be applied by the payment state machine.';

        $paymentTransitions = Mockery::mock(PaymentTransitionService::class);
        $paymentTransitions->shouldReceive('transition')
            ->once()
            ->andThrow(new \InvalidArgumentException('Unsupported source payment status.'));
        $this->app->instance(PaymentTransitionService::class, $paymentTransitions);

        $service = app(RefundService::class);
        $method = new ReflectionMethod($service, 'markPaymentReconciliation');
        $method->invoke($service, $booking, $reason);

        $this->assertSame('reconciliation_required', $booking->fresh()->payment_status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'pending_review',
            'to_status' => 'reconciliation_required',
            'actor_type' => 'system',
            'note' => $reason,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'payment.reconciliation_required',
            'subject_type' => Booking::class,
            'subject_id' => $booking->id,
            'booking_id' => $booking->id,
        ]);
        $audit = AuditLog::query()
            ->where('action', 'payment.reconciliation_required')
            ->where('booking_id', $booking->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($reason, $audit->meta['reason']);
    }

    #[Test]
    public function gateway_response_for_a_different_amount_cannot_complete_the_refund(): void
    {
        [$booking, $refund] = $this->paidBookingWithApprovedRefund(250.00);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createRefund')
            ->once()
            ->andReturn($this->gatewayRefund('SUCCESS', 999.00, 'TDP-TEST-0002', 'pay_test_2', 'refund_'.$refund->id));
        $this->app->instance(CashfreeService::class, $cashfree);

        try {
            app(RefundService::class)->processRefund($refund->id);
        } catch (RuntimeException) {
            // The mismatch is intentionally surfaced for administrator review.
        }

        $this->assertSame('processing', $refund->refresh()->status);
        $this->assertSame('reconciliation_required', $booking->refresh()->payment_status);
        $this->assertDatabaseMissing('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
        ]);
    }

    #[Test]
    public function manual_refund_without_gateway_evidence_requires_reconciliation(): void
    {
        [$booking, $refund] = $this->paidBookingWithApprovedRefund(250.00);
        $booking->update([
            'cashfree_order_id' => null,
            'payment_id' => null,
        ]);

        try {
            app(RefundService::class)->processRefund($refund->id);
            $this->fail('A manual refund must not be reported as a successful gateway refund.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('gateway evidence', strtolower($exception->getMessage()));
        }

        $this->assertSame('processing', $refund->refresh()->status);
        $this->assertSame('reconciliation_required', $booking->refresh()->payment_status);
        $this->assertDatabaseMissing('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
        ]);
    }

    #[Test]
    public function verified_full_refund_of_the_refundable_basis_is_recorded_as_fully_refunded(): void
    {
        [$booking, $refund, $transaction] = $this->paidBookingWithApprovedRefund(618.00, 500.00, 118.00);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createRefund')
            ->once()
            ->andReturn($this->gatewayRefund('SUCCESS', 118.00, 'TDP-TEST-0002', 'pay_test_2', 'refund_'.$refund->id));
        $this->app->instance(CashfreeService::class, $cashfree);

        $processed = app(RefundService::class)->processRefund($refund->id);

        $this->assertSame('refunded', $processed->status);
        $this->assertSame('refunded', $booking->refresh()->payment_status);
        $this->assertSame('refunded', $booking->refresh()->refund_status);
        $this->assertSame('refunded', $transaction->refresh()->status);
        $this->assertDatabaseHas('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'amount' => 118.00,
            'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
            'reference' => 'refund_'.$refund->id,
        ]);
    }

    #[Test]
    public function verified_partial_gateway_success_is_not_recorded_as_a_full_refund(): void
    {
        [$booking, $refund, $transaction] = $this->paidBookingWithApprovedRefund(250.00);
        $refund->update(['refund_amount' => 100.00]);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createRefund')
            ->once()
            ->andReturn($this->gatewayRefund('SUCCESS', 100.00, 'TDP-TEST-0002', 'pay_test_2', 'refund_'.$refund->id));
        $this->app->instance(CashfreeService::class, $cashfree);

        $processed = app(RefundService::class)->processRefund($refund->id);

        $this->assertSame('partially_refunded', $processed->status);
        $this->assertSame('partially_refunded', $booking->refresh()->payment_status);
        $this->assertSame('partially_refunded', $booking->refresh()->refund_status);
        $this->assertSame('partially_refunded', $transaction->refresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'refund.status_changed',
            'subject_type' => Refund::class,
            'subject_id' => $processed->id,
            'booking_id' => $booking->id,
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'refund.completed',
            'subject_type' => Refund::class,
            'subject_id' => $processed->id,
            'booking_id' => $booking->id,
        ]);
        $this->assertDatabaseHas('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'amount' => 100.00,
            'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
            'reference' => 'refund_'.$refund->id,
        ]);
    }

    #[Test]
    public function verified_refund_webhook_completes_the_refund_once(): void
    {
        [$booking, $refund, $transaction] = $this->paidBookingWithApprovedRefund(250.00);
        $refund->update([
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'cashfree_refund_id' => 'refund_'.$refund->id,
        ]);
        $booking->update(['refund_status' => 'refund_processing']);

        $this->mockRefundWebhook([
            'refund_id' => 'refund_'.$refund->id,
            'cf_refund_id' => 'cf_refund_1',
            'cf_payment_id' => 'pay_test_2',
            'order_id' => 'TDP-TEST-0002',
            'refund_amount' => 250.00,
            'refund_currency' => 'INR',
            'refund_status' => 'SUCCESS',
            'status_description' => 'Refund processed successfully',
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame('refunded', $refund->refresh()->status);
        $this->assertSame('refunded', $booking->refresh()->payment_status);
        $this->assertSame('refunded', $booking->refresh()->refund_status);
        $this->assertSame('refunded', $transaction->refresh()->status);
        $this->assertDatabaseCount('business_ledger_entries', 1);
        $this->assertDatabaseHas('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'amount' => 250.00,
            'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
            'reference' => 'refund_'.$refund->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'refund.completed',
            'subject_type' => Refund::class,
            'subject_id' => $refund->id,
            'booking_id' => $booking->id,
        ]);
    }

    #[Test]
    public function verified_refund_webhook_completes_a_booking_under_reconciliation(): void
    {
        [$booking, $refund, $transaction] = $this->paidBookingWithApprovedRefund(250.00);
        $refund->update([
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'cashfree_refund_id' => 'refund_'.$refund->id,
        ]);
        $booking->update([
            'refund_status' => 'refund_processing',
            'payment_status' => 'reconciliation_required',
        ]);

        $this->mockRefundWebhook([
            'refund_id' => 'refund_'.$refund->id,
            'cf_refund_id' => 'cf_refund_1',
            'cf_payment_id' => 'pay_test_2',
            'order_id' => 'TDP-TEST-0002',
            'refund_amount' => 250.00,
            'refund_currency' => 'INR',
            'refund_status' => 'SUCCESS',
            'status_description' => 'Refund processed successfully',
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame('refunded', $refund->fresh()->status);
        $this->assertSame('refunded', $booking->fresh()->payment_status);
        $this->assertSame('refunded', $booking->fresh()->refund_status);
        $this->assertSame('refunded', $transaction->fresh()->status);
        $this->assertDatabaseHas('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'amount' => 250.00,
            'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
            'reference' => 'refund_'.$refund->id,
        ]);
    }

    #[Test]
    public function processing_refund_can_be_reconciled_from_authoritative_gateway_status(): void
    {
        [$booking, $refund, $transaction] = $this->paidBookingWithApprovedRefund(250.00);
        $admin = User::factory()->create(['role' => 'admin']);
        $refund->update([
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'cashfree_refund_id' => 'refund_'.$refund->id,
        ]);
        $booking->update(['refund_status' => 'refund_processing']);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('fetchRefundStatus')
            ->once()
            ->with('TDP-TEST-0002', 'refund_'.$refund->id)
            ->andReturn($this->gatewayRefund('SUCCESS', 250.00, 'TDP-TEST-0002', 'pay_test_2', 'refund_'.$refund->id));
        $this->app->instance(CashfreeService::class, $cashfree);

        $processed = app(RefundService::class)->reconcileProcessingRefund($refund->id, $admin->id);

        $this->assertSame('refunded', $processed->status);
        $this->assertSame('refunded', $booking->fresh()->payment_status);
        $this->assertSame('refunded', $booking->fresh()->refund_status);
        $this->assertSame('refunded', $transaction->fresh()->status);
        $this->assertDatabaseHas('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'amount' => 250.00,
            'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
            'reference' => 'refund_'.$refund->id,
        ]);
    }

    #[Test]
    public function processing_refund_remains_non_terminal_while_gateway_status_is_pending(): void
    {
        [$booking, $refund] = $this->paidBookingWithApprovedRefund(250.00);
        $admin = User::factory()->create(['role' => 'admin']);
        $refund->update([
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'cashfree_refund_id' => 'refund_'.$refund->id,
        ]);
        $booking->update(['refund_status' => 'refund_processing']);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('fetchRefundStatus')
            ->once()
            ->andReturn($this->gatewayRefund('PENDING', 250.00, 'TDP-TEST-0002', 'pay_test_2', 'refund_'.$refund->id));
        $this->app->instance(CashfreeService::class, $cashfree);

        $processed = app(RefundService::class)->reconcileProcessingRefund($refund->id, $admin->id);

        $this->assertSame('processing', $processed->status);
        $this->assertSame('paid', $booking->fresh()->payment_status);
        $this->assertDatabaseMissing('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
        ]);
    }

    #[Test]
    public function processing_refund_reconciliation_requires_matching_gateway_evidence(): void
    {
        [$booking, $refund] = $this->paidBookingWithApprovedRefund(250.00);
        $admin = User::factory()->create(['role' => 'admin']);
        $refund->update([
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'cashfree_refund_id' => 'refund_'.$refund->id,
        ]);
        $booking->update(['refund_status' => 'refund_processing']);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('fetchRefundStatus')
            ->once()
            ->andReturn($this->gatewayRefund('SUCCESS', 999.00, 'TDP-TEST-0002', 'pay_test_2', 'refund_'.$refund->id));
        $this->app->instance(CashfreeService::class, $cashfree);

        try {
            app(RefundService::class)->reconcileProcessingRefund($refund->id, $admin->id);
            $this->fail('Mismatched gateway refund evidence must not complete the refund.');
        } catch (RuntimeException) {
            // Expected: only verified gateway evidence can complete a refund.
        }

        $this->assertSame('processing', $refund->fresh()->status);
        $this->assertSame('reconciliation_required', $booking->fresh()->payment_status);
        $this->assertDatabaseMissing('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
        ]);
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function mismatchedRefundWebhookData(): array
    {
        $valid = [
            'refund_id' => 'refund_1',
            'cf_refund_id' => 'cf_refund_1',
            'cf_payment_id' => 'pay_test_2',
            'order_id' => 'TDP-TEST-0002',
            'refund_amount' => 250.00,
            'refund_currency' => 'INR',
            'refund_status' => 'SUCCESS',
            'status_description' => 'Refund processed successfully',
        ];

        return [
            'amount' => [array_merge($valid, ['refund_amount' => 999.00])],
            'currency' => [array_merge($valid, ['refund_currency' => 'USD'])],
            'order' => [array_merge($valid, ['order_id' => 'TDP-WRONG-0002'])],
            'payment' => [array_merge($valid, ['cf_payment_id' => 'pay_wrong'])],
        ];
    }

    #[Test]
    #[DataProvider('mismatchedRefundWebhookData')]
    public function mismatched_refund_webhook_is_acknowledged_without_mutating_money_state(array $overrides): void
    {
        [$booking, $refund] = $this->paidBookingWithApprovedRefund(250.00);
        $refund->update([
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'cashfree_refund_id' => 'refund_'.$refund->id,
        ]);
        $booking->update(['refund_status' => 'refund_processing']);

        $overrides['refund_id'] = 'refund_'.$refund->id;
        $this->mockRefundWebhook($overrides);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame('processing', $refund->refresh()->status);
        $this->assertSame('reconciliation_required', $booking->refresh()->payment_status);
        $this->assertDatabaseMissing('business_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
        ]);
    }

    #[Test]
    public function refund_calculation_uses_the_accepted_snapshot_and_excludes_the_government_fee(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'payment_status' => 'paid',
            'total_amount' => 370.00,
            'quotation_snapshot' => json_encode([
                'government_fee' => 107.00,
                'cafe_service_charge' => 200.00,
                'additional_charges' => 20.00,
                'tax_amount' => 43.00,
                'discount_amount' => 0.00,
                'total_payable' => 370.00,
                'currency' => 'INR',
            ]),
        ]);

        $amount = app(RefundService::class)->calculateRefundAmount($booking, 'cancelled_by_customer');

        $this->assertSame(263.00, $amount);
    }

    #[Test]
    public function completed_work_has_no_customer_request_refund_under_the_published_policy(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'completion_review',
            'payment_status' => 'paid',
            'total_amount' => 370.00,
            'quotation_snapshot' => json_encode([
                'government_fee' => 107.00,
                'cafe_service_charge' => 200.00,
                'additional_charges' => 20.00,
                'tax_amount' => 43.00,
                'discount_amount' => 0.00,
                'total_payable' => 370.00,
                'currency' => 'INR',
            ]),
        ]);

        $amount = app(RefundService::class)->calculateRefundAmount($booking, 'customer_request');

        $this->assertSame(0.00, $amount);
    }

    #[Test]
    public function a_booking_with_an_unresolved_refund_is_not_included_in_a_new_settlement(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        [$booking] = $this->paidBookingWithApprovedRefund(250.00);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'completed',
        ]);

        Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'processing',
            'refund_amount' => 250.00,
            'cashfree_refund_id' => 'refund_pending',
        ]);
        $booking->update(['refund_status' => 'refund_processing']);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('settlement_batches', 0);
        $this->assertDatabaseCount('settlement_items', 0);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mockRefundWebhook(array $data): void
    {
        class_exists('Cashfree\Cashfree');

        $payload = [
            'type' => 'REFUND_STATUS_WEBHOOK',
            'data' => [
                'refund' => $data,
            ],
        ];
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

    /**
     * @return array{0: Booking, 1: Refund, 2: PaymentTransaction}
     */
    private function paidBookingWithApprovedRefund(
        float $amount,
        float $governmentFee = 0.00,
        ?float $refundAmount = null
    ): array {
        $customer = User::factory()->create(['role' => 'customer']);
        $refundableBasis = round($amount - $governmentFee, 2);
        $cafeCharge = $refundableBasis;
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'customer_email' => null,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => $amount,
            'cashfree_order_id' => 'TDP-TEST-0002',
            'payment_id' => 'pay_test_2',
            'paid_at' => now(),
            'payment_confirmed_at' => now(),
            'quotation_snapshot' => json_encode([
                'government_fee' => $governmentFee,
                'cafe_service_charge' => $cafeCharge,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => $amount,
                'currency' => 'INR',
            ]),
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'government_fee' => $governmentFee,
            'cafe_service_charge' => $cafeCharge,
            'additional_charges' => 0.00,
            'tax_amount' => 0.00,
            'discount_amount' => 0.00,
            'total_payable' => $amount,
            'status' => Quotation::STATUS_ACCEPTED,
        ]);
        $booking->update(['quotation_id' => $quotation->id, 'quotation_version' => 1]);

        $transaction = PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'quotation_id' => $quotation->id,
            'customer_id' => $customer->id,
            'gateway_order_id' => 'TDP-TEST-0002',
            'gateway_payment_id' => 'pay_test_2',
            'amount' => $amount,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_SUCCESS,
            'confirmed_at' => now(),
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'refund_amount' => $refundAmount ?? $refundableBasis,
            'status' => RefundTransitionService::STATUS_APPROVED,
            'requested_by' => (string) $customer->id,
        ]);

        return [$booking, $refund, $transaction];
    }

    /**
     * @return array<string, mixed>
     */
    private function gatewayRefund(
        string $status,
        float $amount,
        string $orderId,
        string $paymentId,
        string $refundId,
        string $currency = 'INR'
    ): array {
        return [
            'refund_id' => $refundId,
            'cf_refund_id' => 'cf_refund_1',
            'order_id' => $orderId,
            'payment_id' => $paymentId,
            'refund_amount' => $amount,
            'refund_currency' => $currency,
            'refund_status' => $status,
            'status_description' => 'Gateway status: '.$status,
        ];
    }
}

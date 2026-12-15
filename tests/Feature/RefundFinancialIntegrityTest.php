<?php

namespace Tests\Feature;

use App\Mail\BookingStatusUpdatedMail;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\Quotation;
use App\Models\Refund;
use App\Models\User;
use App\Services\CashfreeService;
use App\Services\RefundTransitionService;
use Cashfree\PGWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Money-path integrity for refunds.
 *
 * These regressions pin the rules that keep the refund lifecycle truthful:
 * a refund is bounded by the refundable Digital Cafe basis (the government
 * fee is never refundable), a non-terminal gateway outcome is never reported
 * as a successful refund, a booking without an accepted pricing snapshot is
 * never priced from a bare booking total, and the signed gateway webhook
 * events actually apply their outcome.
 */
class RefundFinancialIntegrityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function reconcile_endpoint_reports_a_pending_gateway_refund_as_accepted_but_not_successful(): void
    {
        [$admin, $refund] = $this->processingRefund('PENDING');

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/reconcile")
            ->assertStatus(202)
            ->assertJsonPath('success', false)
            ->assertJsonPath('refund.status', RefundTransitionService::STATUS_PROCESSING);
    }

    #[Test]
    public function reconcile_endpoint_reports_a_failed_gateway_refund_as_a_conflict(): void
    {
        [$admin, $refund] = $this->processingRefund('REJECTED');

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/reconcile")
            ->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('refund.status', RefundTransitionService::STATUS_FAILED);
    }

    #[Test]
    public function reconcile_endpoint_reports_only_a_verified_terminal_refund_as_successful(): void
    {
        [$admin, $refund] = $this->processingRefund('SUCCESS');

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/reconcile")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('refund.status', RefundTransitionService::STATUS_REFUNDED);
    }

    #[Test]
    public function admin_approval_rejects_a_refund_above_the_refundable_cafe_basis(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        // The customer paid ₹210.00, but ₹60.00 of that is a government fee
        // that is never refundable, so only ₹150.00 can be refunded.
        $booking = $this->paidBooking($customer, 210.00, 150.00, 60.00, 'TDP-BASIS-APPROVAL');

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
            'refund_amount' => 180.00,
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/approve", ['notes' => 'Too large'])
            ->assertStatus(409)
            ->assertJsonStructure(['error']);

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
        ]);
    }

    #[Test]
    public function admin_approval_accepts_a_refund_up_to_the_refundable_cafe_basis(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $booking = $this->paidBooking($customer, 210.00, 150.00, 60.00, 'TDP-BASIS-OK');

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
            'refund_amount' => 150.00,
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/approve", ['notes' => 'Within basis'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => RefundTransitionService::STATUS_APPROVED,
        ]);
    }

    #[Test]
    public function refund_request_without_an_accepted_pricing_snapshot_is_refused(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        // No accepted pricing snapshot: the bare booking total must not be
        // used as a refund basis.
        Quotation::where('booking_id', $booking->id)->update(['status' => Quotation::STATUS_DRAFT]);
        $booking->update(['quotation_snapshot' => null, 'total_amount' => 150.00]);

        $this->actingAs($customer)
            ->postJson("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ])
            ->assertStatus(409)
            ->assertJsonStructure(['error']);

        $this->assertDatabaseCount('refunds', 0);
    }

    #[Test]
    public function refund_success_webhook_applies_the_verified_refund(): void
    {
        [$booking, $refund] = $this->processingRefundBooking('TDP-WEBHOOK-SUCCESS', 'pay_webhook_success');

        $this->mockRefundWebhook('REFUND_SUCCESS_WEBHOOK', [
            'refund_id' => 'refund_'.$refund->id,
            'order_id' => $booking->cashfree_order_id,
            'cf_payment_id' => $booking->payment_id,
            'refund_amount' => 150.00,
            'refund_currency' => 'INR',
            'status_description' => 'Refund completed',
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => RefundTransitionService::STATUS_REFUNDED,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => RefundTransitionService::STATUS_REFUNDED,
        ]);
    }

    #[Test]
    public function refund_failed_webhook_marks_the_refund_failed(): void
    {
        [$booking, $refund] = $this->processingRefundBooking('TDP-WEBHOOK-FAILED', 'pay_webhook_failed');

        $this->mockRefundWebhook('REFUND_FAILED_WEBHOOK', [
            'refund_id' => 'refund_'.$refund->id,
            'order_id' => $booking->cashfree_order_id,
            'cf_payment_id' => $booking->payment_id,
            'refund_amount' => 150.00,
            'refund_currency' => 'INR',
            'status_description' => 'Refund rejected by gateway',
        ]);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => RefundTransitionService::STATUS_FAILED,
        ]);
    }

    /**
     * @return array{0: User, 1: Refund}
     */
    private function processingRefund(string $gatewayStatus): array
    {
        [$booking, $refund] = $this->processingRefundBooking(
            'TDP-RECONCILE-'.strtoupper($gatewayStatus),
            'pay_reconcile_'.strtolower($gatewayStatus)
        );

        $admin = User::factory()->create(['role' => 'admin']);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('fetchRefundStatus')
            ->once()
            ->with($booking->cashfree_order_id, 'refund_'.$refund->id)
            ->andReturn([
                'refund_id' => 'refund_'.$refund->id,
                'cf_refund_id' => 'cf_refund_'.$gatewayStatus,
                'order_id' => $booking->cashfree_order_id,
                'payment_id' => $booking->payment_id,
                'refund_amount' => 150.00,
                'refund_currency' => 'INR',
                'refund_status' => $gatewayStatus,
                'status_description' => 'Gateway status: '.$gatewayStatus,
            ]);
        $this->app->instance(CashfreeService::class, $cashfree);

        return [$admin, $refund];
    }

    /**
     * A paid booking with an accepted pricing snapshot and a refund that is
     * already processing at the gateway.
     *
     * @return array{0: Booking, 1: Refund}
     */
    private function processingRefundBooking(string $orderId, string $paymentId): array
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'customer_email' => null,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        // Catalogue pricing is authoritative at booking creation, so the
        // accepted snapshot is pinned explicitly for the refund basis.
        $booking->update([
            'cashfree_order_id' => $orderId,
            'payment_id' => $paymentId,
            'paid_at' => now(),
            'payment_confirmed_at' => now(),
            'total_amount' => 150.00,
            'quotation_snapshot' => json_encode([
                'government_fee' => 0.00,
                'cafe_service_charge' => 150.00,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => 150.00,
                'currency' => 'INR',
            ]),
        ]);

        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'gateway_order_id' => $orderId,
            'gateway_payment_id' => $paymentId,
            'amount' => 150.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_SUCCESS,
            'confirmed_at' => now(),
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'refund_amount' => 150.00,
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'requested_by' => (string) $customer->id,
        ]);
        $refund->update(['cashfree_refund_id' => 'refund_'.$refund->id]);

        return [$booking->fresh(), $refund->fresh()];
    }

    /**
     * Run the callbacks that Laravel defers until the transaction commits.
     *
     * Feature tests run inside a wrapping transaction, so the deferred
     * callbacks would otherwise never be executed. The transaction manager is
     * asked to execute the pending callbacks directly: the wrapping
     * transaction stays open, so the test data is still rolled back and no
     * other test can observe it.
     */
    private function flushAfterCommitCallbacks(): void
    {
        $manager = app('db.transactions');

        $manager->commit(DB::connection()->getName(), 1, 0);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mockRefundWebhook(string $type, array $data): void
    {
        class_exists('Cashfree\Cashfree');

        $payload = [
            'type' => $type,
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
     * @return array<string, mixed>
     */
    private function paidBooking(
        User $customer,
        float $totalPayable,
        float $cafeCharge,
        float $governmentFee,
        string $orderId
    ): Booking {
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'customer_email' => null,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => $totalPayable,
        ]);

        $booking->update([
            'cashfree_order_id' => $orderId,
            'payment_id' => 'pay_'.strtolower($orderId),
            'paid_at' => now(),
            'payment_confirmed_at' => now(),
            'total_amount' => $totalPayable,
            'quotation_snapshot' => json_encode([
                'government_fee' => $governmentFee,
                'cafe_service_charge' => $cafeCharge,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => $totalPayable,
                'currency' => 'INR',
            ]),
        ]);

        return $booking->fresh();
    }

    #[Test]
    public function a_replayed_gateway_refund_result_does_not_send_a_second_customer_email(): void
    {
        Mail::fake();

        [$booking, $refund] = $this->processingRefundBooking('TDP-WEBHOOK-REPLAY', 'pay_webhook_replay');
        $booking->update(['customer_email' => 'customer@example.com']);

        $payload = [
            'refund_id' => 'refund_'.$refund->id,
            'order_id' => $booking->cashfree_order_id,
            'cf_payment_id' => $booking->payment_id,
            'refund_amount' => 150.00,
            'refund_currency' => 'INR',
            'status_description' => 'Refund completed',
        ];

        $this->mockRefundWebhook('REFUND_SUCCESS_WEBHOOK', $payload);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        // The customer notification is dispatched after the transaction that
        // applied the refund is committed.
        $this->flushAfterCommitCallbacks();

        Mail::assertSent(BookingStatusUpdatedMail::class, 1);

        // A gateway replay must not notify the customer a second time.
        $this->mockRefundWebhook('REFUND_SUCCESS_WEBHOOK', $payload);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->flushAfterCommitCallbacks();

        Mail::assertSent(BookingStatusUpdatedMail::class, 1);

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => RefundTransitionService::STATUS_REFUNDED,
        ]);
    }

    #[Test]
    public function a_refund_notification_is_not_sent_when_the_transition_is_rolled_back(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'customer_email' => 'customer@example.com',
            'status' => 'pending',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        $booking->update([
            'quotation_snapshot' => json_encode([
                'government_fee' => 0.00,
                'cafe_service_charge' => 150.00,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => 150.00,
                'currency' => 'INR',
            ]),
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
            'refund_amount' => 150.00,
        ]);

        $service = app(RefundTransitionService::class);

        try {
            DB::transaction(function () use ($service, $refund, $admin): void {
                $service->transition(
                    $refund,
                    RefundTransitionService::STATUS_UNDER_REVIEW,
                    $admin,
                    'admin',
                    'Reviewing refund request'
                );

                throw new RuntimeException('Simulated failure after the refund transition.');
            });
        } catch (RuntimeException) {
            // Expected: the surrounding transaction rolled back.
        }

        Mail::assertNothingSent();

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\User;
use App\Services\CashfreeService;
use App\Services\PaymentTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentStateGuardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Payment states that an admin review must never downgrade.
     *
     * @return array<string, array{0: string}>
     */
    public static function settledPaymentStatuses(): array
    {
        return [
            'paid' => [Booking::PAYMENT_STATUS_PAID],
            'partially refunded' => [Booking::PAYMENT_STATUS_PARTIALLY_REFUNDED],
            'refunded' => [Booking::PAYMENT_STATUS_REFUNDED],
            'reconciliation required' => [Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED],
        ];
    }

    /**
     * Every pre-settlement state that may be escalated to reconciliation.
     *
     * @return array<string, array{0: string}>
     */
    public static function reconciliationSourceStatuses(): array
    {
        return [
            'not required' => [Booking::PAYMENT_STATUS_NOT_REQUIRED],
            'created' => [Booking::PAYMENT_STATUS_CREATED],
            'pending' => [Booking::PAYMENT_STATUS_PENDING],
            'processing' => [Booking::PAYMENT_STATUS_PROCESSING],
            'pending review' => [Booking::PAYMENT_STATUS_PENDING_REVIEW],
            'approved' => [Booking::PAYMENT_STATUS_APPROVED],
            'failed' => [Booking::PAYMENT_STATUS_FAILED],
            'cancelled' => [Booking::PAYMENT_STATUS_CANCELLED],
        ];
    }

    #[Test]
    #[DataProvider('settledPaymentStatuses')]
    public function admin_review_cannot_downgrade_a_settled_payment(string $paymentStatus): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'status' => 'paid',
            'payment_status' => $paymentStatus,
            'payment_reviewed_at' => null,
        ]);

        $historyCount = BookingStatusHistory::where('booking_id', $booking->id)->count();
        $auditCount = AuditLog::where('booking_id', $booking->id)->count();

        $this->actingAs($admin)
            ->patch(route('admin.bookings.review-payment', $booking), [
                'decision' => 'approved',
            ])
            ->assertSessionHas('error');

        $booking->refresh();

        $this->assertSame($paymentStatus, $booking->payment_status);
        $this->assertSame('paid', $booking->status);
        $this->assertNull($booking->payment_reviewed_at);
        $this->assertSame(
            $historyCount,
            BookingStatusHistory::where('booking_id', $booking->id)->count(),
            'A rejected review must not create a payment history row.'
        );
        $this->assertSame(
            $auditCount,
            AuditLog::where('booking_id', $booking->id)->count(),
            'A rejected review must not create a payment audit row.'
        );
    }

    #[Test]
    #[DataProvider('reconciliationSourceStatuses')]
    public function reconciliation_can_be_requested_from_every_pre_settlement_status(string $fromStatus): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => $fromStatus,
        ]);

        $result = app(PaymentTransitionService::class)->transition(
            $booking,
            PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
            null,
            'Gateway and internal records disagree.'
        );

        $this->assertSame(
            PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
            $result->payment_status
        );
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => $fromStatus,
            'to_status' => PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
        ]);
    }

    #[Test]
    public function reconciliation_cannot_be_downgraded_by_an_ordinary_failure_event(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
        ]);

        $service = app(PaymentTransitionService::class);

        $this->assertFalse($service->canTransition(
            $booking,
            PaymentTransitionService::STATUS_FAILED
        ));

        $this->expectException(\InvalidArgumentException::class);

        $service->transition(
            $booking,
            PaymentTransitionService::STATUS_FAILED,
            null,
            'Late gateway failure event.'
        );
    }

    #[Test]
    public function reconciliation_cannot_be_downgraded_by_an_ordinary_success_event(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
        ]);

        $service = app(PaymentTransitionService::class);

        $this->assertFalse($service->canTransition(
            $booking,
            PaymentTransitionService::STATUS_PAID
        ));

        $this->expectException(\InvalidArgumentException::class);

        $service->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            null,
            'Late gateway success event.'
        );
    }

    #[Test]
    public function a_verified_refund_may_complete_a_reconciliation_hold(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
        ]);

        $result = app(PaymentTransitionService::class)->transition(
            $booking,
            PaymentTransitionService::STATUS_REFUNDED,
            null,
            'Verified gateway refund result received.'
        );

        $this->assertSame(PaymentTransitionService::STATUS_REFUNDED, $result->payment_status);
    }

    #[Test]
    public function an_admin_may_explicitly_resolve_a_reconciliation_hold(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'payment_status' => Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
        ]);

        $result = app(PaymentTransitionService::class)->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            $admin,
            'Operator verified the gateway settlement manually.'
        );

        $this->assertSame(PaymentTransitionService::STATUS_PAID, $result->payment_status);
    }

    #[Test]
    public function accepted_quotation_total_divergence_from_the_frozen_snapshot_requires_reconciliation(): void
    {
        [$booking] = $this->bookingWithAcceptedQuotation(
            snapshotTotal: 618.00,
            snapshotCurrency: 'INR',
            quotationTotal: 700.00,
            quotationCurrency: 'INR',
        );

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldNotReceive('createOrder');
        $this->app->instance(CashfreeService::class, $cashfree);

        $this->actingAs($booking->user)
            ->postJson(route('bookings.payment.initiate', $booking))
            ->assertStatus(409)
            ->assertJson([
                'error' => 'This booking requires administrator reconciliation before payment can be initiated.',
            ]);

        $booking->refresh();

        $this->assertSame(
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            $booking->payment_status
        );
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
        ]);
    }

    #[Test]
    public function accepted_quotation_currency_divergence_from_the_frozen_snapshot_requires_reconciliation(): void
    {
        [$booking] = $this->bookingWithAcceptedQuotation(
            snapshotTotal: 618.00,
            snapshotCurrency: 'INR',
            quotationTotal: 618.00,
            quotationCurrency: 'USD',
        );

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldNotReceive('createOrder');
        $this->app->instance(CashfreeService::class, $cashfree);

        $this->actingAs($booking->user)
            ->postJson(route('bookings.payment.initiate', $booking))
            ->assertStatus(409);

        $this->assertSame(
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            $booking->refresh()->payment_status
        );
    }

    #[Test]
    public function legacy_bookings_without_a_frozen_snapshot_keep_the_compatibility_fallback(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $service = Service::factory()->create([
            'pricing_type' => 'manual_quote',
            'request_mode' => 'manual_quote',
        ]);

        $booking = Booking::withoutEvents(fn () => Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_accepted',
            'payment_status' => Booking::PAYMENT_STATUS_PENDING_REVIEW,
            'total_amount' => 618.00,
            'quotation_snapshot' => null,
        ]));

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'government_fee' => 500.00,
            'cafe_service_charge' => 100.00,
            'additional_charges' => 0.00,
            'tax_amount' => 18.00,
            'discount_amount' => 0.00,
            'total_payable' => 700.00,
            'currency' => 'INR',
            'status' => Quotation::STATUS_ACCEPTED,
        ]);

        $booking->update(['quotation_id' => $quotation->id]);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createOrder')
            ->once()
            ->andReturn([
                'cf_order_id' => 'cf_order_legacy',
                'payment_session_id' => 'cf_session_legacy',
            ]);
        $cashfree->shouldReceive('initiatePayment')
            ->once()
            ->andReturn([
                'payment_link' => 'https://payments.example/legacy',
            ]);
        $this->app->instance(CashfreeService::class, $cashfree);

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.initiate', $booking))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNotSame(
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            $booking->refresh()->payment_status
        );
    }

    #[Test]
    public function a_booking_linked_to_another_quotation_keeps_the_compatibility_fallback(): void
    {
        [$booking] = $this->bookingWithAcceptedQuotation(
            snapshotTotal: 618.00,
            snapshotCurrency: 'INR',
            quotationTotal: 700.00,
            quotationCurrency: 'INR',
            quotationReference: 'Q-UNRELATED-QUOTATION',
        );

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createOrder')
            ->once()
            ->andReturn([
                'cf_order_id' => 'cf_order_unrelated',
                'payment_session_id' => 'cf_session_unrelated',
            ]);
        $cashfree->shouldReceive('initiatePayment')
            ->once()
            ->andReturn([
                'payment_link' => 'https://payments.example/unrelated',
            ]);
        $this->app->instance(CashfreeService::class, $cashfree);

        $this->actingAs($booking->user)
            ->postJson(route('bookings.payment.initiate', $booking))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNotSame(
            Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
            $booking->refresh()->payment_status
        );
    }

    /**
     * @return array{0: Booking, 1: Quotation}
     */
    private function bookingWithAcceptedQuotation(
        float $snapshotTotal,
        string $snapshotCurrency,
        float $quotationTotal,
        string $quotationCurrency,
        string $quotationReference = 'Q-SNAPSHOT-GUARD'
    ): array {
        $customer = User::factory()->create(['role' => 'customer']);
        $service = Service::factory()->create([
            'pricing_type' => 'manual_quote',
            'request_mode' => 'manual_quote',
        ]);

        $booking = Booking::withoutEvents(fn () => Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_accepted',
            'payment_status' => Booking::PAYMENT_STATUS_PENDING_REVIEW,
            'total_amount' => $snapshotTotal,
            'quotation_snapshot' => json_encode([
                'reference_number' => 'Q-SNAPSHOT-GUARD',
                'government_fee' => 500.00,
                'cafe_service_charge' => 100.00,
                'additional_charges' => 0.00,
                'tax_amount' => 18.00,
                'discount_amount' => 0.00,
                'total_payable' => $snapshotTotal,
                'currency' => $snapshotCurrency,
            ]),
        ]));

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'reference_number' => $quotationReference,
            'government_fee' => 500.00,
            'cafe_service_charge' => 100.00,
            'additional_charges' => 0.00,
            'tax_amount' => 18.00,
            'discount_amount' => 0.00,
            'total_payable' => $quotationTotal,
            'currency' => $quotationCurrency,
            'status' => Quotation::STATUS_ACCEPTED,
        ]);

        $booking->update(['quotation_id' => $quotation->id]);

        return [$booking, $quotation];
    }
}

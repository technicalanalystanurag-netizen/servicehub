<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Quotation;
use App\Models\Refund;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BookingNotificationService;
use App\Services\RefundBasisService;
use App\Services\RefundTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RefundTransitionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected RefundTransitionService $service;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new RefundTransitionService(
            new AuditLogger,
            new BookingNotificationService,
            new RefundBasisService
        );
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    #[Test]
    public function valid_transition_requested_to_under_review(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
            'total_amount' => 100.00,
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_UNDER_REVIEW,
            $this->admin
        );

        $this->assertSame('under_review', $result->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'refund_under_review',
        ]);
    }

    #[Test]
    public function admin_can_approve_refund(): void
    {
        $booking = $this->bookingWithAcceptedPricing();

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_UNDER_REVIEW,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_APPROVED,
            $this->admin
        );

        $this->assertSame('approved', $result->status);
        $this->assertNotNull($result->approved_at);
        $this->assertSame($this->admin->id, $result->approved_by);
    }

    #[Test]
    public function approval_is_refused_without_an_accepted_pricing_snapshot(): void
    {
        // A bare booking total is not a refundable basis: it may contain the
        // government fee and was never accepted by the customer as a
        // refundable amount.
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
            'total_amount' => 100.00,
            'quotation_snapshot' => null,
        ]);

        // The booking observer auto-accepts a quotation for every fixed-price
        // service, so the quote has to be demoted before the booking really
        // has no accepted pricing basis.
        Quotation::where('booking_id', $booking->id)->update(['status' => Quotation::STATUS_DRAFT]);
        $booking->update(['quotation_snapshot' => null, 'quotation_id' => null]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_UNDER_REVIEW,
            'refund_amount' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_APPROVED,
            $this->admin
        );
    }

    #[Test]
    public function approval_cannot_exceed_the_refundable_cafe_basis(): void
    {
        // The government fee is collected on behalf of a third party, so it
        // is never refundable even though it is part of the captured total.
        $booking = $this->bookingWithAcceptedPricing(governmentFee: 40.00, cafeCharge: 60.00);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_UNDER_REVIEW,
            'refund_amount' => 80.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_APPROVED,
            $this->admin
        );
    }

    /**
     * Create a paid booking whose accepted pricing snapshot pins the
     * refundable Digital Cafe basis.
     */
    private function bookingWithAcceptedPricing(
        float $governmentFee = 0.00,
        float $cafeCharge = 100.00
    ): Booking {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
            'total_amount' => $governmentFee + $cafeCharge,
        ]);

        $booking->update([
            'quotation_snapshot' => json_encode([
                'government_fee' => $governmentFee,
                'cafe_service_charge' => $cafeCharge,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => $governmentFee + $cafeCharge,
                'currency' => 'INR',
            ]),
        ]);

        return $booking->fresh();
    }

    #[Test]
    public function admin_can_reject_refund_with_reason(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_UNDER_REVIEW,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_REJECTED,
            $this->admin,
            reason: 'Ineligible for refund',
            note: 'Service already completed.'
        );

        $this->assertSame('rejected', $result->status);
        $this->assertNotNull($result->declined_at ?? $result->approved_at);
    }

    #[Test]
    public function customer_cannot_approve_refund(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_UNDER_REVIEW,
            'refund_amount' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_APPROVED,
            $this->customer
        );
    }

    #[Test]
    public function admin_can_reject_refund_from_under_review(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_UNDER_REVIEW,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_REJECTED,
            $this->admin,
            reason: 'Policy violation'
        );

        $this->assertSame('rejected', $result->status);
    }

    #[Test]
    public function approved_refund_can_move_to_processing(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_APPROVED,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_PROCESSING,
            $this->admin
        );

        $this->assertSame('processing', $result->status);
    }

    #[Test]
    public function processing_refund_can_complete(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_REFUNDED,
            $this->admin
        );

        $this->assertSame('refunded', $result->status);
        $this->assertNotNull($result->completed_at);
    }

    #[Test]
    public function processing_refund_can_fail(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_PROCESSING,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_FAILED,
            $this->admin,
            reason: 'Gateway error'
        );

        $this->assertSame('failed', $result->status);
    }

    #[Test]
    public function failed_refund_can_retry_to_processing(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_FAILED,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_PROCESSING,
            $this->admin
        );

        $this->assertSame('processing', $result->status);
    }

    #[Test]
    public function rejected_refund_can_be_re_requested(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REJECTED,
            'refund_amount' => 100.00,
        ]);

        $result = $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_REQUESTED,
            $this->customer
        );

        $this->assertSame('requested', $result->status);
    }

    #[Test]
    public function cannot_transition_refunded_to_anything(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REFUNDED,
            'refund_amount' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_REQUESTED,
            $this->customer
        );
    }

    #[Test]
    public function cannot_transition_to_same_refund_status(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_APPROVED,
            'refund_amount' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_APPROVED,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_requested_directly_to_refunded(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
            'refund_amount' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_REFUNDED,
            $this->admin
        );
    }

    #[Test]
    public function cannot_reject_without_reason(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_UNDER_REVIEW,
            'refund_amount' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_REJECTED,
            $this->admin,
            reason: null
        );
    }

    #[Test]
    public function audit_log_is_written_for_refund_transition(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
            'refund_amount' => 100.00,
        ]);

        $this->service->transition(
            $refund,
            RefundTransitionService::STATUS_UNDER_REVIEW,
            $this->admin
        );

        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'refund_under_review',
            'actor_type' => 'admin',
            'actor_id' => $this->admin->id,
        ]);
    }

    #[Test]
    public function can_transition_check_returns_false_for_invalid_refund(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REFUNDED,
            'refund_amount' => 100.00,
        ]);

        $this->assertFalse(
            $this->service->canTransition($refund, RefundTransitionService::STATUS_REQUESTED, $this->customer)
        );
    }

    #[Test]
    public function can_transition_check_returns_true_for_valid_refund(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => RefundTransitionService::STATUS_REQUESTED,
            'refund_amount' => 100.00,
        ]);

        $this->assertTrue(
            $this->service->canTransition($refund, RefundTransitionService::STATUS_UNDER_REVIEW, $this->admin)
        );
    }
}

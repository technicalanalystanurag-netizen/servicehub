<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PaymentTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentTransitionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PaymentTransitionService $service;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PaymentTransitionService(new AuditLogger);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    #[Test]
    public function valid_transition_not_required_to_created(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'not_required',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_CREATED,
            $this->admin
        );

        $this->assertSame('created', $result->payment_status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'not_required',
            'to_status' => 'created',
        ]);
    }

    #[Test]
    public function valid_transition_created_to_pending(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'created',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PENDING,
            $this->admin
        );

        $this->assertSame('pending', $result->payment_status);
    }

    #[Test]
    public function valid_transition_pending_to_processing(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PROCESSING,
            $this->admin
        );

        $this->assertSame('processing', $result->payment_status);
    }

    #[Test]
    public function valid_transition_processing_to_paid(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'processing',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            $this->admin
        );

        $this->assertSame('paid', $result->payment_status);
    }

    #[Test]
    public function valid_transition_paid_to_refunded(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'paid',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_REFUNDED,
            $this->admin,
            reason: 'Customer cancellation'
        );

        $this->assertSame('refunded', $result->payment_status);
    }

    #[Test]
    public function valid_transition_paid_to_partially_refunded(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'paid',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PARTIALLY_REFUNDED,
            $this->admin,
            reason: 'Partial refund'
        );

        $this->assertSame('partially_refunded', $result->payment_status);
    }

    #[Test]
    public function valid_transition_partially_refunded_to_refunded(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'partially_refunded',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_REFUNDED,
            $this->admin
        );

        $this->assertSame('refunded', $result->payment_status);
    }

    #[Test]
    public function valid_transition_failed_to_created_retry(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'failed',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_CREATED,
            $this->admin
        );

        $this->assertSame('created', $result->payment_status);
    }

    #[Test]
    public function valid_transition_cancelled_to_created_retry(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'cancelled',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_CREATED,
            $this->admin
        );

        $this->assertSame('created', $result->payment_status);
    }

    #[Test]
    public function cannot_transition_paid_directly_to_created(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'paid',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_CREATED,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_refunded_to_anything_except_reconciliation(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'refunded',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_refunded_to_paid(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'refunded',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            $this->admin
        );
    }

    #[Test]
    public function can_transition_reconciliation_to_paid(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'reconciliation_required',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            $this->admin
        );

        $this->assertSame('paid', $result->payment_status);
    }

    #[Test]
    public function can_transition_reconciliation_to_failed(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'reconciliation_required',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_FAILED,
            $this->admin
        );

        $this->assertSame('failed', $result->payment_status);
    }

    #[Test]
    public function cannot_transition_to_same_payment_status(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'paid',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_created_to_paid_directly(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'created',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_pending_to_refunded(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_REFUNDED,
            $this->admin
        );
    }

    #[Test]
    public function audit_log_is_written_for_payment_transition(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->service->transition(
            $booking,
            PaymentTransitionService::STATUS_PAID,
            $this->admin
        );

        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'pending',
            'to_status' => 'paid',
            'actor_type' => 'admin',
            'actor_id' => $this->admin->id,
        ]);
    }

    #[Test]
    public function can_transition_check_returns_false_for_invalid_payment(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'paid',
            'user_id' => $this->customer->id,
        ]);

        $this->assertFalse(
            $this->service->canTransition($booking, PaymentTransitionService::STATUS_CREATED, $this->admin)
        );
    }

    #[Test]
    public function can_transition_check_returns_true_for_valid_payment(): void
    {
        $booking = Booking::factory()->create([
            'payment_status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->assertTrue(
            $this->service->canTransition($booking, PaymentTransitionService::STATUS_PAID, $this->admin)
        );
    }
}

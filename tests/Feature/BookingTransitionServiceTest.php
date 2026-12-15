<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BookingTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookingTransitionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected BookingTransitionService $service;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new BookingTransitionService(new AuditLogger);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    #[Test]
    public function valid_transition_pending_to_under_review_by_admin(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_UNDER_REVIEW,
            $this->admin
        );

        $this->assertSame('under_review', $result->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'pending',
            'to_status' => 'under_review',
            'actor_type' => 'admin',
            'actor_id' => $this->admin->id,
        ]);
    }

    #[Test]
    public function customer_cannot_move_booking_to_under_review(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_UNDER_REVIEW,
            $this->customer
        );
    }

    #[Test]
    public function admin_can_approve_booking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
            'payment_status' => 'paid',
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_APPROVED,
            $this->admin
        );

        $this->assertSame('approved', $result->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'pending',
            'to_status' => 'approved',
            'actor_type' => 'admin',
        ]);
    }

    #[Test]
    public function admin_can_reject_booking_with_reason(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_REJECTED,
            $this->admin,
            reason: 'Insufficient documentation',
            note: 'Customer did not provide required ID proof.'
        );

        $this->assertSame('rejected', $result->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'pending',
            'to_status' => 'rejected',
            'note' => 'Customer did not provide required ID proof.',
        ]);
    }

    #[Test]
    public function customer_cannot_reject_booking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_REJECTED,
            $this->customer,
            reason: 'Test reason'
        );
    }

    #[Test]
    public function cannot_transition_to_same_status(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_PENDING,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_from_completed_terminal_state(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'completed',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_PENDING,
            $this->admin
        );
    }

    #[Test]
    public function can_transition_from_rejected_to_pending_resubmission(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'rejected',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_PENDING,
            $this->customer
        );

        $this->assertSame('pending', $result->status);
    }

    #[Test]
    public function can_transition_from_cancelled_to_pending_rebooking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'cancelled',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_PENDING,
            $this->customer
        );

        $this->assertSame('pending', $result->status);
    }

    #[Test]
    public function can_transition_approved_to_completed(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'approved',
            'user_id' => $this->customer->id,
            'proof_status' => 'approved',
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_COMPLETED,
            $this->admin
        );

        $this->assertSame('completed', $result->status);
    }

    #[Test]
    public function cannot_transition_approved_to_completed_without_approved_proof(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'approved',
            'user_id' => $this->customer->id,
            'proof_status' => 'pending',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_COMPLETED,
            $this->admin
        );
    }

    #[Test]
    public function can_transition_approved_to_cancelled(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'approved',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_CANCELLED,
            $this->admin,
            reason: 'Customer requested cancellation'
        );

        $this->assertSame('cancelled', $result->status);
    }

    #[Test]
    public function can_transition_pending_to_cancelled(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_CANCELLED,
            $this->customer
        );

        $this->assertSame('cancelled', $result->status);
    }

    #[Test]
    public function can_transition_pending_to_rejected(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_REJECTED,
            $this->admin,
            reason: 'Service unavailable'
        );

        $this->assertSame('rejected', $result->status);
    }

    #[Test]
    public function cannot_transition_pending_directly_to_completed(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_COMPLETED,
            $this->admin
        );
    }

    #[Test]
    public function audit_log_is_written_for_transition(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        // The expectation is installed after the booking is created so it
        // asserts the transition log specifically; booking creation performs
        // its own pricing logging.
        Log::shouldReceive('info')->once()->withArgs(function ($message, $context) {
            return str_contains($message, 'Booking transitioned') &&
                isset($context['booking_id']) &&
                isset($context['from_status']) &&
                isset($context['to_status']);
        });

        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_UNDER_REVIEW,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_without_actor_for_admin_required_status(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        // under_review requires admin actor
        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_UNDER_REVIEW,
            null
        );
    }

    #[Test]
    public function cannot_transition_completed_to_pending_terminal_state(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'completed',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_PENDING,
            $this->admin
        );
    }

    #[Test]
    public function can_transition_check_returns_false_for_invalid(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'completed',
            'user_id' => $this->customer->id,
        ]);

        $this->assertFalse(
            $this->service->canTransition($booking, BookingTransitionService::STATUS_PENDING, $this->admin)
        );
    }

    #[Test]
    public function can_transition_check_returns_true_for_valid(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->assertTrue(
            $this->service->canTransition($booking, BookingTransitionService::STATUS_UNDER_REVIEW, $this->admin)
        );
    }

    #[Test]
    public function status_history_records_actor_name(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $this->service->transition(
            $booking,
            BookingTransitionService::STATUS_APPROVED,
            $this->admin
        );

        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'actor_name' => $this->admin->name,
        ]);
    }
}

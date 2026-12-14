<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BookingNotificationService;
use App\Services\WorkTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WorkTransitionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected WorkTransitionService $service;

    protected User $admin;

    protected User $customer;

    protected Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WorkTransitionService(new AuditLogger, new BookingNotificationService);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->operator = Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
            'user_id' => null, // Operator uses separate guard
        ]);
    }

    #[Test]
    public function admin_can_assign_booking_to_operator(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'not_assigned',
            'user_id' => $this->customer->id,
        ]);

        // Create operator assignment first
        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $this->operator->id,
            'status' => 'pending',
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_ASSIGNED,
            $this->admin,
            actorRole: 'admin'
        );

        $this->assertSame('assigned', $result->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'not_assigned',
            'to_status' => 'assigned',
            'actor_type' => 'admin',
        ]);
    }

    #[Test]
    public function operator_can_accept_assigned_booking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'assigned',
            'user_id' => $this->customer->id,
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $this->operator->id,
            'status' => 'pending',
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_ACCEPTED,
            $this->admin,
            actorRole: 'operator',
            operatorId: $this->operator->id
        );

        $this->assertSame('accepted', $result->status);
    }

    #[Test]
    public function non_assigned_operator_cannot_accept_booking(): void
    {
        $otherOperator = Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
        ]);

        $booking = Booking::factory()->create([
            'status' => 'assigned',
            'user_id' => $this->customer->id,
        ]);

        // Assign to $this->operator, but try to accept as $otherOperator
        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $this->operator->id,
            'status' => 'pending',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_ACCEPTED,
            $this->admin,
            actorRole: 'operator',
            operatorId: $otherOperator->id
        );
    }

    #[Test]
    public function accepted_operator_can_start_work_in_progress(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'accepted',
            'user_id' => $this->customer->id,
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $this->operator->id,
            'status' => 'accepted',
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_IN_PROGRESS,
            $this->admin,
            actorRole: 'operator'
        );

        $this->assertSame('in_progress', $result->status);
    }

    #[Test]
    public function operator_can_request_more_info(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'in_progress',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_NEEDS_INFO,
            $this->admin,
            actorRole: 'operator',
            reason: 'Missing ID document',
            note: 'Customer needs to upload Aadhaar card.'
        );

        $this->assertSame('needs_info', $result->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'needs_info',
            'note' => 'Customer needs to upload Aadhaar card.',
        ]);
    }

    #[Test]
    public function operator_can_submit_for_completion_review(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'in_progress',
            'user_id' => $this->customer->id,
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $this->operator->id,
            'status' => 'in_progress',
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_COMPLETION_REVIEW,
            $this->admin,
            actorRole: 'operator'
        );

        $this->assertSame('completion_review', $result->status);
    }

    #[Test]
    public function admin_can_request_corrections_from_completion_review(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'completion_review',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_CORRECTION_REQUESTED,
            $this->admin,
            actorRole: 'admin',
            reason: 'Proof image is blurry',
            note: 'Please re-upload a clearer proof image.'
        );

        $this->assertSame('correction_requested', $result->status);
    }

    #[Test]
    public function operator_can_resubmit_after_correction(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'correction_requested',
            'user_id' => $this->customer->id,
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $this->operator->id,
            'status' => 'accepted',
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_IN_PROGRESS,
            $this->admin,
            actorRole: 'operator'
        );

        $this->assertSame('in_progress', $result->status);
    }

    #[Test]
    public function admin_can_mark_delivered_after_completion_review(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'completion_review',
            'user_id' => $this->customer->id,
            'proof_status' => 'approved',
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_DELIVERED,
            $this->admin,
            actorRole: 'admin'
        );

        $this->assertSame('delivered', $result->status);
    }

    #[Test]
    public function admin_can_close_delivered_booking(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'delivered',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_CLOSED,
            $this->admin,
            actorRole: 'admin'
        );

        $this->assertSame('closed', $result->status);
    }

    #[Test]
    public function closed_is_terminal_state(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'closed',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_IN_PROGRESS,
            $this->admin,
            actorRole: 'admin'
        );
    }

    #[Test]
    public function customer_cannot_transition_work_status(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'assigned',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_ACCEPTED,
            $this->customer,
            actorRole: 'customer'
        );
    }

    #[Test]
    public function admin_can_release_assignment_back_to_not_assigned(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'assigned',
            'user_id' => $this->customer->id,
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_NOT_ASSIGNED,
            $this->admin,
            actorRole: 'admin',
            reason: 'Operator unavailable'
        );

        $this->assertSame('not_assigned', $result->status);
    }

    #[Test]
    public function operator_can_go_from_needs_info_to_in_progress(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'needs_info',
            'user_id' => $this->customer->id,
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $this->operator->id,
            'status' => 'accepted',
        ]);

        $result = $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_IN_PROGRESS,
            $this->admin,
            actorRole: 'operator'
        );

        $this->assertSame('in_progress', $result->status);
    }

    #[Test]
    public function cannot_transition_to_same_work_status(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'assigned',
            'user_id' => $this->customer->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_ASSIGNED,
            $this->admin,
            actorRole: 'admin'
        );
    }

    #[Test]
    public function audit_log_is_written_for_work_transition(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'not_assigned',
            'user_id' => $this->customer->id,
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $this->operator->id,
            'status' => 'pending',
        ]);

        $this->service->transition(
            $booking,
            WorkTransitionService::STATUS_ASSIGNED,
            $this->admin,
            actorRole: 'admin'
        );

        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'from_status' => 'not_assigned',
            'to_status' => 'assigned',
            'actor_type' => 'admin',
            'actor_id' => $this->admin->id,
        ]);
    }

    #[Test]
    public function can_transition_check_returns_false_for_invalid_work(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'closed',
            'user_id' => $this->customer->id,
        ]);

        $this->assertFalse(
            $this->service->canTransition($booking, WorkTransitionService::STATUS_IN_PROGRESS, $this->admin, 'admin')
        );
    }

    #[Test]
    public function can_transition_check_returns_true_for_valid_work(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'not_assigned',
            'user_id' => $this->customer->id,
        ]);

        $this->assertTrue(
            $this->service->canTransition($booking, WorkTransitionService::STATUS_ASSIGNED, $this->admin, 'admin')
        );
    }
}

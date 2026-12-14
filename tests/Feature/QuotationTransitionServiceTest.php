<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Quotation;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BookingNotificationService;
use App\Services\QuotationTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QuotationTransitionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected QuotationTransitionService $service;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new QuotationTransitionService(new AuditLogger, new BookingNotificationService);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    #[Test]
    public function admin_can_create_draft_quotation_from_not_required(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => QuotationTransitionService::STATUS_NOT_REQUIRED,
            'version' => 1,
        ]);

        $result = $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_DRAFT,
            $this->admin
        );

        $this->assertSame('draft', $result->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'pending',
        ]);
    }

    #[Test]
    public function admin_can_send_draft_quotation(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_DRAFT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_SENT,
            $this->admin
        );

        $this->assertSame('sent', $result->status);
        $this->assertNotNull($result->sent_at);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'quotation_sent',
        ]);
    }

    #[Test]
    public function customer_can_accept_sent_quotation(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_SENT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_ACCEPTED,
            $this->customer
        );

        $this->assertSame('accepted', $result->status);
        $this->assertNotNull($result->accepted_at);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'quotation_accepted',
        ]);
    }

    #[Test]
    public function customer_can_decline_sent_quotation(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_SENT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_DECLINED,
            $this->customer
        );

        $this->assertSame('declined', $result->status);
        $this->assertNotNull($result->declined_at);
    }

    #[Test]
    public function customer_cannot_accept_another_customers_quotation(): void
    {
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $otherCustomer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $otherCustomer->id,
            'status' => Quotation::STATUS_SENT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_ACCEPTED,
            $this->customer
        );
    }

    #[Test]
    public function cannot_accept_expired_quotation(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_SENT,
            'version' => 1,
            'total_payable' => 100.00,
            'valid_until' => now()->subDay(),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_ACCEPTED,
            $this->customer
        );
    }

    #[Test]
    public function cannot_transition_from_accepted_terminal_state(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_accepted',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_ACCEPTED,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_DECLINED,
            $this->customer
        );
    }

    #[Test]
    public function admin_can_cancel_sent_quotation(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_SENT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_CANCELLED,
            $this->admin,
            reason: 'Customer request'
        );

        $this->assertSame('cancelled', $result->status);
    }

    #[Test]
    public function admin_can_revise_declined_quotation_to_draft(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_declined',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_DECLINED,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_DRAFT,
            $this->admin
        );

        $this->assertSame('draft', $result->status);
        // Version incrementing is handled by QuotationController::update(), not the transition service
        $this->assertSame(1, $result->version);
    }

    #[Test]
    public function admin_can_revise_expired_quotation_to_draft(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_expired',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_EXPIRED,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_DRAFT,
            $this->admin
        );

        $this->assertSame('draft', $result->status);
        // Version incrementing is handled by QuotationController::update(), not the transition service
        $this->assertSame(1, $result->version);
    }

    #[Test]
    public function admin_can_revise_cancelled_quotation_to_draft(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_declined',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => QuotationTransitionService::STATUS_CANCELLED,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_DRAFT,
            $this->admin
        );

        $this->assertSame('draft', $result->status);
    }

    #[Test]
    public function cannot_accept_quotation_without_customer_actor(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_SENT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_ACCEPTED,
            $this->admin
        );
    }

    #[Test]
    public function cannot_send_quotation_from_non_draft_status(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_ACCEPTED,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_SENT,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_to_same_quotation_status(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_SENT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_SENT,
            $this->admin
        );
    }

    #[Test]
    public function audit_log_is_written_for_quotation_transition(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'pending',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_DRAFT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $this->service->transition(
            $quotation,
            QuotationTransitionService::STATUS_SENT,
            $this->admin
        );

        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'quotation_sent',
            'actor_type' => 'admin',
            'actor_id' => $this->admin->id,
        ]);
    }

    #[Test]
    public function can_transition_check_returns_false_for_invalid_quotation(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_accepted',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_ACCEPTED,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $this->assertFalse(
            $this->service->canTransition($quotation, QuotationTransitionService::STATUS_DECLINED, $this->customer)
        );
    }

    #[Test]
    public function can_transition_check_returns_true_for_valid_quotation(): void
    {
        $booking = Booking::factory()->create([
            'status' => 'quotation_sent',
            'user_id' => $this->customer->id,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $this->customer->id,
            'status' => Quotation::STATUS_SENT,
            'version' => 1,
            'total_payable' => 100.00,
        ]);

        $this->assertTrue(
            $this->service->canTransition($quotation, QuotationTransitionService::STATUS_ACCEPTED, $this->customer)
        );
    }
}

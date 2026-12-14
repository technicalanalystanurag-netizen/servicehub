<?php

namespace Tests\Feature;

use App\Models\Operator;
use App\Models\SettlementBatch;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BookingNotificationService;
use App\Services\SettlementTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SettlementTransitionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SettlementTransitionService $service;

    protected User $admin;

    protected Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new SettlementTransitionService(new AuditLogger, new BookingNotificationService);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = Operator::factory()->create([
            'is_approved' => true,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function valid_transition_not_eligible_to_pending_review(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_NOT_ELIGIBLE,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_PENDING_REVIEW,
            $this->admin
        );

        $this->assertSame('pending_review', $result->status);
    }

    #[Test]
    public function admin_can_approve_pending_review_settlement(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PENDING_REVIEW,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_APPROVED,
            $this->admin
        );

        $this->assertSame('approved', $result->status);
        $this->assertNotNull($result->approved_at);
        $this->assertSame($this->admin->id, $result->approved_by);
    }

    #[Test]
    public function admin_can_reverse_pending_review_settlement(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PENDING_REVIEW,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_REVERSED,
            $this->admin,
            reason: 'Duplicate calculation'
        );

        $this->assertSame('reversed', $result->status);
    }

    #[Test]
    public function approved_settlement_can_move_to_processing(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_APPROVED,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_PROCESSING,
            $this->admin
        );

        $this->assertSame('processing', $result->status);
    }

    #[Test]
    public function processing_settlement_can_be_paid(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PROCESSING,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_PAID,
            $this->admin,
            reason: 'Bank transfer completed',
            note: 'Reference: BANK-12345'
        );

        $this->assertSame('paid', $result->status);
        $this->assertNotNull($result->processed_at);
        $this->assertSame($this->admin->id, $result->processed_by);
    }

    #[Test]
    public function processing_settlement_can_fail(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PROCESSING,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_FAILED,
            $this->admin,
            reason: 'Bank account invalid'
        );

        $this->assertSame('failed', $result->status);
    }

    #[Test]
    public function failed_settlement_can_retry_to_processing(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_FAILED,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_PROCESSING,
            $this->admin
        );

        $this->assertSame('processing', $result->status);
    }

    #[Test]
    public function paid_settlement_can_be_reversed(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PAID,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_REVERSED,
            $this->admin,
            reason: 'Incorrect amount'
        );

        $this->assertSame('reversed', $result->status);
    }

    #[Test]
    public function reversed_settlement_can_be_resubmitted(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_REVERSED,
            'operator_payable' => 100.00,
        ]);

        $result = $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_PENDING_REVIEW,
            $this->admin
        );

        $this->assertSame('pending_review', $result->status);
    }

    #[Test]
    public function customer_cannot_approve_settlement(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PENDING_REVIEW,
            'operator_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_APPROVED,
            $customer
        );
    }

    #[Test]
    public function cannot_transition_to_same_settlement_status(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PAID,
            'operator_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_PAID,
            $this->admin
        );
    }

    #[Test]
    public function cannot_transition_paid_to_approved(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PAID,
            'operator_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_APPROVED,
            $this->admin
        );
    }

    #[Test]
    public function reversal_requires_reason(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PAID,
            'operator_payable' => 100.00,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_REVERSED,
            $this->admin,
            reason: null
        );
    }

    #[Test]
    public function audit_log_is_written_for_settlement_transition(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PENDING_REVIEW,
            'operator_payable' => 100.00,
        ]);

        $this->service->transition(
            $settlement,
            SettlementTransitionService::STATUS_APPROVED,
            $this->admin
        );

        $this->assertDatabaseHas('audit_logs', [
            'subject_type' => 'App\Models\SettlementBatch',
            'subject_id' => $settlement->id,
            'action' => 'settlement.transitioned',
        ]);
    }

    #[Test]
    public function can_create_settlement_detects_duplicate_pending(): void
    {
        SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PENDING_REVIEW,
        ]);

        $result = $this->service->canCreateSettlement($this->operator);

        $this->assertFalse($result['canCreate']);
        $this->assertNotEmpty($result['errors']);
    }

    #[Test]
    public function can_create_settlement_detects_no_eligible_bookings(): void
    {
        $result = $this->service->canCreateSettlement($this->operator);

        $this->assertFalse($result['canCreate']);
        $this->assertNotEmpty($result['errors']);
    }

    #[Test]
    public function can_transition_check_returns_false_for_invalid_settlement(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PAID,
            'operator_payable' => 100.00,
        ]);

        $this->assertFalse(
            $this->service->canTransition($settlement, SettlementTransitionService::STATUS_APPROVED, $this->admin)
        );
    }

    #[Test]
    public function can_transition_check_returns_true_for_valid_settlement(): void
    {
        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $this->operator->id,
            'status' => SettlementTransitionService::STATUS_PENDING_REVIEW,
            'operator_payable' => 100.00,
        ]);

        $this->assertTrue(
            $this->service->canTransition($settlement, SettlementTransitionService::STATUS_APPROVED, $this->admin)
        );
    }
}

<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Refund;
use App\Models\Service;
use App\Models\User;
use App\Services\CashfreeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The refund endpoints are a JSON API used by the customer and admin
 * dashboards. These tests pin that contract.
 */
class RefundControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    #[Test]
    public function customer_can_request_refund_for_paid_booking(): void
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'pending',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        $this->actingAs($this->customer)
            ->postJson("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('refunds', [
            'booking_id' => $booking->id,
            'reason' => 'customer_request',
            'status' => 'requested',
        ]);
    }

    #[Test]
    public function customer_cannot_refund_unpaid_booking(): void
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'total_amount' => 150.00,
        ]);

        $this->actingAs($this->customer)
            ->postJson("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ])
            ->assertStatus(409)
            ->assertJsonStructure(['error']);

        $this->assertDatabaseCount('refunds', 0);
    }

    #[Test]
    public function another_customer_cannot_refund_booking(): void
    {
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $booking = Booking::factory()->create([
            'user_id' => $otherCustomer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        $this->actingAs($this->customer)
            ->postJson("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ])
            ->assertForbidden();
    }

    #[Test]
    public function duplicate_refund_request_is_rejected(): void
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'requested',
            'refund_amount' => 150.00,
        ]);

        $this->actingAs($this->customer)
            ->postJson("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ])
            ->assertStatus(409)
            ->assertJsonStructure(['error']);

        $this->assertSame(1, Refund::where('booking_id', $booking->id)->count());
    }

    #[Test]
    public function admin_can_approve_refund(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'service_id' => $this->fixedPriceService(150.00)->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'requested',
            'refund_amount' => 100.00,
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/approve", [
                'notes' => 'Approved after review',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => 'approved',
        ]);
    }

    #[Test]
    public function manual_refund_without_gateway_evidence_requires_reconciliation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'approved',
            'refund_amount' => 100.00,
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/process")
            ->assertConflict()
            ->assertJsonFragment(['error' => 'Gateway evidence is required before a refund can be completed.']);

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => 'processing',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'reconciliation_required',
            'refund_status' => 'refund_processing',
        ]);
    }

    #[Test]
    public function admin_can_reconcile_a_processing_refund_from_gateway_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'service_id' => $this->fixedPriceService(150.00)->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'refund_status' => 'refund_processing',
            'cashfree_order_id' => 'TDP-ADMIN-RECOVER',
            'payment_id' => 'pay_admin_recover',
            'total_amount' => 150.00,
        ]);
        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'processing',
            'refund_amount' => 150.00,
            'cashfree_refund_id' => 'refund_'.$booking->id.'-1',
        ]);
        $refund->update(['cashfree_refund_id' => 'refund_'.$refund->id]);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('fetchRefundStatus')
            ->once()
            ->with('TDP-ADMIN-RECOVER', 'refund_'.$refund->id)
            ->andReturn([
                'refund_id' => 'refund_'.$refund->id,
                'cf_refund_id' => 'cf_refund_admin',
                'order_id' => 'TDP-ADMIN-RECOVER',
                'payment_id' => 'pay_admin_recover',
                'refund_amount' => 150.00,
                'refund_currency' => 'INR',
                'refund_status' => 'SUCCESS',
                'status_description' => 'Refund completed',
            ]);
        $this->app->instance(CashfreeService::class, $cashfree);

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/reconcile")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => 'refunded',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'refunded',
        ]);
    }

    #[Test]
    public function customer_cannot_reconcile_a_processing_refund(): void
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'cashfree_order_id' => 'TDP-CUSTOMER-RECOVER',
            'payment_id' => 'pay_customer_recover',
            'total_amount' => 150.00,
        ]);
        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'processing',
            'refund_amount' => 150.00,
            'cashfree_refund_id' => 'refund_'.$booking->id.'-1',
        ]);

        $this->actingAs($this->customer)
            ->patchJson("/admin/refunds/{$refund->id}/reconcile")
            ->assertForbidden();
    }

    #[Test]
    public function admin_can_reject_refund(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'requested',
            'refund_amount' => 100.00,
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/reject", [
                'notes' => 'Insufficient documentation',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => 'rejected',
        ]);
    }

    #[Test]
    public function customer_cannot_approve_or_reject_refund(): void
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'requested',
            'refund_amount' => 100.00,
        ]);

        $this->actingAs($this->customer)
            ->patchJson("/admin/refunds/{$refund->id}/approve")
            ->assertForbidden();

        $this->actingAs($this->customer)
            ->patchJson("/admin/refunds/{$refund->id}/reject", [
                'notes' => 'Reject',
            ])
            ->assertForbidden();
    }

    #[Test]
    public function customer_can_view_their_refunds(): void
    {
        $booking1 = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 100.00,
        ]);

        $booking2 = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 200.00,
        ]);

        Refund::factory()->create([
            'booking_id' => $booking1->id,
            'refund_amount' => 50.00,
            'status' => 'approved',
        ]);

        Refund::factory()->create([
            'booking_id' => $booking2->id,
            'refund_amount' => 100.00,
            'status' => 'requested',
        ]);

        $this->actingAs($this->customer)
            ->getJson('/refunds')
            ->assertOk()
            ->assertJsonCount(2, 'refunds');
    }

    #[Test]
    public function admin_refund_stats_use_the_current_refund_status_vocabulary(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([
            ['status' => 'requested', 'amount' => 25.00],
            ['status' => 'under_review', 'amount' => 35.00],
            ['status' => 'processing', 'amount' => 40.00],
            ['status' => 'refunded', 'amount' => 50.00],
            ['status' => 'partially_refunded', 'amount' => 10.00],
        ] as $refund) {
            Refund::factory()->create([
                'status' => $refund['status'],
                'refund_amount' => $refund['amount'],
            ]);
        }

        $this->actingAs($admin)
            ->getJson('/admin/refunds/stats')
            ->assertOk()
            ->assertJsonPath('stats.total_requests', 5)
            ->assertJsonPath('stats.pending', 2)
            ->assertJsonPath('stats.completed', 2)
            ->assertJsonPath('stats.total_amount', 60)
            ->assertJsonPath('stats.pending_amount', 100);
    }

    #[Test]
    public function processing_endpoint_reports_a_pending_gateway_refund_as_accepted_but_not_successful(): void
    {
        [$admin, $refund] = $this->approvedRefundWithGatewayStatus('PENDING');

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/process")
            ->assertStatus(202)
            ->assertJsonPath('success', false)
            ->assertJsonPath('refund.status', 'processing');
    }

    #[Test]
    public function processing_endpoint_reports_a_failed_gateway_refund_as_a_conflict(): void
    {
        [$admin, $refund] = $this->approvedRefundWithGatewayStatus('REJECTED');

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/process")
            ->assertConflict()
            ->assertJsonPath('success', false)
            ->assertJsonPath('refund.status', 'failed');
    }

    #[Test]
    public function processing_endpoint_reports_only_a_verified_terminal_refund_as_successful(): void
    {
        [$admin, $refund] = $this->approvedRefundWithGatewayStatus('SUCCESS');

        $this->actingAs($admin)
            ->patchJson("/admin/refunds/{$refund->id}/process")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('refund.status', 'refunded');
    }

    /**
     * Catalogue pricing is authoritative for a booking, so refund and
     * settlement fixtures must use a deterministic published charge instead of
     * the random factory price.
     */
    private function fixedPriceService(float $charge): Service
    {
        return Service::factory()->create([
            'price' => $charge,
            'cafe_service_charge' => $charge,
            'tax_amount' => null,
            'government_fee' => null,
        ]);
    }

    /**
     * @return array{0: User, 1: Refund}
     */
    private function approvedRefundWithGatewayStatus(string $gatewayStatus): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'service_id' => $this->fixedPriceService(150.00)->id,
            'status' => 'pending',
            'payment_status' => 'paid',
            'cashfree_order_id' => 'TDP-REFUND-'.strtoupper($gatewayStatus),
            'payment_id' => 'pay_refund_'.strtolower($gatewayStatus),
            'quotation_snapshot' => json_encode([
                'government_fee' => 0.00,
                'cafe_service_charge' => 150.00,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => 150.00,
                'currency' => 'INR',
            ]),
            'total_amount' => 150.00,
        ]);
        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'approved',
            'refund_amount' => 150.00,
        ]);

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createRefund')
            ->once()
            ->andReturn([
                'refund_id' => 'refund_'.$refund->id,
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
}

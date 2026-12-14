<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'status' => 'completed',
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
    public function admin_can_process_an_approved_refund(): void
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
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => 'refunded',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'refund_status' => 'refunded',
        ]);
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
}

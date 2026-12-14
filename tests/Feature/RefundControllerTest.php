<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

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

        $response = $this->actingAs($this->customer)
            ->post("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ]);

        $response->assertSessionHas('success');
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

        $response = $this->actingAs($this->customer)
            ->post("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ]);

        $response->assertSessionHasErrors();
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

        $response = $this->actingAs($this->customer)
            ->post("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ]);

        $response->assertForbidden();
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

        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'pending',
            'refund_amount' => 150.00,
        ]);

        $response = $this->actingAs($this->customer)
            ->post("/bookings/{$booking->id}/refund", [
                'reason' => 'customer_request',
                'notes' => 'Changed my mind',
            ]);

        $response->assertSessionHasErrors();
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

        $response = $this->actingAs($admin)
            ->patch("/admin/refunds/{$refund->id}/approve", [
                'notes' => 'Approved after review',
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('refunds', [
            'id' => $refund->id,
            'status' => 'approved',
            'approved_by' => $admin->id,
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

        $response = $this->actingAs($admin)
            ->patch("/admin/refunds/{$refund->id}/reject", [
                'notes' => 'Insufficient documentation',
            ]);

        $response->assertSessionHas('success');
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

        $response = $this->actingAs($this->customer)
            ->patch("/admin/refunds/{$refund->id}/approve");

        $response->assertForbidden();

        $response = $this->actingAs($this->customer)
            ->patch("/admin/refunds/{$refund->id}/reject", [
                'notes' => 'Reject',
            ]);

        $response->assertForbidden();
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
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->customer)
            ->get('/refunds');

        $response->assertOk();
        $this->assertCount(2, $response->viewData('refunds'));
    }
}

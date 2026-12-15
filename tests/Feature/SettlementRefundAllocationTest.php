<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\Refund;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SettlementRefundAllocationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function partial_refund_is_allocated_pro_rata_across_cafe_charge_and_tax(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking($operator, 100.00, 18.00);

        $this->completedRefund($booking, 50.00);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('success');

        // Refundable basis is cafe 100.00 + tax 18.00 = 118.00 (government fee
        // excluded). The 50.00 refund splits pro-rata into 42.37 cafe and
        // 7.63 tax, leaving 57.63 cafe and 10.37 tax.
        $this->assertDatabaseHas('settlement_items', [
            'booking_id' => $booking->id,
            'cafe_service_charge' => 57.63,
            'operator_earning' => 46.10,
            'company_share' => 11.53,
        ]);

        $this->assertDatabaseHas('settlement_batches', [
            'operator_id' => $operator->id,
            'gross_service_revenue' => 57.63,
            'operator_payable' => 46.10,
            'company_share' => 11.53,
            'tax_liability' => 10.37,
            'net_collection' => 57.63,
        ]);
    }

    #[Test]
    public function refund_rounding_never_leaves_a_paise_outside_the_refundable_basis(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking($operator, 100.00, 18.00);

        $this->completedRefund($booking, 49.99);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('success');

        // 49.99 splits into 42.36 cafe and 7.63 tax, so 57.64 + 10.37 = 68.01
        // is exactly 118.00 - 49.99.
        $this->assertDatabaseHas('settlement_items', [
            'booking_id' => $booking->id,
            'cafe_service_charge' => 57.64,
            'operator_earning' => 46.11,
            'company_share' => 11.53,
        ]);

        $this->assertDatabaseHas('settlement_batches', [
            'operator_id' => $operator->id,
            'gross_service_revenue' => 57.64,
            'operator_payable' => 46.11,
            'company_share' => 11.53,
            'tax_liability' => 10.37,
        ]);
    }

    #[Test]
    public function fully_refunded_booking_is_not_settled(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking($operator, 100.00, 18.00);

        $this->completedRefund($booking, 118.00);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('settlement_batches', 0);
        $this->assertDatabaseCount('settlement_items', 0);
    }

    #[Test]
    public function government_fee_is_never_settled_as_cafe_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking($operator, 100.00, 18.00, governmentFee: 50.00);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('settlement_batches', [
            'operator_id' => $operator->id,
            'gross_service_revenue' => 100.00,
            'operator_payable' => 80.00,
            'company_share' => 20.00,
            'tax_liability' => 18.00,
            'net_collection' => 100.00,
        ]);
        $this->assertDatabaseMissing('settlement_items', [
            'booking_id' => $booking->id,
            'cafe_service_charge' => 150.00,
        ]);
    }

    #[Test]
    public function legacy_booking_without_accepted_snapshot_is_excluded_with_a_visible_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->legacyBookingWithoutSnapshot($operator, 150.00);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('settlement_batches', 0);
        $this->assertDatabaseCount('settlement_items', 0);

        $message = (string) session('error');
        $this->assertStringContainsString($booking->tracking_code, $message);
        $this->assertStringContainsString('snapshot', $message);
    }

    #[Test]
    public function legacy_booking_total_amount_is_never_used_as_cafe_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->legacyBookingWithoutSnapshot($operator, 150.00);

        $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('settlement_items', [
            'booking_id' => $booking->id,
        ]);
        $this->assertDatabaseMissing('settlement_batches', [
            'operator_id' => $operator->id,
            'gross_service_revenue' => 150.00,
        ]);
    }

    #[Test]
    public function refunded_booking_is_not_settled(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking($operator, 100.00, 18.00);
        $booking->update(['payment_status' => 'refunded']);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('settlement_batches', 0);
        $this->assertDatabaseCount('settlement_items', 0);
    }

    #[Test]
    public function reconciliation_required_booking_is_not_settled(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking($operator, 100.00, 18.00);
        $booking->update(['payment_status' => 'reconciliation_required']);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('settlement_batches', 0);
        $this->assertDatabaseCount('settlement_items', 0);
    }

    private function completedPaidBooking(
        Operator $operator,
        float $cafeCharge,
        float $tax,
        string $earningRule = 'percentage_of_cafe_charge',
        float $earningValue = 80.00,
        float $governmentFee = 0.00,
    ): Booking {
        $customer = User::factory()->create(['role' => 'customer']);
        $service = Service::factory()->create([
            'pricing_type' => 'fixed',
            'cafe_service_charge' => $cafeCharge,
            'government_fee' => $governmentFee,
            'tax_treatment_type' => 'not_applicable',
            'tax_rate' => 0.00,
            'discount_eligible' => false,
            'operator_earning_rule' => $earningRule,
            'operator_earning_value' => $earningValue,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => round($cafeCharge + $tax + $governmentFee, 2),
            'quotation_snapshot' => json_encode([
                'reference_number' => 'Q-SETTLEMENT-'.$this->bookingNumber(),
                'government_fee' => $governmentFee,
                'cafe_service_charge' => $cafeCharge,
                'additional_charges' => 0.00,
                'tax_amount' => $tax,
                'discount_amount' => 0.00,
                'total_payable' => round($cafeCharge + $tax + $governmentFee, 2),
                'currency' => 'INR',
                'operator_earning_rule' => $earningRule,
                'operator_earning_value' => $earningValue,
                'accepted_at' => now()->subMinute()->toIso8601String(),
            ]),
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'completed',
        ]);

        return $booking;
    }

    private function legacyBookingWithoutSnapshot(Operator $operator, float $totalAmount): Booking
    {
        $customer = User::factory()->create(['role' => 'customer']);
        // A legacy booking: its service still carries live pricing, but the
        // booking was never frozen against an accepted pricing snapshot.
        $service = Service::factory()->create([
            'pricing_type' => 'manual_quote',
            'request_mode' => 'manual_quote',
            'cafe_service_charge' => 100.00,
            'government_fee' => 50.00,
            'operator_earning_rule' => 'percentage_of_cafe_charge',
            'operator_earning_value' => 80.00,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => $totalAmount,
            'quotation_snapshot' => null,
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'completed',
        ]);

        return $booking;
    }

    private function completedRefund(Booking $booking, float $amount): Refund
    {
        $refund = Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'partially_refunded',
            'refund_amount' => $amount,
            'cashfree_refund_id' => 'refund_settlement_'.$booking->id.'_'.fake()->unique()->numerify('####'),
        ]);

        $booking->update([
            'payment_status' => 'partially_refunded',
            'refund_status' => 'partially_refunded',
        ]);

        return $refund;
    }

    private function bookingNumber(): string
    {
        return (string) fake()->unique()->numerify('####');
    }
}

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

class SettlementFinancialIntegrityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function partial_refund_reduces_operator_settlement_instead_of_stranding_remaining_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking(
            $operator,
            $this->serviceWithEarning('percentage_of_cafe_charge', 80.00),
            100.00
        );

        Refund::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'partially_refunded',
            'refund_amount' => 40.00,
            'cashfree_refund_id' => 'refund_settlement_partial',
        ]);
        $booking->update([
            'payment_status' => 'partially_refunded',
            'refund_status' => 'partially_refunded',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('settlement_batches', [
            'operator_id' => $operator->id,
            'gross_service_revenue' => 60.00,
            'operator_payable' => 48.00,
            'company_share' => 12.00,
            'status' => 'pending_review',
        ]);
        $this->assertDatabaseHas('settlement_items', [
            'booking_id' => $booking->id,
            'cafe_service_charge' => 60.00,
            'operator_earning' => 48.00,
            'company_share' => 12.00,
        ]);
    }

    #[Test]
    public function settlement_uses_each_services_operator_earning_rule(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();

        $fixedBooking = $this->completedPaidBooking(
            $operator,
            $this->serviceWithEarning('fixed_amount', 50.00),
            100.00
        );
        $percentageBooking = $this->completedPaidBooking(
            $operator,
            $this->serviceWithEarning('percentage_of_cafe_charge', 25.00),
            200.00
        );

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('settlement_items', [
            'booking_id' => $fixedBooking->id,
            'cafe_service_charge' => 100.00,
            'operator_earning' => 50.00,
            'company_share' => 50.00,
            'commission_basis' => 'fixed_amount',
            'commission_value' => 50.00,
        ]);
        $this->assertDatabaseHas('settlement_items', [
            'booking_id' => $percentageBooking->id,
            'cafe_service_charge' => 200.00,
            'operator_earning' => 50.00,
            'company_share' => 150.00,
            'commission_basis' => 'percentage_of_cafe_charge',
            'commission_value' => 25.00,
        ]);
    }

    #[Test]
    public function settlement_keeps_tax_separate_from_digital_cafe_service_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking(
            $operator,
            $this->serviceWithEarning('percentage_of_cafe_charge', 80.00),
            100.00
        );
        $booking->update([
            'total_amount' => 118.00,
            'quotation_snapshot' => json_encode([
                'reference_number' => 'Q-SETTLEMENT-'.$this->bookingNumber(),
                'government_fee' => 0.00,
                'cafe_service_charge' => 100.00,
                'additional_charges' => 0.00,
                'tax_amount' => 18.00,
                'discount_amount' => 0.00,
                'total_payable' => 118.00,
                'currency' => 'INR',
                'operator_earning_rule' => 'percentage_of_cafe_charge',
                'operator_earning_value' => 80.00,
                'accepted_at' => now()->subMinute()->toIso8601String(),
            ]),
        ]);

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
    }

    #[Test]
    public function booking_with_incomplete_pricing_snapshot_is_excluded_from_the_batch(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        $booking = $this->completedPaidBooking(
            $operator,
            $this->serviceWithEarning('percentage_of_cafe_charge', 80.00),
            100.00
        );

        // The accepted snapshot lost its operator earning rule/value, so the
        // booking can no longer be priced without re-reading live catalogue
        // data.
        $booking->update([
            'quotation_snapshot' => json_encode([
                'reference_number' => 'Q-SETTLEMENT-'.$this->bookingNumber(),
                'government_fee' => 0.00,
                'cafe_service_charge' => 100.00,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => 100.00,
                'currency' => 'INR',
                'accepted_at' => now()->subMinute()->toIso8601String(),
            ]),
        ]);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('settlement_batches', 0);
        $this->assertDatabaseCount('settlement_items', 0);

        $message = (string) session('error');
        $this->assertStringContainsString($booking->tracking_code, $message);
        $this->assertStringContainsString('operator earning', $message);
    }

    #[Test]
    public function settlement_never_falls_back_to_booking_total_amount_for_legacy_bookings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create();
        // A legacy booking: the service still carries live pricing, but the
        // booking was never frozen against an accepted pricing snapshot.
        $service = $this->serviceWithEarning('percentage_of_cafe_charge', 80.00, [
            'pricing_type' => 'manual_quote',
            'request_mode' => 'manual_quote',
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            // Legacy booking: the total includes the government fee and there
            // is no accepted snapshot to price the settlement from.
            'total_amount' => 150.00,
            'quotation_snapshot' => null,
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.settlements.calculate'), [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('settlement_batches', 0);
        $this->assertDatabaseCount('settlement_items', 0);
        $this->assertDatabaseMissing('settlement_batches', [
            'operator_id' => $operator->id,
            'gross_service_revenue' => 150.00,
        ]);
    }

    private function serviceWithEarning(string $rule, float $value, array $overrides = []): Service
    {
        return Service::factory()->create(array_merge([
            'pricing_type' => 'fixed',
            'cafe_service_charge' => 100.00,
            'government_fee' => 0.00,
            'tax_treatment_type' => 'not_applicable',
            'tax_rate' => 0.00,
            'discount_eligible' => false,
            'operator_earning_rule' => $rule,
            'operator_earning_value' => $value,
        ], $overrides));
    }

    private function completedPaidBooking(Operator $operator, Service $service, float $cafeCharge): Booking
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => $cafeCharge,
            'quotation_snapshot' => json_encode([
                'reference_number' => 'Q-SETTLEMENT-'.$this->bookingNumber(),
                'government_fee' => 0.00,
                'cafe_service_charge' => $cafeCharge,
                'additional_charges' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'total_payable' => $cafeCharge,
                'currency' => 'INR',
                'operator_earning_rule' => (string) $service->operator_earning_rule,
                'operator_earning_value' => (float) $service->operator_earning_value,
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

    private function bookingNumber(): string
    {
        return (string) fake()->unique()->numerify('####');
    }
}

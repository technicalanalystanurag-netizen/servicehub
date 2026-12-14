<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BusinessLedgerEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BusinessLedgerEntryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->booking = Booking::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);
    }

    #[Test]
    public function customer_payment_ledger_entry_is_created(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_CUSTOMER_PAYMENT,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 150.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Customer payment for booking',
            'recorded_at' => now(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_CUSTOMER_PAYMENT,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 150.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
        ]);
    }

    #[Test]
    public function government_fee_ledger_entry_is_created(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_GOV_FEE_COLLECTED,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 50.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Government fee collected',
            'recorded_at' => now(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_GOV_FEE_COLLECTED,
            'booking_id' => $this->booking->id,
            'amount' => 50.00,
        ]);
    }

    #[Test]
    public function cafe_revenue_ledger_entry_is_created(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_CAFE_REVENUE,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 100.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Digital Cafe service revenue',
            'recorded_at' => now(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_CAFE_REVENUE,
            'booking_id' => $this->booking->id,
            'amount' => 100.00,
        ]);
    }

    #[Test]
    public function tax_liability_ledger_entry_is_created(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_TAX_LIABILITY,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 18.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Tax liability',
            'recorded_at' => now(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_TAX_LIABILITY,
            'booking_id' => $this->booking->id,
            'amount' => 18.00,
        ]);
    }

    #[Test]
    public function operator_payable_ledger_entry_is_created(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_OPERATOR_PAYABLE,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 80.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Operator payable',
            'recorded_at' => now(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_OPERATOR_PAYABLE,
            'booking_id' => $this->booking->id,
            'amount' => 80.00,
        ]);
    }

    #[Test]
    public function settlement_payment_ledger_entry_is_created(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_SETTLEMENT_PAID,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 80.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
            'description' => 'Settlement paid to operator',
            'recorded_at' => now(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_SETTLEMENT_PAID,
            'booking_id' => $this->booking->id,
            'amount' => 80.00,
            'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
        ]);
    }

    #[Test]
    public function reversal_ledger_entry_is_created(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 80.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Settlement reversal',
            'recorded_at' => now(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'booking_id' => $this->booking->id,
            'amount' => 80.00,
        ]);
    }

    #[Test]
    public function ledger_entry_has_proper_relationships(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_CUSTOMER_PAYMENT,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 150.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Customer payment',
            'recorded_at' => now(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->assertSame($this->booking->id, $ledgerEntry->booking->id);
        $this->assertSame($this->customer->id, $ledgerEntry->customer->id);
        $this->assertSame($this->admin->id, $ledgerEntry->recorder->id);
    }

    #[Test]
    public function ledger_entry_records_timestamp(): void
    {
        $ledgerEntry = BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_CUSTOMER_PAYMENT,
            'booking_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'amount' => 150.00,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Test entry',
            'recorded_at' => now(),
        ]);

        $this->assertNotNull($ledgerEntry->recorded_at);
        $this->assertTrue($ledgerEntry->recorded_at->lte(now()->addMinute()));
    }
}

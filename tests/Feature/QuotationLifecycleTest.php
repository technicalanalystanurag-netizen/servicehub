<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BusinessLedgerEntry;
use App\Models\PaymentTransaction;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\User;
use App\Services\CashfreeService;
use Cashfree\PGWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QuotationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    }

    private function makeBooking(User $customer): Booking
    {
        // Manual-quotation services do not get the automatic accepted quotation
        // that fixed-price bookings receive, so the admin quotation flow is
        // exercised end to end here.
        $service = Service::factory()->create([
            'pricing_type' => 'manual_quote',
            'request_mode' => 'manual_quote',
            // The quotation path rejects discounts on services that are not
            // discount-eligible; this fixture exercises the discounted path.
            'discount_eligible' => true,
        ]);

        return Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'customer_email' => $customer->email,
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'total_amount' => 0,
        ]);
    }

    private function createQuotation(User $admin, Booking $booking, array $overrides = []): Quotation
    {
        $this->actingAs($admin)->post(route('admin.quotations.store', $booking), array_merge([
            'service_description' => 'PAN correction assistance',
            'government_fee' => 107.00,
            'cafe_service_charge' => 200.00,
            'additional_charges' => 50.00,
            'tax_amount' => 45.00,
            'discount_amount' => 32.00,
            'valid_until' => now()->addDays(7)->format('Y-m-d'),
        ], $overrides))->assertRedirect();

        return Quotation::where('booking_id', $booking->id)->latest('version')->firstOrFail();
    }

    #[Test]
    public function admin_can_create_a_draft_quotation_with_separated_components(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);

        $quotation = $this->createQuotation($admin, $booking);

        $this->assertSame(Quotation::STATUS_DRAFT, $quotation->status);
        $this->assertSame(1, $quotation->version);
        // 107 + 200 + 50 + 45 - 32 = 370
        $this->assertSame('370.00', $quotation->total_payable);
        $this->assertSame('107.00', $quotation->government_fee);

        $govtItem = $quotation->items()->where('type', Quotation::TYPE_GOV_FEE)->first();
        $this->assertNotNull($govtItem);
        $this->assertFalse((bool) $govtItem->is_revenue);

        $cafeItem = $quotation->items()->where('type', Quotation::TYPE_CAFE_CHARGE)->first();
        $this->assertNotNull($cafeItem);
        $this->assertTrue((bool) $cafeItem->is_revenue);
    }

    #[Test]
    public function non_admin_cannot_create_a_quotation(): void
    {
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);

        $this->actingAs($customer)
            ->post(route('admin.quotations.store', $booking), [
                'service_description' => 'Attempt',
                'government_fee' => 0,
                'cafe_service_charge' => 100,
                'valid_until' => now()->addDays(3)->format('Y-m-d'),
            ])
            ->assertForbidden();

        $this->assertSame(0, Quotation::count());
    }

    #[Test]
    public function admin_sends_draft_to_customer_and_customer_can_view_it(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);
        $quotation = $this->createQuotation($admin, $booking);

        $this->actingAs($admin)
            ->post(route('admin.quotations.send', $quotation))
            ->assertRedirect();

        $quotation->refresh();
        $this->assertSame(Quotation::STATUS_SENT, $quotation->status);
        $this->assertNotNull($quotation->sent_at);

        $this->actingAs($customer)
            ->get(route('bookings.quotation.show', $booking))
            ->assertOk()
            ->assertSee($quotation->reference_number)
            ->assertSee('Accept Quotation')
            ->assertSee('₹370.00');
    }

    #[Test]
    public function customer_acceptance_locks_snapshot_and_is_idempotent(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);
        $quotation = $this->createQuotation($admin, $booking);
        $this->actingAs($admin)->post(route('admin.quotations.send', $quotation));

        $this->actingAs($customer)
            ->post(route('bookings.quotation.accept', $booking))
            ->assertSessionHas('success');

        $quotation->refresh();
        $booking->refresh();

        $this->assertSame(Quotation::STATUS_ACCEPTED, $quotation->status);
        $this->assertNotNull($quotation->accepted_at);
        $this->assertSame($quotation->id, (int) $booking->quotation_id);
        $this->assertSame('370.00', $booking->total_amount);

        $snapshot = json_decode((string) $booking->quotation_snapshot, true);
        $this->assertSame('107.00', $snapshot['government_fee']);
        $this->assertSame('370.00', $snapshot['total_payable']);

        // Repeated acceptance is safe and does not duplicate the snapshot.
        $this->actingAs($customer)
            ->post(route('bookings.quotation.accept', $booking))
            ->assertSessionHas('info');

        $this->assertSame(1, Quotation::where('booking_id', $booking->id)->where('status', Quotation::STATUS_ACCEPTED)->count());
    }

    #[Test]
    public function another_customer_cannot_view_or_accept_the_quotation(): void
    {
        $admin = $this->admin();
        $owner = $this->customer();
        $other = $this->customer();
        $booking = $this->makeBooking($owner);
        $quotation = $this->createQuotation($admin, $booking);
        $this->actingAs($admin)->post(route('admin.quotations.send', $quotation));

        $this->actingAs($other)->get(route('bookings.quotation.show', $booking))->assertForbidden();
        $this->actingAs($other)->post(route('bookings.quotation.accept', $booking))->assertForbidden();
        $this->assertSame(Quotation::STATUS_SENT, $quotation->refresh()->status);
    }

    #[Test]
    public function declined_quotation_cannot_be_accepted(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);
        $quotation = $this->createQuotation($admin, $booking);
        $this->actingAs($admin)->post(route('admin.quotations.send', $quotation));

        $this->actingAs($customer)
            ->post(route('bookings.quotation.decline', $booking))
            ->assertSessionHas('success');

        $this->assertSame(Quotation::STATUS_DECLINED, $quotation->refresh()->status);

        $this->actingAs($customer)
            ->post(route('bookings.quotation.accept', $booking))
            ->assertSessionHas('error');

        $this->assertSame(Quotation::STATUS_DECLINED, $quotation->refresh()->status);
    }

    #[Test]
    public function expired_quotation_cannot_be_accepted(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);
        $quotation = $this->createQuotation($admin, $booking);
        $this->actingAs($admin)->post(route('admin.quotations.send', $quotation));

        $quotation->forceFill(['valid_until' => now()->subDay()->toDateString()])->save();

        $this->actingAs($customer)
            ->post(route('bookings.quotation.accept', $booking))
            ->assertSessionHas('error');

        $this->assertSame(Quotation::STATUS_SENT, $quotation->refresh()->status);
        $this->assertNull($booking->refresh()->quotation_id);
    }

    #[Test]
    public function revision_creates_a_new_version_and_preserves_the_old_one(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);
        $v1 = $this->createQuotation($admin, $booking);
        $this->actingAs($admin)->post(route('admin.quotations.send', $v1));

        $this->actingAs($admin)
            ->put(route('admin.quotations.update', $v1), [
                'service_description' => 'PAN correction assistance (revised)',
                'government_fee' => 107.00,
                'cafe_service_charge' => 250.00,
                'additional_charges' => 50.00,
                'tax_amount' => 45.00,
                'discount_amount' => 0,
                'valid_until' => now()->addDays(10)->format('Y-m-d'),
            ])
            ->assertRedirect();

        $v1->refresh();
        $v2 = Quotation::where('booking_id', $booking->id)->where('version', 2)->firstOrFail();

        $this->assertSame(Quotation::STATUS_REVISED, $v1->status);
        $this->assertSame('370.00', $v1->total_payable, 'Old version values must not change.');
        $this->assertSame(Quotation::STATUS_DRAFT, $v2->status);
        $this->assertSame($v1->id, $v2->revised_from);
        $this->assertSame('452.00', $v2->total_payable);
    }

    #[Test]
    public function accepted_quotation_cannot_be_revised_in_place(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);
        $quotation = $this->createQuotation($admin, $booking);
        $this->actingAs($admin)->post(route('admin.quotations.send', $quotation));
        $this->actingAs($customer)->post(route('bookings.quotation.accept', $booking));

        $this->actingAs($admin)
            ->put(route('admin.quotations.update', $quotation), [
                'cafe_service_charge' => 999.00,
            ])
            ->assertSessionHas('error');

        $this->assertSame('200.00', $quotation->refresh()->cafe_service_charge);
        $this->assertSame(1, Quotation::where('booking_id', $booking->id)->count());
    }

    #[Test]
    public function payment_cannot_start_without_an_accepted_quotation(): void
    {
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.initiate', $booking))
            ->assertStatus(400);

        $this->assertSame(0, PaymentTransaction::count());
    }

    #[Test]
    public function payment_order_is_linked_to_the_accepted_quotation_amount(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);
        $quotation = $this->createQuotation($admin, $booking);
        $this->actingAs($admin)->post(route('admin.quotations.send', $quotation));
        $this->actingAs($customer)->post(route('bookings.quotation.accept', $booking));

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createOrder')->once()->andReturn([
            'cf_order_id' => 'cf_order_quote_1',
            'payment_session_id' => 'session_quote_1',
        ]);
        $cashfree->shouldReceive('initiatePayment')->once()->andReturn([
            'payment_link' => 'https://sandbox.cashfree.test/pay/1',
        ]);
        $this->app->instance(CashfreeService::class, $cashfree);

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.initiate', $booking))
            ->assertOk()
            ->assertJsonPath('cf_order_id', 'cf_order_quote_1');

        $txn = PaymentTransaction::firstOrFail();
        $this->assertSame($quotation->id, (int) $txn->quotation_id);
        $this->assertSame('370.00', $txn->amount);
        $this->assertSame(PaymentTransaction::STATUS_PENDING, $txn->status);
        $this->assertSame('cf_order_quote_1', $booking->refresh()->cashfree_order_id);
        $this->assertSame('pending', $booking->payment_status);

        // The workflow status must not receive a gateway value.
        $this->assertSame('quotation_accepted', $booking->status);
    }

    #[Test]
    public function verified_payment_records_separate_ledger_components(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $booking = $this->makeBooking($customer);
        $quotation = $this->createQuotation($admin, $booking);
        $this->actingAs($admin)->post(route('admin.quotations.send', $quotation));
        $this->actingAs($customer)->post(route('bookings.quotation.accept', $booking));

        $booking->update(['cashfree_order_id' => 'cf_order_ledger']);

        PaymentTransaction::create([
            'booking_id' => $booking->id,
            'quotation_id' => $quotation->id,
            'customer_id' => $customer->id,
            'gateway_order_id' => 'cf_order_ledger',
            'amount' => 370.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
            'idempotency_key' => 'idem-quote-ledger',
        ]);

        class_exists('Cashfree\Cashfree');
        $payload = [
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => [
                    'order_id' => 'cf_order_ledger',
                    'order_amount' => 370.00,
                    'order_currency' => 'INR',
                ],
                'payment' => [
                    'cf_payment_id' => 'cf_pay_ledger',
                    'payment_amount' => 370.00,
                    'payment_currency' => 'INR',
                ],
            ],
        ];
        $event = new PGWebhookEvent($payload['type'], json_encode($payload), json_decode(json_encode($payload)));

        $cashfree = Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('verifyWebhookSignature')->andReturn($event);
        $this->app->instance(CashfreeService::class, $cashfree);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertOk();

        $this->assertSame('paid', $booking->refresh()->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_SUCCESS, PaymentTransaction::firstOrFail()->status);

        $govt = BusinessLedgerEntry::where('entry_type', BusinessLedgerEntry::TYPE_GOV_FEE_COLLECTED)->firstOrFail();
        $cafe = BusinessLedgerEntry::where('entry_type', BusinessLedgerEntry::TYPE_CAFE_REVENUE)->firstOrFail();
        $tax = BusinessLedgerEntry::where('entry_type', BusinessLedgerEntry::TYPE_TAX_LIABILITY)->firstOrFail();
        $customerPayment = BusinessLedgerEntry::where('entry_type', BusinessLedgerEntry::TYPE_CUSTOMER_PAYMENT)->firstOrFail();

        $this->assertSame('107.00', $govt->amount);
        $this->assertSame('200.00', $cafe->amount);
        $this->assertSame('45.00', $tax->amount);
        $this->assertSame('370.00', $customerPayment->amount);
        $this->assertSame(1, BusinessLedgerEntry::where('entry_type', BusinessLedgerEntry::TYPE_CUSTOMER_PAYMENT)->count());
    }
}

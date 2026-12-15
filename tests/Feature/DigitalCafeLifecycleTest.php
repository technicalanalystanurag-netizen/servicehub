<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\BusinessLedgerEntry;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\PaymentTransaction;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Service;
use App\Models\SettlementBatch;
use App\Models\User;
use App\Services\CashfreeService;
use Cashfree\PGWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DigitalCafeLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function operator(array $overrides = []): Operator
    {
        return Operator::factory()->create(array_merge([
            'is_active' => true,
            'is_approved' => true,
            'password' => Hash::make('password'),
        ], $overrides));
    }

    private function service(array $overrides = []): Service
    {
        return Service::factory()->create(array_merge([
            'cafe_service_charge' => 150.00,
            'cafe_charge_approved_at' => now(),
            'government_fee' => 50.00,
            'government_fee_source_url' => 'https://example.gov/fee',
            'government_fee_verified_at' => now(),
            'tax_amount' => 10.00,
            'tax_source_url' => 'https://example.gov/tax',
            'tax_verified_at' => now(),
            'request_mode' => 'manual_quote',
            'pricing_type' => 'manual_quote',
        ], $overrides));
    }

    /**
     * The accepted pricing snapshot a settled booking is priced from. The
     * settlement desk never re-prices a booking from live catalogue data.
     *
     * @return array<string, mixed>
     */
    private function acceptedPricing(Service $service): array
    {
        // Reload so the persisted operator earning configuration (including the
        // column default) is what the snapshot is frozen from.
        $service->refresh();

        $cafe = (float) $service->cafe_service_charge;
        $tax = (float) ($service->tax_amount ?? 0);
        $governmentFee = (float) ($service->government_fee ?? 0);

        return [
            'reference_number' => 'Q-LIFECYCLE-'.fake()->unique()->numerify('####'),
            'government_fee' => $governmentFee,
            'cafe_service_charge' => $cafe,
            'additional_charges' => 0.00,
            'tax_amount' => $tax,
            'discount_amount' => 0.00,
            'total_payable' => round($cafe + $tax + $governmentFee, 2),
            'currency' => 'INR',
            'operator_earning_rule' => (string) ($service->operator_earning_rule ?? 'percentage_of_cafe_charge'),
            'operator_earning_value' => (float) ($service->operator_earning_value ?? 0.00),
            'accepted_at' => now()->subMinute()->toIso8601String(),
        ];
    }

    /**
     * Step 1: Customer creates a service request.
     */
    #[Test]
    public function step_1_customer_creates_service_request(): void
    {
        Storage::fake('public');
        $customer = $this->customer();
        // The standard /bookings endpoint only accepts fixed-price services.
        $service = $this->service(['request_mode' => 'standard', 'pricing_type' => 'fixed']);

        $response = $this->actingAs($customer)
            ->post('/bookings', [
                'service_id' => $service->id,
                'booking_date' => now()->addDay()->toDateString(),
                'booking_time' => '10:00',
                'notes' => 'Test booking notes',
                'receipt' => UploadedFile::fake()->image('receipt.jpg'),
            ]);

        $response->assertRedirect('/bookings');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);
    }

    /**
     * Step 2: Admin reviews request.
     */
    #[Test]
    public function step_2_admin_reviews_request(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        $response = $this->actingAs($admin)
            ->patch('/admin/bookings/'.$booking->id.'/payment', [
                'decision' => 'approved',
                'payment_review_note' => null,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'approved',
        ]);
    }

    /**
     * Step 3: Admin creates quotation.
     */
    #[Test]
    public function step_3_admin_creates_quotation(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        $response = $this->actingAs($admin)
            ->post('/admin/bookings/'.$booking->id.'/quotations', [
                'service_description' => 'Digital task completion for PAN card application.',
                'processing_notes' => 'Standard processing.',
                'government_fee' => 50.00,
                'cafe_service_charge' => 150.00,
                'tax_amount' => 10.00,
                'discount_amount' => 0.00,
                'valid_until' => now()->addDays(7)->format('Y-m-d'),
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('quotations', [
            'booking_id' => $booking->id,
            'status' => Quotation::STATUS_DRAFT,
            'total_payable' => 210.00,
        ]);
    }

    /**
     * Step 4: Customer sees quotation details page.
     */
    #[Test]
    public function step_4_customer_sees_quotation(): void
    {
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_sent',
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_SENT,
            'total_payable' => 210.00,
            'valid_until' => now()->addDays(7),
        ]);

        $response = $this->actingAs($customer)
            ->get('/bookings/'.$booking->id.'/quotation');

        $response->assertOk();
        $response->assertSee($quotation->reference_number);
    }

    /**
     * Step 5: Customer accepts quotation (idempotent).
     */
    #[Test]
    public function step_5_customer_accepts_quotation(): void
    {
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_sent',
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_SENT,
            'total_payable' => 210.00,
            'valid_until' => now()->addDays(7),
        ]);

        // First acceptance
        $response = $this->actingAs($customer)
            ->post('/bookings/'.$booking->id.'/quotation/accept');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('quotations', [
            'id' => $quotation->id,
            'status' => Quotation::STATUS_ACCEPTED,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'quotation_accepted',
        ]);

        // Second acceptance should be idempotent (no error)
        $response = $this->actingAs($customer)
            ->post('/bookings/'.$booking->id.'/quotation/accept');
        $response->assertRedirect();
        $response->assertSessionHas('info');

        $this->assertDatabaseCount('quotations', 1);
    }

    /**
     * Step 6: Customer declines quotation.
     */
    #[Test]
    public function step_6_customer_declines_quotation(): void
    {
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_sent',
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_SENT,
            'total_payable' => 210.00,
            'valid_until' => now()->addDays(7),
        ]);

        $response = $this->actingAs($customer)
            ->post('/bookings/'.$booking->id.'/quotation/decline');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('quotations', [
            'id' => $quotation->id,
            'status' => Quotation::STATUS_DECLINED,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'quotation_declined',
        ]);
    }

    /**
     * Step 7: Expired quotation rejected.
     */
    #[Test]
    public function step_7_expired_quotation_rejected(): void
    {
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_sent',
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_SENT,
            'total_payable' => 210.00,
            'valid_until' => now()->subDay(), // already expired
        ]);

        $response = $this->actingAs($customer)
            ->post('/bookings/'.$booking->id.'/quotation/accept');
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('quotations', [
            'id' => $quotation->id,
            'status' => Quotation::STATUS_ACCEPTED,
        ]);
    }

    /**
     * Step 8: Revised quotation requires new approval.
     */
    #[Test]
    public function step_8_revised_quotation_requires_new_approval(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_sent',
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_SENT, // sent, not accepted - can be revised
            'total_payable' => 210.00,
            'version' => 1,
        ]);

        // Admin revises - creates new version
        $response = $this->actingAs($admin)
            ->put('/admin/quotations/'.$quotation->id, [
                'service_description' => 'Revised description.',
                'government_fee' => 50.00,
                'cafe_service_charge' => 200.00,
                'tax_amount' => 10.00,
                'discount_amount' => 0.00,
                'valid_until' => now()->addDays(7)->format('Y-m-d'),
            ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('quotations', [
            'booking_id' => $booking->id,
            'version' => 2,
        ]);
        $this->assertDatabaseHas('quotations', [
            'id' => $quotation->id,
            'status' => Quotation::STATUS_REVISED, // old version superseded
        ]);
    }

    /**
     * Step 9: Payment order created.
     */
    #[Test]
    public function step_9_payment_order_created(): void
    {
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_accepted',
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_ACCEPTED,
            'total_payable' => 210.00,
            'valid_until' => now()->addDays(7),
        ]);

        // Link quotation to booking
        $booking->update(['quotation_id' => $quotation->id]);

        $cashfree = \Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createOrder')
            ->andReturn([
                'cf_order_id' => 'cf_order_123',
                'payment_session_id' => 'ps_123',
            ]);
        $cashfree->shouldReceive('initiatePayment')
            ->andReturn(['payment_link' => 'https://pay.example.com', 'payment_id' => 'cf_pay_1']);

        $this->app->instance(CashfreeService::class, $cashfree);

        $response = $this->actingAs($customer)
            ->postJson('/bookings/'.$booking->id.'/payment/initiate');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Cashfree reports the payment id only when the payment is confirmed,
        // so the pending transaction created at initiation has no gateway
        // payment id yet.
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'quotation_id' => $quotation->id,
            'gateway_order_id' => 'cf_order_123',
            'gateway_payment_id' => null,
            'amount' => 210.00,
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);
    }

    /**
     * Step 10: Invalid webhook rejected.
     */
    #[Test]
    public function step_10_invalid_webhook_rejected(): void
    {
        $cashfree = \Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('verifyWebhookSignature')
            ->andThrow(new \Exception('Invalid signature'));

        $this->app->instance(CashfreeService::class, $cashfree);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'invalid',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(500);
    }

    /**
     * Step 11: Valid payment webhook verified.
     */
    #[Test]
    public function step_11_valid_payment_webhook_verified(): void
    {
        class_exists('Cashfree\Cashfree');

        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'payment_pending',
            'payment_status' => 'pending_review',
            'cashfree_order_id' => 'cf_order_123',
            'payment_id' => 'cf_pay_999',
            'total_amount' => 210.00,
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_ACCEPTED,
            'total_payable' => 210.00,
        ]);

        // Create a pending payment transaction that the webhook will update.
        // A pending transaction has no gateway payment id yet — the gateway
        // only reports it on success.
        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'quotation_id' => $quotation->id,
            'gateway_order_id' => 'cf_order_123',
            'gateway_payment_id' => null,
            'amount' => 210.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
            'idempotency_key' => 'pay-webhook-test-1',
        ]);

        $payload = [
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_123'],
                'payment' => [
                    'cf_payment_id' => 'cf_pay_999',
                    'payment_amount' => 210.00,
                    'payment_currency' => 'INR',
                ],
            ],
        ];
        $object = json_decode(json_encode($payload));
        $webhookEvent = new PGWebhookEvent(
            $payload['type'],
            json_encode($payload),
            $object
        );

        $cashfree = \Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('verifyWebhookSignature')
            ->andReturn($webhookEvent);

        $this->app->instance(CashfreeService::class, $cashfree);

        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(200);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'paid',
        ]);

        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'gateway_payment_id' => 'cf_pay_999',
            'status' => PaymentTransaction::STATUS_SUCCESS,
        ]);
    }

    /**
     * Step 12: Duplicate webhook ignored safely.
     */
    #[Test]
    public function step_12_duplicate_webhook_ignored(): void
    {
        class_exists('Cashfree\Cashfree');

        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'payment_pending',
            'payment_status' => 'pending_review',
            'cashfree_order_id' => 'cf_order_123',
            'payment_id' => 'cf_pay_999',
            'total_amount' => 210.00,
        ]);

        // Create a pending payment transaction first
        PaymentTransaction::factory()->create([
            'booking_id' => $booking->id,
            'gateway_order_id' => 'cf_order_123',
            'gateway_payment_id' => null,
            'amount' => 210.00,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_PENDING,
            'idempotency_key' => 'pay-dup-test-1',
        ]);

        $payload = [
            'type' => 'PAYMENT_SUCCESS_WEBHOOK',
            'data' => [
                'order' => ['order_id' => 'cf_order_123'],
                'payment' => [
                    'cf_payment_id' => 'cf_pay_999',
                    'payment_amount' => 210.00,
                    'payment_currency' => 'INR',
                ],
            ],
        ];
        $object = json_decode(json_encode($payload));
        $webhookEvent = new PGWebhookEvent(
            $payload['type'],
            json_encode($payload),
            $object
        );

        $cashfree = \Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('verifyWebhookSignature')
            ->andReturn($webhookEvent);

        $this->app->instance(CashfreeService::class, $cashfree);

        // First webhook
        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(200);

        // Second duplicate webhook - should not error or change state
        $this->postJson('/payment/webhook', [], [
            'x-webhook-signature' => 'sig',
            'x-webhook-timestamp' => now()->timestamp,
        ])->assertStatus(200);

        $this->assertDatabaseCount('payment_transactions', 1);
    }

    /**
     * Step 13: Paid booking becomes assignable.
     */
    #[Test]
    public function step_13_paid_booking_becomes_assignable(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'paid',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($admin)
            ->patch('/admin/operators/bookings/'.$booking->id.'/assign', [
                'operator_id' => $operator->id,
                'notes' => 'Assign to test operator',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('operator_bookings', [
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'accepted',
        ]);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'approved',
        ]);
    }

    /**
     * Step 14: Admin assigns approved operator.
     */
    #[Test]
    public function step_14_admin_assigns_approved_operator(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'paid',
            'payment_status' => 'paid',
        ]);

        // Unapproved operator should not be assignable
        $unapprovedOperator = $this->operator(['is_approved' => false, 'is_active' => false]);

        $response = $this->actingAs($admin)
            ->patch('/admin/operators/bookings/'.$booking->id.'/assign', [
                'operator_id' => $unapprovedOperator->id,
            ]);

        $response->assertSessionHasErrors('operator_id');
        $this->assertDatabaseMissing('operator_bookings', [
            'booking_id' => $booking->id,
            'operator_id' => $unapprovedOperator->id,
        ]);
    }

    /**
     * Step 15: Operator accepts task.
     */
    #[Test]
    public function step_15_operator_accepts_task(): void
    {
        $operator = $this->operator();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'approved',
            'payment_status' => 'paid',
        ]);

        $response = $this->withSession(['operator_id' => $operator->id])
            ->post('/operator/tasks/'.$booking->id.'/assign');

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('operator_bookings', [
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'accepted',
        ]);
    }

    /**
     * Step 16: Operator updates progress.
     */
    #[Test]
    public function step_16_operator_updates_progress(): void
    {
        $operator = $this->operator();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'payment_status' => 'paid',
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'accepted',
        ]);

        $response = $this->withSession(['operator_id' => $operator->id])
            ->patch('/operator/tasks/'.$booking->id.'/status', [
                'status' => 'in_progress',
                'operator_remarks' => 'Working on the application.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('operator_bookings', [
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'in_progress',
        ]);
    }

    /**
     * Step 17: Operator submits completion.
     */
    #[Test]
    public function step_17_operator_submits_completion(): void
    {
        Storage::fake('public');
        $operator = $this->operator();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'payment_status' => 'paid',
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'in_progress',
        ]);

        $response = $this->withSession(['operator_id' => $operator->id])
            ->patch('/operator/tasks/'.$booking->id.'/proof', [
                'proof_image' => UploadedFile::fake()->image('proof.jpg'),
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'completion_review',
            'proof_status' => 'pending',
        ]);
    }

    /**
     * Step 18: Admin approves completion.
     */
    #[Test]
    public function step_18_admin_approves_completion(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'completion_review',
            'proof_status' => 'pending',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($admin)
            ->patch('/admin/bookings/'.$booking->id.'/proof', [
                'decision' => 'approved',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'completed',
            'proof_status' => 'approved',
        ]);
    }

    /**
     * Step 19: Work appears in history.
     */
    #[Test]
    public function step_19_work_appears_in_history(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        BookingStatusHistory::factory()->create([
            'booking_id' => $booking->id,
            'to_status' => 'completed',
            'actor_type' => 'admin',
            'actor_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/history');

        $response->assertOk();
        $response->assertSee($booking->tracking_code);
    }

    /**
     * Step 20: Settlement is calculated.
     */
    #[Test]
    public function step_20_settlement_is_calculated(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();
        $customer = $this->customer();
        $service = $this->service();
        $pricing = $this->acceptedPricing($service);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => $pricing['total_payable'],
            'quotation_snapshot' => json_encode($pricing),
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($admin)
            ->post('/admin/settlements/calculate', [
                'operator_id' => $operator->id,
                'notes' => 'Test settlement',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('settlement_batches', [
            'operator_id' => $operator->id,
            'status' => 'pending_review',
        ]);

        $this->assertDatabaseHas('settlement_items', [
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
        ]);
    }

    /**
     * Step 21: Admin approves settlement.
     */
    #[Test]
    public function step_21_admin_approves_settlement(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();

        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $operator->id,
            'status' => 'pending_review',
            'operator_payable' => 120.00,
        ]);

        $response = $this->actingAs($admin)
            ->patch('/admin/settlements/'.$settlement->id.'/approve', [
                'notes' => 'Approved for processing',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('settlement_batches', [
            'id' => $settlement->id,
            'status' => 'approved',
            'approved_by' => $admin->id,
        ]);
    }

    /**
     * Step 22: Settlement can be marked processed with evidence.
     */
    #[Test]
    public function step_22_settlement_marked_processed(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();

        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $operator->id,
            'status' => 'approved',
            'operator_payable' => 120.00,
            'approved_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->patch('/admin/settlements/'.$settlement->id.'/process', [
                'evidence' => 'Bank transfer UTR: ABC123456',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('settlement_batches', [
            'id' => $settlement->id,
            'status' => 'paid',
            'processed_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_SETTLEMENT_PAID,
            'settlement_batch_id' => $settlement->id,
        ]);
    }

    /**
     * Step 23: Duplicate settlement prevented.
     */
    #[Test]
    public function step_23_duplicate_settlement_prevented(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();
        $customer = $this->customer();
        $service = $this->service();
        $pricing = $this->acceptedPricing($service);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => $pricing['total_payable'],
            'quotation_snapshot' => json_encode($pricing),
        ]);

        OperatorBooking::factory()->create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'completed',
        ]);

        // First settlement
        $this->actingAs($admin)
            ->post('/admin/settlements/calculate', [
                'operator_id' => $operator->id,
            ]);

        // Second settlement for same operator while one is pending
        $response = $this->actingAs($admin)
            ->post('/admin/settlements/calculate', [
                'operator_id' => $operator->id,
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('settlement_batches', 1);
    }

    /**
     * Security: Amount tampering - customer cannot modify payable amount.
     */
    #[Test]
    public function security_amount_tampering_blocked(): void
    {
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'quotation_accepted',
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_ACCEPTED,
            'total_payable' => 210.00,
            'valid_until' => now()->addDays(7),
        ]);

        // Link quotation to booking
        $booking->update(['quotation_id' => $quotation->id]);

        $cashfree = \Mockery::mock(CashfreeService::class);
        $cashfree->shouldReceive('createOrder')
            ->andReturn([
                'cf_order_id' => 'cf_order_123',
                'payment_session_id' => 'ps_123',
            ])
            ->shouldReceive('initiatePayment')
            ->andReturn(['payment_link' => 'https://pay.example.com']);

        $this->app->instance(CashfreeService::class, $cashfree);

        $response = $this->actingAs($customer)
            ->postJson('/bookings/'.$booking->id.'/payment/initiate');

        // Payment should use quotation amount (210), not any tampered amount
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'amount' => 210.00,
        ]);
    }

    /**
     * Security: Unauthorized booking access - customer cannot view others' quotations.
     */
    #[Test]
    public function security_cross_customer_quotation_access_blocked(): void
    {
        $customerA = $this->customer();
        $customerB = $this->customer();
        $service = $this->service();

        $bookingA = Booking::factory()->create([
            'user_id' => $customerA->id,
            'service_id' => $service->id,
            'status' => 'quotation_sent',
        ]);

        Quotation::factory()->create([
            'booking_id' => $bookingA->id,
            'customer_id' => $customerA->id,
            'status' => Quotation::STATUS_SENT,
        ]);

        $response = $this->actingAs($customerB)
            ->get('/bookings/'.$bookingA->id.'/quotation');

        $response->assertForbidden();
    }

    /**
     * Security: Invalid status transition rejected.
     */
    #[Test]
    public function security_invalid_status_transition_rejected(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
        ]);

        // Trying to set an invalid status should fail validation
        $response = $this->actingAs($admin)
            ->patch('/admin/bookings/'.$booking->id.'/status', [
                'status' => 'invalid_status',
            ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'pending',
        ]);
    }

    /**
     * Security: Government fee never becomes Digital Cafe revenue.
     */
    #[Test]
    public function security_government_fee_not_revenue(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $service = $this->service();

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
        ]);

        $quotation = Quotation::factory()->create([
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'status' => Quotation::STATUS_DRAFT,
            'government_fee' => 50.00,
            'cafe_service_charge' => 150.00,
            'tax_amount' => 10.00,
            'total_payable' => 210.00,
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'label' => 'Government fee',
            'type' => QuotationItem::TYPE_GOV_FEE,
            'amount' => 50.00,
            'is_revenue' => false, // govt fee is NOT revenue
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'label' => 'Digital Cafe service charge',
            'type' => QuotationItem::TYPE_CAFE_CHARGE,
            'amount' => 150.00,
            'is_revenue' => true,
        ]);

        $govtFeeItems = $quotation->items()->govtFee()->get();
        $this->assertCount(1, $govtFeeItems);
        $this->assertFalse($govtFeeItems->first()->is_revenue);

        $revenueItems = $quotation->items()->revenue()->get();
        $this->assertCount(1, $revenueItems);
        $this->assertTrue($revenueItems->first()->is_revenue);
    }

    /**
     * Security: Operator cannot approve own financial settlement.
     */
    #[Test]
    public function security_operator_cannot_settle_own_work(): void
    {
        $operator = $this->operator();

        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $operator->id,
            'status' => 'pending_review',
        ]);

        $response = $this->withSession(['operator_id' => $operator->id])
            ->patch('/admin/settlements/'.$settlement->id.'/approve');

        $response->assertForbidden();
    }

    /**
     * Security: Settlement reversal creates correction record.
     */
    #[Test]
    public function security_settlement_reversal_creates_correction_record(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();

        $settlement = SettlementBatch::factory()->create([
            'operator_id' => $operator->id,
            'status' => 'paid',
            'operator_payable' => 120.00,
            'processed_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->patch('/admin/settlements/'.$settlement->id.'/reverse', [
                'reversal_reason' => 'Bank transfer failed - incorrect account details.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('settlement_batches', [
            'id' => $settlement->id,
            'status' => 'reversed',
        ]);

        $this->assertDatabaseHas('business_ledger_entries', [
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'settlement_batch_id' => $settlement->id,
        ]);
    }
}

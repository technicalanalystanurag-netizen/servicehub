<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\BusinessLedgerEntry;
use App\Models\OperatorBooking;
use App\Models\PaymentTransaction;
use App\Models\Quotation;
use App\Services\AuditLogger;
use App\Services\CashfreeService;
use App\Services\ReceiptService;
use App\Support\QaEnvironment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public const AMOUNT_TOLERANCE = 0.009;

    public function __construct(
        protected CashfreeService $cashfreeService,
        protected ReceiptService $receiptService,
        protected AuditLogger $audit
    ) {}

    /**
     * The browser navigates straight from the payment-initiation response to
     * the gateway/QA checkout. PHP's built-in web server (used by the QA/E2E
     * runtime) resets reused keep-alive connections after this POST, which
     * kills that navigation, so the client is told to close the connection
     * after the response. Behind a real web server this header is harmless.
     */
    protected function withConnectionClose(JsonResponse $response): JsonResponse
    {
        return $response->header('Connection', 'close');
    }

    /**
     * Initiate payment for a booking
     */
    public function initiate(Request $request, Booking $booking): JsonResponse
    {
        // Verify booking belongs to current user (or guest with tracking code)
        if (! $this->authorizePaymentAccess($booking)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($booking->payment_status === Booking::PAYMENT_STATUS_PAID) {
            return response()->json(['error' => 'Payment already completed'], 400);
        }

        // Require an accepted quotation before payment can be initiated.
        $quotation = $booking->quotation;
        if (! $quotation || ! $quotation->isAccepted()) {
            return response()->json([
                'error' => 'No accepted quotation found. Payment can only be initiated after a quotation is accepted by the customer.',
            ], 400);
        }

        // Validate amount from accepted quotation (immutable)
        $amount = (float) $quotation->total_payable;

        // Handle zero-amount payments (fixed-price services with no charge)
        if ($amount <= 0) {
            return $this->handleZeroAmountPayment($booking, $quotation);
        }

        // Prevent duplicate payment transaction for the same quotation
        $existingTxn = PaymentTransaction::where('quotation_id', $quotation->id)
            ->whereIn('status', ['pending', 'success'])
            ->first();
        if ($existingTxn) {
            return response()->json([
                'error' => 'A payment transaction already exists for this quotation.',
                'payment_session_id' => $booking->payment_session_id,
                'cf_order_id' => $booking->cashfree_order_id,
            ], 400);
        }

        // QA/E2E: simulate the hosted checkout without contacting Cashfree.
        // The production bookkeeping path (transaction, ledger, receipt) is
        // preserved; only the external gateway redirect is replaced.
        if (app()->environment('qa')) {
            return $this->initiateQaPayment($booking, $quotation, $amount);
        }

        // Create Cashfree order
        $orderData = [
            'order_id' => $booking->tracking_code,
            'order_amount' => $amount,
            'order_currency' => 'INR',
            'customer_id' => 'cust_'.($booking->user_id ?? 'guest_'.Str::random(8)),
            'customer_phone' => $booking->whatsapp_number,
            'customer_email' => $booking->user?->email ?? null,
            'return_url' => route('bookings.payment.return', ['booking' => $booking]),
            'notify_url' => route('payment.webhook'),
            'order_meta' => [
                'payment_methods' => ['upi', 'card', 'netbanking', 'wallet'],
            ],
        ];

        try {
            // Create the gateway order and the local payment record atomically.
            // DB::transaction rolls back for both exceptions and PHP errors, so a
            // failure can never leave the connection inside a stale transaction.
            [$cashfreeOrder, $paymentTransaction] = DB::transaction(function () use ($booking, $quotation, $amount, $orderData): array {
                $cashfreeOrder = $this->cashfreeService->createOrder($orderData);

                // Create payment transaction record linked to quotation
                $idempotencyKey = (new PaymentTransaction)->generateIdempotencyKey();
                $paymentTransaction = PaymentTransaction::create([
                    'booking_id' => $booking->id,
                    'quotation_id' => $quotation->id,
                    'customer_id' => $booking->user_id,
                    'gateway_order_id' => $cashfreeOrder['cf_order_id'],
                    'amount' => $amount,
                    'currency' => 'INR',
                    'status' => PaymentTransaction::STATUS_PENDING,
                    'idempotency_key' => $idempotencyKey,
                ]);

                // Update booking with Cashfree order ID
                // Payment state lives in payment_status; the booking workflow status
                // must not receive gateway values.
                $booking->update([
                    'cashfree_order_id' => $cashfreeOrder['cf_order_id'],
                    'payment_session_id' => $cashfreeOrder['payment_session_id'],
                    'payment_status' => 'pending',
                ]);

                $this->recordBookingStatusHistory($booking, 'payment_pending', 'payment_pending', 'system', null, 'System', 'Payment initiated for quotation '.$quotation->reference_number);

                return [$cashfreeOrder, $paymentTransaction];
            });

            // The browser opens the Cashfree hosted checkout with this session id.
            $paymentResult = $this->cashfreeService->initiatePayment([
                'payment_session_id' => $cashfreeOrder['payment_session_id'],
            ]);

            return $this->withConnectionClose(response()->json([
                'success' => true,
                'payment_link' => $paymentResult['payment_link'] ?? null,
                'payment_session_id' => $cashfreeOrder['payment_session_id'],
                'cashfree_mode' => config('services.cashfree.environment') === 'production' ? 'production' : 'sandbox',
                'cf_order_id' => $cashfreeOrder['cf_order_id'],
                'payment_transaction_id' => $paymentTransaction->id,
                'message' => 'Payment initiated. Redirecting to payment gateway...',
            ]));

        } catch (\Throwable $e) {
            Log::error('Payment initiation failed', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to initiate payment. Please try again.',
            ], 500);
        }
    }

    /**
     * QA-only payment initiation: creates the same pending transaction and
     * booking state as Cashfree, but redirects to a local completion route.
     */
    protected function initiateQaPayment(Booking $booking, Quotation $quotation, float $amount): JsonResponse
    {
        QaEnvironment::assertIsolated();

        [$paymentTransactionId] = DB::transaction(function () use ($booking, $quotation, $amount): array {
            $gatewayOrderId = 'qa_order_'.Str::lower(Str::random(16));

            $paymentTransaction = PaymentTransaction::create([
                'booking_id' => $booking->id,
                'quotation_id' => $quotation->id,
                'customer_id' => $booking->user_id,
                'gateway_order_id' => $gatewayOrderId,
                'amount' => $amount,
                'currency' => 'INR',
                'status' => PaymentTransaction::STATUS_PENDING,
                'idempotency_key' => (new PaymentTransaction)->generateIdempotencyKey(),
            ]);

            $booking->update([
                'cashfree_order_id' => $gatewayOrderId,
                'payment_session_id' => 'qa_session_'.$gatewayOrderId,
                'payment_status' => 'pending',
            ]);

            $this->recordBookingStatusHistory(
                $booking,
                'payment_pending',
                'payment_pending',
                'system',
                null,
                'System',
                'QA simulated payment initiated for quotation '.$quotation->reference_number
            );

            return [$paymentTransaction->id];
        });

        return $this->withConnectionClose(response()->json([
            'success' => true,
            'payment_link' => route('bookings.payment.qa-complete', ['booking' => $booking]),
            'payment_session_id' => $booking->payment_session_id,
            'cashfree_mode' => 'qa',
            'cf_order_id' => $booking->cashfree_order_id,
            'payment_transaction_id' => $paymentTransactionId,
            'message' => 'QA payment initiated. Redirecting to simulated checkout...',
        ]));
    }

    /**
     * QA-only checkout completion. Reuses the production markBookingPaid path
     * so ledger entries and receipts are still created.
     */
    public function qaComplete(Request $request, Booking $booking): RedirectResponse
    {
        QaEnvironment::assertIsolated();

        abort_unless($this->authorizePaymentAccess($booking), 403);

        if ($booking->payment_status === Booking::PAYMENT_STATUS_PAID) {
            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('info', 'Payment was already completed.');
        }

        $pending = PaymentTransaction::where('booking_id', $booking->id)
            ->where('status', PaymentTransaction::STATUS_PENDING)
            ->orderByDesc('id')
            ->first();

        if (! $pending) {
            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('error', 'No pending QA payment found for this booking.');
        }

        $this->markBookingPaid($booking, 'qa_payment_'.$pending->id);

        return redirect()->route('orders.track', ['code' => $booking->tracking_code])
            ->with('success', 'Payment successful! Your receipt has been generated.')
            ->with('whatsapp_url', $this->generateWhatsAppUrl($booking->fresh()));
    }

    /**
     * Handle return from the Cashfree payment page.
     *
     * The query string is user-controlled, so it is never trusted for payment
     * state. The booking is looked up by order id and any pending payment is
     * confirmed server-to-server. The webhook remains the primary source of
     * truth for state transitions.
     */
    public function return(Request $request): RedirectResponse
    {
        $orderId = $request->query('order_id');
        $paymentId = $request->query('payment_id');

        $booking = $orderId
            ? Booking::where('cashfree_order_id', $orderId)->first()
            : null;

        if (! $booking) {
            return redirect()->route('orders.track', ['code' => $orderId])
                ->with('error', 'Booking not found for this payment');
        }

        if ($booking->payment_status !== 'paid' && $paymentId) {
            $this->reconcilePaymentStatus($booking, (string) $paymentId);
            $booking->refresh();
        }

        if ($booking->payment_status === 'paid') {
            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('success', 'Payment successful! Your receipt has been generated.')
                ->with('whatsapp_url', $this->generateWhatsAppUrl($booking));
        }

        if (in_array($booking->payment_status, ['failed', 'expired'], true)) {
            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('error', 'Payment failed or was cancelled. Please try again.');
        }

        return redirect()->route('orders.track', ['code' => $booking->tracking_code])
            ->with('info', 'We are confirming your payment. Your order will update automatically.');
    }

    /**
     * Handle Cashfree webhook notifications
     */
    public function webhook(Request $request): JsonResponse
    {
        $signature = $request->header('x-webhook-signature');
        $timestamp = $request->header('x-webhook-timestamp');
        $rawBody = $request->getContent();

        if (! $signature || ! $timestamp) {
            Log::warning('Cashfree webhook missing signature or timestamp');

            return response()->json(['error' => 'Missing signature'], 400);
        }

        try {
            $webhookEvent = app(CashfreeService::class)->verifyWebhookSignature($signature, $rawBody, $timestamp);
            $eventData = $webhookEvent->object;

            Log::info('Cashfree webhook received', [
                'type' => $webhookEvent->type,
                'data' => $eventData,
            ]);

            // Handle different event types.
            // Cashfree sends event types with a _WEBHOOK suffix (e.g.
            // PAYMENT_SUCCESS_WEBHOOK). Match both forms for compatibility.
            $type = $webhookEvent->type;
            $normalized = str_ends_with($type, '_WEBHOOK')
                ? str_replace('_WEBHOOK', '', $type)
                : $type;

            switch ($normalized) {
                case 'PAYMENT_SUCCESS':
                    $this->handlePaymentSuccess($eventData);
                    break;
                case 'PAYMENT_FAILED':
                    $this->handlePaymentFailed($eventData);
                    break;
                case 'REFUND_SUCCESS':
                    $this->handleRefundSuccess($eventData);
                    break;
                case 'REFUND_FAILED':
                    $this->handleRefundFailed($eventData);
                    break;
                case 'ORDER_EXPIRED':
                    $this->handleOrderExpired($eventData);
                    break;
                default:
                    Log::info('Unhandled Cashfree webhook type', ['type' => $webhookEvent->type]);
            }

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            Log::error('Cashfree webhook processing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    /**
     * Handle successful payment webhook
     */
    protected function handlePaymentSuccess(object $eventData): void
    {
        $orderId = $this->webhookOrderId($eventData);
        $paymentId = $this->webhookPaymentId($eventData);

        if (! $orderId) {
            Log::warning('Cashfree webhook: PAYMENT_SUCCESS missing order_id');

            return;
        }

        // Idempotency: ignore duplicate webhook deliveries with the same key
        $idempotencyKey = $this->webhookIdempotencyKey($eventData);
        if ($idempotencyKey && PaymentTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
            Log::info('Cashfree webhook: duplicate idempotency key ignored', [
                'idempotency_key' => $idempotencyKey,
            ]);

            return;
        }

        $booking = Booking::where('cashfree_order_id', $orderId)->first();

        if (! $booking) {
            Log::warning('Cashfree webhook: Booking not found for order', ['order_id' => $orderId]);

            return;
        }

        // Retries and duplicate deliveries must not re-run side effects.
        if ($booking->payment_status === 'paid') {
            Log::info('Cashfree webhook: PAYMENT_SUCCESS already processed', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
            ]);

            return;
        }

        $amount = $this->webhookAmount($eventData);
        $currency = $this->webhookCurrency($eventData);

        if (! $this->amountMatchesBooking($booking, $amount, $currency)) {
            Log::warning('Cashfree webhook: PAYMENT_SUCCESS amount/currency mismatch', [
                'booking_id' => $booking->id,
                'expected_amount' => $booking->total_amount,
                'received_amount' => $amount,
                'received_currency' => $currency,
            ]);

            return;
        }

        $this->markBookingPaid($booking, $paymentId);

        Log::info('Payment success processed via webhook', [
            'booking_id' => $booking->id,
            'tracking_code' => $booking->tracking_code,
            'payment_id' => $paymentId,
        ]);
    }

    /**
     * Handle failed payment webhook
     */
    protected function handlePaymentFailed(object $eventData): void
    {
        $orderId = $this->webhookOrderId($eventData);

        if (! $orderId) {
            return;
        }

        $booking = Booking::where('cashfree_order_id', $orderId)->first();

        // Never downgrade a settled booking, and ignore duplicate failures.
        if (! $booking || $booking->payment_status === 'paid' || $booking->payment_status === 'failed') {
            return;
        }

        // Payment state lives in payment_status; the booking workflow status
        // must never receive gateway values like 'payment_failed'.
        $booking->update(['payment_status' => 'failed']);

        $this->recordBookingStatusHistory(
            $booking, 'payment_pending', 'payment_failed', 'system', null, 'System',
            'Payment failed for booking '.$booking->tracking_code
        );

        Log::info('Payment failed processed via webhook', [
            'booking_id' => $booking->id,
            'tracking_code' => $booking->tracking_code,
        ]);
    }

    /**
     * Handle refund success webhook
     */
    protected function handleRefundSuccess(object $eventData): void
    {
        // Implement refund handling if needed
        Log::info('Refund success webhook received', ['data' => $eventData]);
    }

    /**
     * Handle refund failed webhook
     */
    protected function handleRefundFailed(object $eventData): void
    {
        Log::info('Refund failed webhook received', ['data' => $eventData]);
    }

    /**
     * Handle order expired webhook
     */
    protected function handleOrderExpired(object $eventData): void
    {
        $orderId = $this->webhookOrderId($eventData);

        if (! $orderId) {
            return;
        }

        $booking = Booking::where('cashfree_order_id', $orderId)->first();

        if (! $booking || $booking->payment_status === 'paid' || $booking->payment_status === 'expired') {
            return;
        }

        // Keep the workflow status valid; only payment_status reflects expiry.
        $booking->update(['payment_status' => 'expired']);

        Log::info('Order expired processed via webhook', [
            'booking_id' => $booking->id,
            'tracking_code' => $booking->tracking_code,
        ]);
    }

    /**
     * Resolve the order id from a Cashfree webhook payload.
     */
    protected function webhookOrderId(object $eventData): ?string
    {
        $orderId = $eventData->data->order->order_id
            ?? $eventData->order_id
            ?? null;

        return $orderId === null ? null : (string) $orderId;
    }

    /**
     * Resolve the payment id from a Cashfree webhook payload.
     */
    protected function webhookPaymentId(object $eventData): ?string
    {
        $paymentId = $eventData->data->payment->cf_payment_id
            ?? $eventData->data->payment->payment_id
            ?? $eventData->payment_id
            ?? $eventData->cf_payment_id
            ?? null;

        return $paymentId === null ? null : (string) $paymentId;
    }

    /**
     * Resolve the idempotency key from a Cashfree webhook payload.
     * Cashfree may include an idempotency key in the webhook headers or payload.
     * Falls back to a deterministic hash of (order_id + payment_id + amount) when
     * the gateway does not send one, so duplicate deliveries are still detected.
     */
    protected function webhookIdempotencyKey(object $eventData): ?string
    {
        $key = $eventData->idempotency_key
            ?? $eventData->data->idempotency_key
            ?? $eventData->data->payment->idempotency_key
            ?? null;

        if ($key !== null) {
            return $key;
        }

        $orderId = $this->webhookOrderId($eventData);
        $paymentId = $this->webhookPaymentId($eventData);
        $amount = $this->webhookAmount($eventData);

        if ($orderId !== null && $paymentId !== null && $amount !== null) {
            return 'pay-'.hash('sha256', "{$orderId}|{$paymentId}|{$amount}");
        }

        return null;
    }

    /**
     * Resolve the paid amount from a Cashfree webhook payload.
     */
    protected function webhookAmount(object $eventData): ?float
    {
        $amount = $eventData->data->payment->payment_amount
            ?? $eventData->data->order->order_amount
            ?? $eventData->payment_amount
            ?? $eventData->order_amount
            ?? null;

        return $amount === null ? null : (float) $amount;
    }

    /**
     * Resolve the currency from a Cashfree webhook payload.
     */
    protected function webhookCurrency(object $eventData): ?string
    {
        $currency = $eventData->data->payment->payment_currency
            ?? $eventData->data->order->order_currency
            ?? $eventData->payment_currency
            ?? $eventData->order_currency
            ?? null;

        return $currency === null ? null : (string) $currency;
    }

    /**
     * Confirm a payment server-to-server so a crafted return URL cannot mark
     * an order as paid.
     */
    protected function reconcilePaymentStatus(Booking $booking, string $paymentId): void
    {
        if (! $booking->cashfree_order_id) {
            return;
        }

        try {
            $status = $this->cashfreeService->fetchPaymentStatus($booking->cashfree_order_id, $paymentId);
        } catch (\Exception $e) {
            Log::warning('Cashfree return: unable to verify payment status', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        if (($status['payment_status'] ?? null) !== 'SUCCESS') {
            return;
        }

        if (! $this->amountMatchesBooking($booking, $status['payment_amount'] ?? null, null)) {
            Log::warning('Cashfree return: payment amount mismatch', [
                'booking_id' => $booking->id,
                'expected_amount' => $booking->total_amount,
                'received_amount' => $status['payment_amount'] ?? null,
            ]);

            return;
        }

        $this->markBookingPaid($booking, (string) ($status['payment_id'] ?? $paymentId));
    }

    /**
     * Mark a booking paid exactly once and ensure its receipt exists.
     */
    protected function markBookingPaid(Booking $booking, ?string $paymentId): void
    {
        DB::transaction(function () use ($booking, $paymentId): void {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (! $lockedBooking || $lockedBooking->payment_status === 'paid') {
                return;
            }

            $quotation = $lockedBooking->quotation;

            $lockedBooking->update([
                'payment_status' => 'paid',
                'payment_id' => $paymentId,
                'paid_at' => now(),
                'payment_confirmed_at' => now(),
            ]);

            // Update payment transaction. The pending transaction is created before
            // the gateway returns a payment id, so match on the payment id first and
            // fall back to the latest pending transaction for this booking.
            $txn = PaymentTransaction::where('booking_id', $lockedBooking->id)
                ->where('gateway_payment_id', $paymentId)
                ->first()
                ?? PaymentTransaction::where('booking_id', $lockedBooking->id)
                    ->where('status', PaymentTransaction::STATUS_PENDING)
                    ->orderByDesc('id')
                    ->first();

            if ($txn) {
                $txn->update([
                    'status' => PaymentTransaction::STATUS_SUCCESS,
                    'gateway_payment_id' => $paymentId,
                    'confirmed_at' => now(),
                ]);
            }

            // Record status history
            $this->recordBookingStatusHistory(
                $lockedBooking, 'payment_pending', 'paid', 'system', null, 'System',
                'Payment confirmed via gateway. Total: ?'.$lockedBooking->total_amount
            );

            // Business ledger entries (govt fee never becomes revenue)
            $this->recordLedgerEntries($lockedBooking, $quotation, (float) $lockedBooking->total_amount, $paymentId);

            $this->receiptService->generateAndStoreReceipt($lockedBooking);
        });
    }

    /**
     * Record business ledger entries for a payment (govt fee, cafe revenue, tax).
     * Government fee is never recorded as Digital Cafe revenue.
     */
    protected function recordLedgerEntries(
        Booking $booking,
        ?Quotation $quotation,
        float $totalAmount,
        string $reference
    ): void {
        $govtFee = $quotation ? (float) $quotation->government_fee : 0;
        $cafeCharge = $quotation ? (float) $quotation->cafe_service_charge : (float) $booking->total_amount;
        $tax = $quotation ? (float) $quotation->tax_amount : 0;

        BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_CUSTOMER_PAYMENT,
            'booking_id' => $booking->id,
            'quotation_id' => $quotation?->id,
            'customer_id' => $booking->user_id,
            'amount' => $totalAmount,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Customer payment received for booking '.$booking->tracking_code,
            'reference' => $reference,
            'recorded_at' => now(),
            'recorded_by' => null,
        ]);

        if ($govtFee > 0) {
            BusinessLedgerEntry::create([
                'entry_type' => BusinessLedgerEntry::TYPE_GOV_FEE_COLLECTED,
                'booking_id' => $booking->id,
                'quotation_id' => $quotation?->id,
                'customer_id' => $booking->user_id,
                'amount' => $govtFee,
                'currency' => 'INR',
                'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
                'description' => 'Government fee collected (not Digital Cafe revenue) - booking '.$booking->tracking_code,
                'reference' => $reference,
                'recorded_at' => now(),
                'recorded_by' => null,
            ]);
        }

        if ($cafeCharge > 0) {
            BusinessLedgerEntry::create([
                'entry_type' => BusinessLedgerEntry::TYPE_CAFE_REVENUE,
                'booking_id' => $booking->id,
                'quotation_id' => $quotation?->id,
                'customer_id' => $booking->user_id,
                'amount' => $cafeCharge,
                'currency' => 'INR',
                'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
                'description' => 'Digital Cafe service revenue - booking '.$booking->tracking_code,
                'reference' => $reference,
                'recorded_at' => now(),
                'recorded_by' => null,
            ]);
        }

        if ($tax > 0) {
            BusinessLedgerEntry::create([
                'entry_type' => BusinessLedgerEntry::TYPE_TAX_LIABILITY,
                'booking_id' => $booking->id,
                'quotation_id' => $quotation?->id,
                'customer_id' => $booking->user_id,
                'amount' => $tax,
                'currency' => 'INR',
                'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
                'description' => 'Tax liability - booking '.$booking->tracking_code,
                'reference' => $reference,
                'recorded_at' => now(),
                'recorded_by' => null,
            ]);
        }
    }

    /**
     * Handle zero-amount payments (fixed-price services with no charge).
     * Creates a payment transaction record and marks the booking as paid
     * without involving the payment gateway.
     */
    protected function handleZeroAmountPayment(Booking $booking, $quotation): JsonResponse
    {
        return DB::transaction(function () use ($booking, $quotation): JsonResponse {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (! $lockedBooking || $lockedBooking->payment_status === Booking::PAYMENT_STATUS_PAID) {
                return response()->json(['error' => 'Payment already completed'], 400);
            }

            $idempotencyKey = (new PaymentTransaction)->generateIdempotencyKey();

            // Create payment transaction record with $0 amount
            PaymentTransaction::create([
                'booking_id' => $lockedBooking->id,
                'quotation_id' => $quotation->id,
                'customer_id' => $lockedBooking->user_id,
                'gateway_order_id' => 'zero_amount_'.$lockedBooking->tracking_code,
                'gateway_payment_id' => 'zero_amount_'.$lockedBooking->tracking_code,
                'amount' => 0.00,
                'currency' => 'INR',
                'status' => PaymentTransaction::STATUS_SUCCESS,
                'idempotency_key' => $idempotencyKey,
                'confirmed_at' => now(),
            ]);

            // Mark booking as paid
            $lockedBooking->update([
                'payment_status' => Booking::PAYMENT_STATUS_PAID,
                'payment_id' => 'zero_amount_'.$lockedBooking->tracking_code,
                'paid_at' => now(),
                'payment_confirmed_at' => now(),
            ]);

            // Record status history
            $this->recordBookingStatusHistory(
                $lockedBooking,
                $lockedBooking->payment_status === Booking::PAYMENT_STATUS_PAID ? 'paid' : 'pending',
                Booking::PAYMENT_STATUS_PAID,
                'system',
                null,
                'System',
                'Zero-amount payment processed for fixed-price service.'
            );

            // Business ledger entries (govt fee never becomes revenue)
            $this->recordLedgerEntries($lockedBooking, $quotation, 0.00, 'zero_amount_'.$lockedBooking->tracking_code);

            $this->receiptService->generateAndStoreReceipt($lockedBooking);

            Log::info('Zero-amount payment processed', [
                'booking_id' => $lockedBooking->id,
                'tracking_code' => $lockedBooking->tracking_code,
                'total_payable' => $lockedBooking->total_amount,
            ]);

            return response()->json([
                'success' => true,
                'payment_link' => null,
                'payment_session_id' => null,
                'cf_order_id' => null,
                'payment_transaction_id' => null,
                'message' => 'Payment processed (zero amount).',
            ]);
        });
    }

    /**
     * Ensure the gateway amount and currency match the booking.
     */
    protected function amountMatchesBooking(Booking $booking, mixed $amount, ?string $currency): bool
    {
        if ($amount !== null && abs((float) $amount - (float) $booking->total_amount) > self::AMOUNT_TOLERANCE) {
            return false;
        }

        if ($currency !== null && strtoupper($currency) !== 'INR') {
            return false;
        }

        return true;
    }

    /**
     * Check if user has access to initiate payment
     */
    protected function authorizePaymentAccess(Booking $booking): bool
    {
        // Admin has full access
        if (auth()->check() && auth()->user()->isAdmin()) {
            return true;
        }

        // Customer who owns the booking
        if (auth()->check() && $booking->user_id === auth()->id()) {
            return true;
        }

        // Provider access
        if (auth()->guard('provider')->check()) {
            if ($booking->provider_id === auth()->guard('provider')->id()) {
                return true;
            }
        }

        // Operator access
        if (session('operator_id')) {
            $assignment = OperatorBooking::where('booking_id', $booking->id)
                ->where('operator_id', session('operator_id'))
                ->first();
            if ($assignment) {
                return true;
            }
        }

        // Guest access is not permitted for payment initiation — authentication required.
        return false;
    }

    /**
     * Generate WhatsApp URL for booking
     */
    protected function generateWhatsAppUrl(Booking $booking): string
    {
        $message = "Hello! Your payment was successful.\n\n";
        $message .= "Tracking Code: {$booking->tracking_code}\n";
        $message .= "Receipt Number: {$booking->receipt_number}\n";
        $message .= "Service: {$booking->service->name}\n";
        $message .= "Amount: ₹{$booking->total_amount}\n";
        $message .= "Status: Payment Successful\n\n";
        $message .= 'Track your order: '.route('orders.track', ['code' => $booking->tracking_code], false);

        return 'https://wa.me/'.ltrim($booking->whatsapp_number, '+').'?text='.urlencode($message);
    }

    private function recordBookingStatusHistory(
        Booking $booking,
        ?string $fromStatus,
        string $toStatus,
        string $actorType,
        ?int $actorId,
        ?string $actorName,
        ?string $note
    ): void {
        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'note' => $note,
        ]);
    }
}

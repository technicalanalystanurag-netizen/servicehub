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
use App\Services\PaymentTransitionService;
use App\Services\ReceiptService;
use App\Services\RefundService;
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

    /**
     * Payment states that a late gateway failure or expiry event may never
     * downgrade. Settled, refunded, failed, expired and unresolved bookings
     * are terminal for those events: the money outcome is already decided.
     */
    protected const TERMINAL_PAYMENT_STATUSES = [
        Booking::PAYMENT_STATUS_PAID,
        Booking::PAYMENT_STATUS_PARTIALLY_REFUNDED,
        Booking::PAYMENT_STATUS_REFUNDED,
        Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
        Booking::PAYMENT_STATUS_FAILED,
        Booking::PAYMENT_STATUS_EXPIRED,
    ];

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

    public function __construct(
        protected CashfreeService $cashfreeService,
        protected ReceiptService $receiptService,
        protected AuditLogger $audit,
        protected RefundService $refundService,
        protected PaymentTransitionService $paymentTransitionService
    ) {}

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

        if ($booking->payment_status === PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED) {
            return response()->json([
                'error' => 'This payment requires administrator reconciliation before it can be retried.',
            ], 409);
        }

        // Require an accepted quotation before payment can be initiated.
        $quotation = $booking->quotation;
        if (! $quotation || ! $quotation->isAccepted()) {
            return response()->json([
                'error' => 'No accepted quotation found. Payment can only be initiated after a quotation is accepted by the customer.',
            ], 400);
        }

        // The accepted booking snapshot is the immutable payment contract. A
        // divergent booking total or accepted quotation must never be silently
        // charged.
        $pricing = $this->bookingPricingSnapshot($booking, $quotation);
        $snapshotMismatches = array_merge(
            $this->bookingSnapshotMismatches($booking),
            $this->acceptedQuotationMismatches($booking, $quotation)
        );

        if ($snapshotMismatches !== []) {
            $reason = 'Payment initiation blocked because the accepted pricing snapshot diverged: '.implode(', ', $snapshotMismatches).'.';
            $this->markPaymentReconciliation($booking, $reason);

            return response()->json([
                'error' => 'This booking requires administrator reconciliation before payment can be initiated.',
            ], 409);
        }

        $amount = (float) $pricing['total_payable'];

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
            // Create the gateway order before the database transaction. The
            // network call stays outside the transaction, while failures still
            // use the public JSON error contract.
            $cashfreeOrder = $this->cashfreeService->createOrder($orderData);

            [$paymentTransactionId] = DB::transaction(function () use ($booking, $quotation, $amount, $cashfreeOrder): array {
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

                return [$paymentTransaction->id];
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
                'payment_transaction_id' => $paymentTransactionId,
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

        $this->markBookingPaid(
            $booking,
            'qa_payment_'.$pending->id,
            (string) $pending->gateway_order_id,
            (float) $pending->amount,
            (string) $pending->currency
        );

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
    public function return(Request $request, Booking $booking): RedirectResponse
    {
        if (! $this->authorizePaymentAccess($booking)) {
            abort(403);
        }

        $orderId = trim((string) $request->query('order_id', ''));
        $paymentId = trim((string) $request->query('payment_id', ''));

        if ($orderId === '' || ! $booking->cashfree_order_id || $orderId !== $booking->cashfree_order_id) {
            $this->markPaymentReconciliation(
                $booking,
                'Cashfree return order id did not match the booking payment order.'
            );

            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('error', 'Payment could not be verified. Support will review this booking.');
        }

        if ($booking->payment_status !== 'paid' && $paymentId !== '') {
            $this->reconcilePaymentStatus($booking, $paymentId);
            $booking->refresh();
        }

        if ($booking->payment_status === 'paid') {
            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('success', 'Payment successful! Your receipt has been generated.')
                ->with('whatsapp_url', $this->generateWhatsAppUrl($booking));
        }

        if ($booking->payment_status === PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED) {
            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('error', 'Payment could not be verified. Support will review this booking.');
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
                case 'REFUND_STATUS':
                    $this->handleRefundStatus($eventData);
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
            // The booking may already point at a newer gateway order while the
            // captured money belongs to an older one. The transaction table
            // still records the association, so the money is accounted for
            // instead of being silently dropped.
            $orphanedTransaction = PaymentTransaction::where('gateway_order_id', $orderId)
                ->orderByDesc('id')
                ->first();

            $orphanedBooking = $orphanedTransaction?->booking;

            if ($orphanedBooking) {
                $this->markPaymentReconciliation(
                    $orphanedBooking,
                    'Cashfree reported a successful payment for gateway order '.$orderId
                    .', which is no longer the order linked to this booking.'
                );

                Log::warning('Cashfree webhook: paid order no longer linked to the booking', [
                    'order_id' => $orderId,
                    'booking_id' => $orphanedBooking->id,
                    'tracking_code' => $orphanedBooking->tracking_code,
                ]);

                return;
            }

            Log::error('Cashfree webhook: no booking or transaction matches the paid order', [
                'order_id' => $orderId,
            ]);

            return;
        }

        $amount = $this->webhookAmount($eventData);
        $currency = $this->webhookCurrency($eventData);

        $markedPaid = $this->markBookingPaid(
            $booking,
            $paymentId,
            $orderId,
            $amount,
            $currency
        );

        if ($markedPaid) {
            Log::info('Payment success processed via webhook', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'payment_id' => $paymentId,
            ]);
        }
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

        if (! $booking) {
            return;
        }

        $paymentId = $this->webhookPaymentId($eventData);

        $applied = DB::transaction(function () use ($booking, $orderId, $paymentId): bool {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            // Never downgrade a settled, refunded or unresolved booking, and
            // ignore duplicate failures. An ignored event must not leave a
            // history or audit trail behind.
            if (! $lockedBooking || in_array($lockedBooking->payment_status, self::TERMINAL_PAYMENT_STATUSES, true)) {
                return false;
            }

            try {
                $this->paymentTransitionService->transition(
                    $lockedBooking,
                    PaymentTransitionService::STATUS_FAILED,
                    null,
                    'Cashfree reported a failed payment for order '.$orderId.'.'
                );
            } catch (\InvalidArgumentException $exception) {
                Log::info('Cashfree payment failure ignored', [
                    'booking_id' => $lockedBooking->id,
                    'payment_status' => $lockedBooking->payment_status,
                    'reason' => $exception->getMessage(),
                ]);

                return false;
            }

            // The matching pending transaction is now definitively failed.
            $this->markPendingTransactionTerminal(
                $lockedBooking,
                $orderId,
                $paymentId,
                PaymentTransaction::STATUS_FAILED
            );

            return true;
        });

        if (! $applied) {
            return;
        }

        Log::info('Payment failed processed via webhook', [
            'booking_id' => $booking->id,
            'tracking_code' => $booking->tracking_code,
        ]);
    }

    /**
     * Handle Cashfree's unified refund-status webhook.
     */
    protected function handleRefundStatus(object $eventData): void
    {
        $data = $eventData->data ?? null;

        if (! is_object($data)) {
            Log::warning('Cashfree webhook: REFUND_STATUS missing data');

            return;
        }

        // Cashfree nests the refund entity under data.refund.
        $refund = $data->refund ?? $data;

        if (! is_object($refund)) {
            Log::warning('Cashfree webhook: REFUND_STATUS missing refund data');

            return;
        }

        $this->refundService->reconcileRefundWebhook(json_decode(json_encode($refund), true) ?: []);
    }

    /**
     * Handle refund success webhook
     */
    protected function handleRefundSuccess(object $eventData): void
    {
        $this->applyRefundWebhookEvent($eventData, 'success');
    }

    /**
     * Handle refund failed webhook
     */
    protected function handleRefundFailed(object $eventData): void
    {
        $this->applyRefundWebhookEvent($eventData, 'failed');
    }

    /**
     * Apply a signed refund event that does not repeat the refund status in
     * its payload. The refund evidence is still validated against the local
     * refund before the outcome is applied.
     */
    protected function applyRefundWebhookEvent(object $eventData, string $outcome): void
    {
        $data = $eventData->data ?? null;

        if (! is_object($data)) {
            Log::warning('Cashfree webhook: refund event missing data', ['outcome' => $outcome]);

            return;
        }

        // Cashfree nests the refund entity under data.refund.
        $refund = $data->refund ?? $data;

        if (! is_object($refund)) {
            Log::warning('Cashfree webhook: refund event missing refund data', ['outcome' => $outcome]);

            return;
        }

        $this->refundService->reconcileRefundWebhook(
            json_decode(json_encode($refund), true) ?: [],
            $outcome
        );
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

        if (! $booking) {
            return;
        }

        $paymentId = $this->webhookPaymentId($eventData);

        $applied = DB::transaction(function () use ($booking, $orderId, $paymentId): bool {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            // Expiry is a terminal gateway outcome. It may only be applied to a
            // booking that is still awaiting a payment result, and an ignored
            // event must not leave a history or audit trail behind.
            if (! $lockedBooking || in_array($lockedBooking->payment_status, self::TERMINAL_PAYMENT_STATUSES, true)) {
                return false;
            }

            // Keep the workflow status valid; only payment_status reflects
            // expiry. The transition service is the single owner of the
            // payment status vocabulary.
            try {
                $this->paymentTransitionService->transition(
                    $lockedBooking,
                    PaymentTransitionService::STATUS_EXPIRED,
                    null,
                    'Cashfree order '.$orderId.' expired before the payment completed.'
                );
            } catch (\InvalidArgumentException $exception) {
                Log::info('Cashfree order expiry ignored', [
                    'booking_id' => $lockedBooking->id,
                    'payment_status' => $lockedBooking->payment_status,
                    'reason' => $exception->getMessage(),
                ]);

                return false;
            }

            $this->markPendingTransactionTerminal(
                $lockedBooking,
                $orderId,
                $paymentId,
                PaymentTransaction::STATUS_EXPIRED
            );

            return true;
        });

        if (! $applied) {
            return;
        }

        Log::info('Order expired processed via webhook', [
            'booking_id' => $booking->id,
            'tracking_code' => $booking->tracking_code,
        ]);
    }

    /**
     * Mark the pending transaction that belongs to this booking and gateway
     * order as failed or expired. Transactions that already settled are never
     * rewritten: a late gateway event cannot undo a confirmed payment.
     */
    protected function markPendingTransactionTerminal(
        Booking $booking,
        string $gatewayOrderId,
        ?string $gatewayPaymentId,
        string $status
    ): void {
        $query = PaymentTransaction::where('booking_id', $booking->id)
            ->where('gateway_order_id', $gatewayOrderId)
            ->where('status', PaymentTransaction::STATUS_PENDING);

        if ($gatewayPaymentId !== null && $gatewayPaymentId !== '') {
            $query->where(function ($builder) use ($gatewayPaymentId): void {
                $builder->whereNull('gateway_payment_id')
                    ->orWhere('gateway_payment_id', $gatewayPaymentId);
            });
        }

        $query->update(['status' => $status]);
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

        $this->markBookingPaid(
            $booking,
            (string) ($status['payment_id'] ?? $paymentId),
            (string) ($status['order_id'] ?? $booking->cashfree_order_id),
            $status['payment_amount'] ?? null,
            isset($status['payment_currency']) ? (string) $status['payment_currency'] : null
        );
    }

    /**
     * Mark a booking paid exactly once and ensure its receipt exists.
     */
    protected function markBookingPaid(
        Booking $booking,
        ?string $paymentId,
        ?string $gatewayOrderId = null,
        mixed $gatewayAmount = null,
        ?string $gatewayCurrency = null
    ): bool {
        return DB::transaction(function () use ($booking, $paymentId, $gatewayOrderId, $gatewayAmount, $gatewayCurrency): bool {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (! $lockedBooking) {
                return false;
            }

            // A reconciliation state is intentionally sticky. A later gateway
            // event must not silently clear an unresolved mismatch or replay
            // paid-side effects without an explicit operator resolution.
            if ($lockedBooking->payment_status === Booking::PAYMENT_STATUS_RECONCILIATION_REQUIRED) {
                Log::warning('Payment success ignored while reconciliation is required', [
                    'booking_id' => $lockedBooking->id,
                    'tracking_code' => $lockedBooking->tracking_code,
                    'gateway_order_id' => $gatewayOrderId,
                    'gateway_payment_id' => $paymentId,
                ]);

                return false;
            }

            $mismatches = $this->paymentEvidenceMismatches(
                $lockedBooking,
                $paymentId,
                $gatewayOrderId,
                $gatewayAmount,
                $gatewayCurrency
            );

            if ($mismatches !== []) {
                $this->markPaymentReconciliationLocked(
                    $lockedBooking,
                    'Payment evidence mismatch: '.implode(', ', $mismatches).'.'
                );

                return false;
            }

            if ($lockedBooking->payment_status === Booking::PAYMENT_STATUS_PAID) {
                return true;
            }

            $pricing = $this->bookingPricingSnapshot($lockedBooking, $lockedBooking->quotation);

            $lockedBooking->update([
                'payment_status' => Booking::PAYMENT_STATUS_PAID,
                'payment_id' => $paymentId,
                'paid_at' => now(),
                'payment_confirmed_at' => now(),
            ]);

            // Update the transaction that is bound to this booking and gateway
            // order. A transaction from another booking can never confirm it.
            $txn = $this->findPaymentTransaction($lockedBooking, $gatewayOrderId, $paymentId);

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

            // Business ledger entries use the accepted snapshot (govt fee never
            // becomes revenue), not mutable service or quotation values.
            $this->recordLedgerEntries(
                $lockedBooking,
                $pricing,
                (float) $lockedBooking->total_amount,
                (string) $paymentId
            );

            $this->receiptService->generateAndStoreReceipt($lockedBooking);

            return true;
        });
    }

    /**
     * @return array<int, string>
     */
    protected function paymentEvidenceMismatches(
        Booking $booking,
        ?string $paymentId,
        ?string $gatewayOrderId,
        mixed $gatewayAmount,
        ?string $gatewayCurrency
    ): array {
        $mismatches = [];
        $snapshot = json_decode((string) $booking->quotation_snapshot, true);
        $hasSnapshot = is_array($snapshot) && array_key_exists('total_payable', $snapshot);

        $expectedAmount = $hasSnapshot
            ? (float) $snapshot['total_payable']
            : (float) $booking->total_amount;
        $expectedCurrency = $hasSnapshot
            ? strtoupper((string) ($snapshot['currency'] ?? 'INR'))
            : 'INR';

        if ($hasSnapshot && abs((float) $booking->total_amount - $expectedAmount) > self::AMOUNT_TOLERANCE) {
            $mismatches[] = 'booking total does not match the accepted pricing snapshot';
        }

        $isDuplicatePaidWebhook = $booking->payment_status === Booking::PAYMENT_STATUS_PAID
            && $gatewayAmount === null
            && $gatewayCurrency === null;

        if ($isDuplicatePaidWebhook) {
            return $mismatches;
        }

        if ($gatewayOrderId === '' || $gatewayOrderId === null || $booking->cashfree_order_id !== $gatewayOrderId) {
            $mismatches[] = 'gateway order id';
        }

        if ($paymentId === '' || $paymentId === null) {
            $mismatches[] = 'gateway payment id';
        }

        if ($booking->payment_id && $paymentId !== $booking->payment_id) {
            $mismatches[] = 'booking payment id';
        }

        if ($gatewayAmount === null) {
            $mismatches[] = 'gateway amount';
        } elseif (abs((float) $gatewayAmount - $expectedAmount) > self::AMOUNT_TOLERANCE) {
            $mismatches[] = 'amount';
        }

        if ($gatewayCurrency === null || $gatewayCurrency === '') {
            $mismatches[] = 'gateway currency';
        } elseif (strtoupper($gatewayCurrency) !== $expectedCurrency) {
            $mismatches[] = 'currency';
        }

        if ($booking->payment_status === Booking::PAYMENT_STATUS_PAID) {
            return array_values(array_unique($mismatches));
        }

        $transaction = $this->findPaymentTransaction($booking, $gatewayOrderId, $paymentId);

        if (! $transaction) {
            $mismatches[] = 'payment transaction association';

            return array_values(array_unique($mismatches));
        }

        if (! in_array($transaction->status, [
            PaymentTransaction::STATUS_PENDING,
            PaymentTransaction::STATUS_SUCCESS,
        ], true)) {
            $mismatches[] = 'payment transaction status';
        }

        if ($transaction->gateway_payment_id && $transaction->gateway_payment_id !== $paymentId) {
            $mismatches[] = 'transaction payment id';
        }

        if (abs((float) $transaction->amount - $expectedAmount) > self::AMOUNT_TOLERANCE) {
            $mismatches[] = 'transaction amount';
        }

        if (strtoupper((string) $transaction->currency) !== $expectedCurrency) {
            $mismatches[] = 'transaction currency';
        }

        return array_values(array_unique($mismatches));
    }

    protected function findPaymentTransaction(
        Booking $booking,
        ?string $gatewayOrderId,
        ?string $paymentId
    ): ?PaymentTransaction {
        if (! $gatewayOrderId) {
            return null;
        }

        $query = PaymentTransaction::where('booking_id', $booking->id)
            ->where('gateway_order_id', $gatewayOrderId);

        if ($paymentId) {
            $exact = (clone $query)->where('gateway_payment_id', $paymentId)
                ->orderByDesc('id')
                ->first();

            if ($exact) {
                return $exact;
            }
        }

        return (clone $query)
            ->whereIn('status', [PaymentTransaction::STATUS_PENDING, PaymentTransaction::STATUS_SUCCESS])
            ->orderByDesc('id')
            ->first();
    }

    protected function markPaymentReconciliationLocked(Booking $booking, string $reason): void
    {
        if ($booking->payment_status === PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED) {
            return;
        }

        $fromStatus = $booking->payment_status;
        $booking->update([
            'payment_status' => PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
        ]);

        $this->recordBookingStatusHistory(
            $booking,
            $fromStatus,
            PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
            'system',
            null,
            'System',
            $reason
        );

        $this->audit->log(
            'payment.reconciliation_required',
            $booking,
            "Payment for booking {$booking->tracking_code} requires reconciliation.",
            [
                'booking_id' => $booking->id,
                'from_status' => $fromStatus,
                'to_status' => PaymentTransitionService::STATUS_RECONCILIATION_REQUIRED,
                'reason' => $reason,
            ]
        );
    }

    protected function markPaymentReconciliation(Booking $booking, string $reason): void
    {
        DB::transaction(function () use ($booking, $reason): void {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if ($lockedBooking) {
                $this->markPaymentReconciliationLocked($lockedBooking, $reason);
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function bookingPricingSnapshot(Booking $booking, ?Quotation $quotation = null): array
    {
        $snapshot = json_decode((string) $booking->quotation_snapshot, true);

        if (is_array($snapshot) && array_key_exists('total_payable', $snapshot)) {
            return $snapshot;
        }

        if ($quotation) {
            return $quotation->getPricingBreakdown();
        }

        return [
            'government_fee' => 0.00,
            'cafe_service_charge' => (float) $booking->total_amount,
            'additional_charges' => 0.00,
            'tax_amount' => 0.00,
            'discount_amount' => 0.00,
            'total_payable' => (float) $booking->total_amount,
            'currency' => 'INR',
        ];
    }

    /**
     * Compare the booking total against the frozen accepted pricing snapshot.
     *
     * @return array<int, string>
     */
    protected function bookingSnapshotMismatches(Booking $booking): array
    {
        $mismatches = [];
        $snapshot = json_decode((string) $booking->quotation_snapshot, true);

        if (! is_array($snapshot) || ! array_key_exists('total_payable', $snapshot)) {
            return $mismatches;
        }

        $expectedAmount = (float) $snapshot['total_payable'];

        if (abs((float) $booking->total_amount - $expectedAmount) > self::AMOUNT_TOLERANCE) {
            $mismatches[] = 'booking total';
        }

        return $mismatches;
    }

    /**
     * Compare the accepted quotation's current pricing against the frozen
     * booking snapshot. A quotation edited after the customer accepted it
     * must never be charged without an operator resolving the difference.
     *
     * The snapshot is the payment contract and it identifies the quotation it
     * was frozen from by reference number. Only that quotation is compared: a
     * booking linked to a different quotation is a legacy or inconsistent
     * linkage, not a post-acceptance edit, and the compatibility fallback
     * applies to it.
     *
     * Legacy bookings without a frozen snapshot also keep the compatibility
     * fallback: the live quotation pricing is used as it stands.
     *
     * @return array<int, string>
     */
    protected function acceptedQuotationMismatches(Booking $booking, ?Quotation $quotation): array
    {
        $mismatches = [];

        if (! $quotation || ! $quotation->isAccepted()) {
            return $mismatches;
        }

        $snapshot = json_decode((string) $booking->quotation_snapshot, true);

        if (! is_array($snapshot) || ! array_key_exists('total_payable', $snapshot)) {
            return $mismatches;
        }

        $snapshotReference = trim((string) ($snapshot['reference_number'] ?? ''));

        if ($snapshotReference !== '' && $snapshotReference !== (string) $quotation->reference_number) {
            return $mismatches;
        }

        $current = $quotation->getPricingBreakdown();
        $expectedAmount = (float) $snapshot['total_payable'];
        $expectedCurrency = strtoupper((string) ($snapshot['currency'] ?? 'INR'));

        if (abs((float) $current['total_payable'] - $expectedAmount) > self::AMOUNT_TOLERANCE) {
            $mismatches[] = 'quotation total';
        }

        if (strtoupper((string) ($current['currency'] ?? 'INR')) !== $expectedCurrency) {
            $mismatches[] = 'quotation currency';
        }

        return $mismatches;
    }

    protected function recordLedgerEntries(
        Booking $booking,
        array $pricing,
        float $totalAmount,
        string $reference
    ): void {
        $govtFee = (float) ($pricing['government_fee'] ?? 0);
        $cafeCharge = (float) ($pricing['cafe_service_charge'] ?? $booking->total_amount);
        $tax = (float) ($pricing['tax_amount'] ?? 0);

        BusinessLedgerEntry::firstOrCreate([
            'booking_id' => $booking->id,
            'entry_type' => BusinessLedgerEntry::TYPE_CUSTOMER_PAYMENT,
            'reference' => $reference,
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
        ], [
            'quotation_id' => $booking->quotation_id,
            'customer_id' => $booking->user_id,
            'amount' => $totalAmount,
            'currency' => strtoupper((string) ($pricing['currency'] ?? 'INR')),
            'description' => 'Customer payment received for booking '.$booking->tracking_code,
            'recorded_at' => now(),
            'recorded_by' => null,
        ]);

        if ($govtFee > 0) {
            BusinessLedgerEntry::firstOrCreate([
                'booking_id' => $booking->id,
                'entry_type' => BusinessLedgerEntry::TYPE_GOV_FEE_COLLECTED,
                'reference' => $reference,
                'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            ], [
                'quotation_id' => $booking->quotation_id,
                'customer_id' => $booking->user_id,
                'amount' => $govtFee,
                'currency' => strtoupper((string) ($pricing['currency'] ?? 'INR')),
                'description' => 'Government fee collected (not Digital Cafe revenue) - booking '.$booking->tracking_code,
                'recorded_at' => now(),
                'recorded_by' => null,
            ]);
        }

        if ($cafeCharge > 0) {
            BusinessLedgerEntry::firstOrCreate([
                'booking_id' => $booking->id,
                'entry_type' => BusinessLedgerEntry::TYPE_CAFE_REVENUE,
                'reference' => $reference,
                'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            ], [
                'quotation_id' => $booking->quotation_id,
                'customer_id' => $booking->user_id,
                'amount' => $cafeCharge,
                'currency' => strtoupper((string) ($pricing['currency'] ?? 'INR')),
                'description' => 'Digital Cafe service revenue - booking '.$booking->tracking_code,
                'recorded_at' => now(),
                'recorded_by' => null,
            ]);
        }

        if ($tax > 0) {
            BusinessLedgerEntry::firstOrCreate([
                'booking_id' => $booking->id,
                'entry_type' => BusinessLedgerEntry::TYPE_TAX_LIABILITY,
                'reference' => $reference,
                'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            ], [
                'quotation_id' => $booking->quotation_id,
                'customer_id' => $booking->user_id,
                'amount' => $tax,
                'currency' => strtoupper((string) ($pricing['currency'] ?? 'INR')),
                'description' => 'Tax liability - booking '.$booking->tracking_code,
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

            $pricing = $this->bookingPricingSnapshot($lockedBooking, $quotation);
            $snapshotMismatches = array_merge(
                $this->bookingSnapshotMismatches($lockedBooking),
                $this->acceptedQuotationMismatches($lockedBooking, $quotation)
            );

            if ($snapshotMismatches !== []) {
                $this->markPaymentReconciliationLocked(
                    $lockedBooking,
                    'Zero-amount payment blocked because the accepted pricing snapshot diverged: '.implode(', ', $snapshotMismatches).'.'
                );

                return response()->json([
                    'error' => 'This booking requires administrator reconciliation before payment can be processed.',
                ], 409);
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
            $this->recordLedgerEntries($lockedBooking, $pricing, 0.00, 'zero_amount_'.$lockedBooking->tracking_code);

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

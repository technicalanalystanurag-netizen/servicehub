<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\OperatorBooking;
use App\Services\CashfreeService;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function __construct(
        protected CashfreeService $cashfreeService,
        protected ReceiptService $receiptService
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

        if ($booking->payment_status === 'paid') {
            return response()->json(['error' => 'Payment already completed'], 400);
        }

        // Validate amount
        $amount = (float) $booking->total_amount;
        if ($amount <= 0) {
            return response()->json(['error' => 'Invalid amount'], 400);
        }

        try {
            DB::beginTransaction();

            // Create Cashfree order
            $orderData = [
                'order_id' => $booking->tracking_code,
                'order_amount' => (float) $booking->total_amount,
                'order_currency' => 'INR',
                'customer_id' => 'cust_'.($booking->user_id ?? 'guest_'.Str::random(8)),
                'customer_phone' => $booking->whatsapp_number,
                'customer_email' => $booking->user?->email ?? null,
                'return_url' => route('payment.return', ['booking' => $booking]),
                'notify_url' => route('payment.webhook'),
                'order_meta' => [
                    'payment_methods' => ['upi', 'card', 'netbanking', 'wallet'],
                ],
            ];

            $cashfreeOrder = $this->cashfreeService->createOrder($orderData);

            // Update booking with Cashfree order ID
            $booking->update([
                'cashfree_order_id' => $cashfreeOrder['cf_order_id'],
                'payment_session_id' => $cashfreeOrder['payment_session_id'],
            ]);

            DB::commit();

            // Initiate payment to get payment link
            $paymentResult = $this->cashfreeService->initiatePayment([
                'order_id' => $cashfreeOrder['cf_order_id'],
                'payment_method' => [
                    'type' => 'upi', // Default to UPI, user can choose on Cashfree page
                ],
                'customer_details' => [
                    'customer_id' => $orderData['customer_id'],
                    'customer_phone' => $orderData['customer_phone'],
                    'customer_email' => $orderData['customer_email'],
                ],
            ]);

            return response()->json([
                'success' => true,
                'payment_link' => $paymentResult['payment_link'] ?? null,
                'payment_session_id' => $cashfreeOrder['payment_session_id'],
                'cf_order_id' => $cashfreeOrder['cf_order_id'],
                'message' => 'Payment initiated. Redirecting to payment gateway...',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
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
     * Handle return from Cashfree payment page
     */
    public function return(Request $request): RedirectResponse
    {
        $orderId = $request->query('order_id');
        $paymentId = $request->query('payment_id');
        $paymentStatus = $request->query('payment_status');

        $booking = Booking::where('cashfree_order_id', $orderId)->first();

        if (! $booking) {
            return redirect()->route('orders.track', ['code' => $orderId])
                ->with('error', 'Booking not found for this payment');
        }

        if ($paymentStatus === 'SUCCESS') {
            // Update booking status
            $booking->update([
                'payment_status' => 'paid',
                'status' => 'pending', // Awaiting operator assignment
                'payment_id' => $paymentId,
                'paid_at' => now(),
            ]);

            // Generate receipt
            $this->receiptService->generateAndStoreReceipt($booking);

            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('success', 'Payment successful! Your receipt has been generated.')
                ->with('whatsapp_url', $this->generateWhatsAppUrl($booking));
        } else {
            $booking->update([
                'payment_status' => 'failed',
            ]);

            return redirect()->route('orders.track', ['code' => $booking->tracking_code])
                ->with('error', 'Payment failed or was cancelled. Please try again.');
        }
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

            // Handle different event types
            switch ($webhookEvent->type) {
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
        $orderId = $eventData->order_id ?? null;
        $paymentId = $eventData->payment_id ?? $eventData->cf_payment_id ?? null;

        if (! $orderId) {
            Log::warning('Cashfree webhook: PAYMENT_SUCCESS missing order_id');

            return;
        }

        $booking = Booking::where('cashfree_order_id', $orderId)->first();

        if (! $booking) {
            Log::warning('Cashfree webhook: Booking not found for order', ['order_id' => $orderId]);

            return;
        }

        // Update booking status
        $booking->update([
            'payment_status' => 'paid',
            'status' => 'pending', // Awaiting operator assignment
            'payment_id' => $paymentId,
            'paid_at' => now(),
        ]);

        // Generate and store receipt
        app(ReceiptService::class)->generateAndStoreReceipt($booking);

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
        $orderId = $eventData->order_id ?? null;

        if (! $orderId) {
            return;
        }

        $booking = Booking::where('cashfree_order_id', $orderId)->first();

        if (! $booking) {
            return;
        }

        $booking->update([
            'payment_status' => 'failed',
            'status' => 'payment_failed',
        ]);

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
        $orderId = $eventData->order_id ?? null;

        if (! $orderId) {
            return;
        }

        $booking = Booking::where('cashfree_order_id', $orderId)->first();

        if (! $booking) {
            return;
        }

        $booking->update([
            'payment_status' => 'expired',
            'status' => 'payment_expired',
        ]);

        Log::info('Order expired processed via webhook', [
            'booking_id' => $booking->id,
            'tracking_code' => $booking->tracking_code,
        ]);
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

        // Guest with tracking code (check via session or query param)
        if (! auth()->check() && ! session('operator_id') && ! auth()->guard('provider')->check()) {
            // Allow if they have the tracking code in session or recent query
            $trackingCode = session('tracking_code') ?? request()->query('code');
            if ($trackingCode && $booking->tracking_code === $trackingCode) {
                return true;
            }
        }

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
}

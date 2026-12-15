<?php

namespace App\Services;

use Cashfree\Cashfree;
use Cashfree\Model\CreateOrderRequest;
use Cashfree\Model\CreateOrderRequestOrderMeta;
use Cashfree\Model\CustomerDetails;
use Cashfree\Model\OrderCreateRefundRequest;
use Cashfree\PGWebhookEvent;
use Exception;
use Illuminate\Support\Facades\Log;

class CashfreeService
{
    protected Cashfree $cashfree;

    protected string $clientId;

    protected string $clientSecret;

    protected int $environment;

    public function __construct()
    {
        $this->clientId = config('services.cashfree.client_id');
        $this->clientSecret = config('services.cashfree.client_secret');
        // The Cashfree SDK exposes the environment values as instance properties
        // (0 = sandbox, 1 = production), not as class constants.
        $this->environment = config('services.cashfree.environment') === 'production' ? 1 : 0;

        $this->cashfree = new Cashfree(
            $this->environment,
            $this->clientId,
            $this->clientSecret,
            '', // XPartnerApiKey
            '', // XPartnerMerchantId
            '', // XClientSignature
            false // XEnableErrorAnalytics: the SDK's analytics block is broken
            // (undefined $env) and reports to a hardcoded Sentry DSN.
        );
    }

    /**
     * Create a payment order in Cashfree
     *
     * @param  array  $orderData  [
     *                            'order_id' => string,           // Our internal order/booking ID (TDP-XXXX-XXXX)
     *                            'order_amount' => float,        // Amount in rupees
     *                            'order_currency' => string,     // 'INR'
     *                            'customer_id' => string,        // Unique customer identifier
     *                            'customer_phone' => string,     // Phone number
     *                            'customer_email' => string,     // Email (optional)
     *                            'return_url' => string,         // Return URL after payment
     *                            'notify_url' => string,         // Webhook URL
     *                            'order_meta' => array,          // Additional metadata
     *                            ]
     * @return array ['order_id' => string, 'payment_session_id' => string, 'cf_order_id' => string]
     */
    public function createOrder(array $orderData): array
    {
        try {
            $orderMeta = null;
            if (! empty($orderData['order_meta'])) {
                $orderMeta = new CreateOrderRequestOrderMeta;
                $orderMeta->setReturnUrl($orderData['return_url']);
                $orderMeta->setNotifyUrl($orderData['notify_url']);
                if (! empty($orderData['order_meta']['payment_methods'])) {
                    $orderMeta->setPaymentMethods($orderData['order_meta']['payment_methods']);
                }
            }

            // SDK v6 takes a CustomerDetails object; the old flat
            // setCustomerId()/setCustomerPhone() setters do not exist.
            $customerDetails = new CustomerDetails([
                'customer_id' => $orderData['customer_id'],
                'customer_phone' => $orderData['customer_phone'],
                'customer_email' => $orderData['customer_email'] ?? null,
            ]);

            $createOrderRequest = new CreateOrderRequest;
            $createOrderRequest->setOrderId($orderData['order_id']);
            $createOrderRequest->setOrderAmount($orderData['order_amount']);
            $createOrderRequest->setOrderCurrency($orderData['order_currency'] ?? 'INR');
            $createOrderRequest->setCustomerDetails($customerDetails);

            if ($orderMeta) {
                $createOrderRequest->setOrderMeta($orderMeta);
            }

            $response = $this->cashfree->PGCreateOrder($createOrderRequest);

            // Response is array [data, statusCode, headers]
            $data = $response[0];

            Log::info('Cashfree order created', [
                'order_id' => $orderData['order_id'],
                'cf_order_id' => $data->getOrderId() ?? $data->getCfOrderId(),
                'payment_session_id' => $data->getPaymentSessionId(),
            ]);

            return [
                'order_id' => $orderData['order_id'],
                'cf_order_id' => $data->getOrderId() ?? $data->getCfOrderId(),
                'payment_session_id' => $data->getPaymentSessionId(),
            ];

        } catch (Exception $e) {
            Log::error('Cashfree order creation failed', [
                'order_id' => $orderData['order_id'] ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Initiate payment for an existing order
     *
     * @param  array  $paymentData  [
     *                              'order_id' => string,           // Cashfree order ID
     *                              'payment_method' => array,      // Payment method configuration
     *                              'customer_details' => array,    // Customer details for payment
     *                              ]
     * @return array Payment response with payment link/session
     */
    public function initiatePayment(array $paymentData): array
    {
        // Cashfree's current flow does not return a hosted payment link from the
        // server. The browser opens the hosted checkout with the payment session
        // id and the Cashfree JS SDK (see the quotation view). This method only
        // returns the session information the browser needs.
        $sessionId = $paymentData['payment_session_id'] ?? null;

        if (! $sessionId) {
            throw new Exception('A payment_session_id is required to open the Cashfree checkout.');
        }

        return [
            'payment_session_id' => $sessionId,
            'payment_status' => 'PENDING',
            'payment_link' => null,
        ];
    }

    /**
     * Fetch payment status for an order
     */
    public function fetchPaymentStatus(string $orderId, string $paymentId): array
    {
        try {
            $response = $this->cashfree->PGOrderFetchPayment($orderId, $paymentId);
            $data = $response[0];

            return [
                'payment_id' => $data->getCfPaymentId(),
                'order_id' => $data->getOrderId(),
                'payment_status' => $data->getPaymentStatus(),
                'payment_amount' => $data->getPaymentAmount(),
                'payment_currency' => $data->getPaymentCurrency(),
                'payment_time' => $data->getPaymentTime(),
                'bank_ref' => $data->getBankReference(),
                'payment_method' => $data->getPaymentMethod(),
            ];
        } catch (Exception $e) {
            Log::error('Cashfree fetch payment status failed', [
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Fetch all payments for an order
     */
    public function fetchOrderPayments(string $orderId): array
    {
        try {
            $response = $this->cashfree->PGOrderFetchPayments($orderId);
            $data = $response[0];

            $payments = [];
            foreach ($data as $payment) {
                $payments[] = [
                    'payment_id' => $payment->getCfPaymentId(),
                    'order_id' => $payment->getOrderId(),
                    'payment_status' => $payment->getPaymentStatus(),
                    'payment_amount' => $payment->getPaymentAmount(),
                    'payment_time' => $payment->getPaymentTime(),
                    'bank_ref' => $payment->getBankReference(),
                    'payment_method' => $payment->getPaymentMethod(),
                ];
            }

            return $payments;
        } catch (Exception $e) {
            Log::error('Cashfree fetch order payments failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $signature, string $rawBody, string $timestamp): PGWebhookEvent
    {
        return $this->cashfree->PGVerifyWebhookSignature($signature, $rawBody, $timestamp);
    }

    /**
     * Create a refund against a captured Cashfree order.
     *
     * The merchant refund id doubles as the idempotency key so retries cannot
     * create a second payout for the same internal refund.
     *
     * @return array<string, mixed>
     */
    public function createRefund(string $orderId, string $paymentId, float $amount, string $refundId): array
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Refund amount must be greater than zero.');
        }

        if ($refundId === '' || strlen($refundId) > 40) {
            throw new \InvalidArgumentException('Refund id must contain between 1 and 40 characters.');
        }

        try {
            $request = new OrderCreateRefundRequest;
            $request->setRefundAmount($amount);
            $request->setRefundId($refundId);
            $request->setRefundNote('ServiceHub booking refund');
            $request->setRefundSpeed(OrderCreateRefundRequest::REFUND_SPEED_STANDARD);

            $response = $this->cashfree->PGOrderCreateRefund(
                $orderId,
                $request,
                null,
                $refundId
            );

            $refund = $this->normalizeRefund($response[0]);

            if (($refund['payment_id'] ?? null) !== null && $refund['payment_id'] !== $paymentId) {
                throw new \UnexpectedValueException('Cashfree refund response does not match the captured payment.');
            }

            Log::info('Cashfree refund created', [
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'refund_id' => $refund['refund_id'],
                'cf_refund_id' => $refund['cf_refund_id'],
                'amount' => $refund['refund_amount'],
                'currency' => $refund['refund_currency'],
                'refund_status' => $refund['refund_status'],
            ]);

            return $refund;
        } catch (Exception $e) {
            Log::error('Cashfree refund creation failed', [
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'amount' => $amount,
                'refund_id' => $refundId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Fetch the authoritative status of a refund by its merchant refund id.
     *
     * @return array<string, mixed>
     */
    public function fetchRefundStatus(string $orderId, string $refundId): array
    {
        try {
            $response = $this->cashfree->PGOrderFetchRefund($orderId, $refundId, null, null);

            return $this->normalizeRefund($response[0]);
        } catch (Exception $e) {
            Log::error('Cashfree refund status fetch failed', [
                'order_id' => $orderId,
                'refund_id' => $refundId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalizeRefund(object $refund): array
    {
        return [
            'refund_id' => $refund->getRefundId(),
            'cf_refund_id' => $refund->getCfRefundId(),
            'payment_id' => $refund->getCfPaymentId(),
            'order_id' => $refund->getOrderId(),
            'refund_amount' => (float) $refund->getRefundAmount(),
            'refund_currency' => $refund->getRefundCurrency(),
            'refund_status' => strtoupper((string) $refund->getRefundStatus()),
            'status_description' => $refund->getStatusDescription(),
        ];
    }

    /**
     * Get the Cashfree client for advanced usage
     */
    public function getClient(): Cashfree
    {
        return $this->cashfree;
    }
}

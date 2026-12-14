<?php

namespace App\Services;

use Cashfree\Cashfree;
use Cashfree\Model\CreateOrderRequest;
use Cashfree\Model\CreateOrderRequestOrderMeta;
use Cashfree\Model\PayOrderRequest;
use Cashfree\Model\PayOrderRequestPaymentMethod;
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

            $createOrderRequest = new CreateOrderRequest;
            $createOrderRequest->setOrderId($orderData['order_id']);
            $createOrderRequest->setOrderAmount($orderData['order_amount']);
            $createOrderRequest->setOrderCurrency($orderData['order_currency'] ?? 'INR');
            $createOrderRequest->setCustomerId($orderData['customer_id']);
            $createOrderRequest->setCustomerPhone($orderData['customer_phone']);

            if (! empty($orderData['customer_email'])) {
                $createOrderRequest->setCustomerEmail($orderData['customer_email']);
            }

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
        try {
            $payOrderRequest = new PayOrderRequest;
            $payOrderRequest->setOrderId($paymentData['order_id']);

            $paymentMethod = new PayOrderRequestPaymentMethod;
            // Configure payment method based on type
            if (! empty($paymentData['payment_method']['type'])) {
                $paymentMethod->setType($paymentData['payment_method']['type']);
            }
            if (! empty($paymentData['payment_method']['upi'])) {
                $paymentMethod->setUpi($paymentData['payment_method']['upi']);
            }
            if (! empty($paymentData['payment_method']['card'])) {
                $paymentMethod->setCard($paymentData['payment_method']['card']);
            }
            if (! empty($paymentData['payment_method']['netbanking'])) {
                $paymentMethod->setNetbanking($paymentData['payment_method']['netbanking']);
            }
            if (! empty($paymentData['payment_method']['wallet'])) {
                $paymentMethod->setWallet($paymentData['payment_method']['wallet']);
            }

            $payOrderRequest->setPaymentMethod($paymentMethod);

            // Add customer details if provided
            if (! empty($paymentData['customer_details'])) {
                $payOrderRequest->setCustomerDetails($paymentData['customer_details']);
            }

            $response = $this->cashfree->PGPayOrder($payOrderRequest);
            $data = $response[0];

            Log::info('Cashfree payment initiated', [
                'order_id' => $paymentData['order_id'],
                'payment_id' => $data->getCfPaymentId() ?? $data->getPaymentId(),
                'payment_status' => $data->getPaymentStatus(),
            ]);

            return [
                'payment_id' => $data->getCfPaymentId() ?? $data->getPaymentId(),
                'payment_status' => $data->getPaymentStatus(),
                'payment_link' => $data->getPaymentLink(),
                'bank_ref' => $data->getBankRef(),
            ];

        } catch (Exception $e) {
            Log::error('Cashfree payment initiation failed', [
                'order_id' => $paymentData['order_id'] ?? 'unknown',
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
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
                'payment_id' => $data->getCfPaymentId() ?? $data->getPaymentId(),
                'order_id' => $data->getOrderId(),
                'payment_status' => $data->getPaymentStatus(),
                'payment_amount' => $data->getPaymentAmount(),
                'payment_time' => $data->getPaymentTime(),
                'bank_ref' => $data->getBankRef(),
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
                    'payment_id' => $payment->getCfPaymentId() ?? $payment->getPaymentId(),
                    'order_id' => $payment->getOrderId(),
                    'payment_status' => $payment->getPaymentStatus(),
                    'payment_amount' => $payment->getPaymentAmount(),
                    'payment_time' => $payment->getPaymentTime(),
                    'bank_ref' => $payment->getBankRef(),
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
     * Create refund for a payment
     */
    public function createRefund(string $orderId, string $paymentId, float $amount, string $refundId): array
    {
        try {
            // This would use the refund API if needed
            // For now, throw not implemented
            throw new Exception('Refund functionality not yet implemented');
        } catch (Exception $e) {
            Log::error('Cashfree refund failed', [
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'amount' => $amount,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get the Cashfree client for advanced usage
     */
    public function getClient(): Cashfree
    {
        return $this->cashfree;
    }
}

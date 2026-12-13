<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppCloudApiService
{
    protected string $apiVersion;

    protected string $phoneNumberId;

    protected string $accessToken;

    protected string $businessAccountId;

    protected string $adminNumber;

    protected string $notificationTemplate;

    public function __construct()
    {
        $this->apiVersion = config('services.whatsapp.api_version', 'v22.0');
        $this->phoneNumberId = config('services.whatsapp.phone_number_id', '');
        $this->businessAccountId = config('services.whatsapp.business_account_id', '');
        $this->accessToken = config('services.whatsapp.access_token', '');
        $this->adminNumber = config('services.whatsapp.admin_number', '+917991682074');
        $this->notificationTemplate = config('services.whatsapp.notification_template', '');
    }

    /**
     * Check if WhatsApp is properly configured.
     */
    public function isConfigured(): bool
    {
        return ! empty($this->accessToken)
            && ! empty($this->phoneNumberId)
            && ! empty($this->notificationTemplate);
    }

    /**
     * Send a WhatsApp template notification to the admin about a new booking.
     */
    public function sendNewApplicationNotification(Booking $booking): array
    {
        if (! $this->isConfigured()) {
            Log::warning('WhatsApp Cloud API is not configured. Skipping WhatsApp notification for order '.$booking->tracking_code);

            return [
                'success' => false,
                'error' => 'WhatsApp not configured',
                'channel' => 'whatsapp',
                'recipient' => $this->adminNumber,
                'order_id' => $booking->tracking_code,
            ];
        }

        $service = $booking->service;
        $category = $service?->category;

        $components = [
            [
                'type' => 'body',
                'parameters' => [
                    ['type' => 'text', 'text' => $booking->tracking_code],
                    ['type' => 'text', 'text' => $booking->customer_name],
                    ['type' => 'text', 'text' => $service?->name ?? 'Custom Task'],
                    ['type' => 'text', 'text' => $booking->whatsapp_number],
                    ['type' => 'text', 'text' => $booking->booking_date.' '.$booking->booking_time],
                    ['type' => 'text', 'text' => ucfirst(str_replace('_', ' ', $booking->status))],
                ],
            ],
        ];

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->accessToken,
                    'Content-Type' => 'application/json',
                ])
                ->post('https://graph.facebook.com/'.$this->apiVersion.'/'.$this->phoneNumberId.'/messages', [
                    'messaging_product' => 'whatsapp',
                    'to' => $this->adminNumber,
                    'type' => 'template',
                    'template' => [
                        'name' => $this->notificationTemplate,
                        'language' => ['code' => 'en_US'],
                        'components' => $components,
                    ],
                ]);

            $data = $response->json();

            if ($response->successful() && isset($data['messages'][0]['id'])) {
                Log::info('WhatsApp notification sent for order '.$booking->tracking_code, [
                    'message_id' => $data['messages'][0]['id'],
                    'recipient' => $this->adminNumber,
                ]);

                return [
                    'success' => true,
                    'provider_reference' => $data['messages'][0]['id'],
                    'channel' => 'whatsapp',
                    'recipient' => $this->adminNumber,
                    'order_id' => $booking->tracking_code,
                    'delivery_status' => 'sent',
                ];
            }

            Log::error('WhatsApp API error for order '.$booking->tracking_code, [
                'status' => $response->status(),
                'response' => $data,
            ]);

            return [
                'success' => false,
                'error' => isset($data['error']['message']) ? $data['error']['message'] : 'Unknown WhatsApp API error',
                'channel' => 'whatsapp',
                'recipient' => $this->adminNumber,
                'order_id' => $booking->tracking_code,
                'delivery_status' => 'failed',
            ];
        } catch (\Exception $e) {
            Log::error('WhatsApp exception for order '.$booking->tracking_code, [
                'exception' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'channel' => 'whatsapp',
                'recipient' => $this->adminNumber,
                'order_id' => $booking->tracking_code,
                'delivery_status' => 'failed',
            ];
        }
    }
}

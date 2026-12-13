<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Log;

class AdminNotificationService
{
    protected WhatsAppCloudApiService $whatsapp;

    public function __construct(WhatsAppCloudApiService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    /**
     * Handle admin notifications for a new application.
     * Only called after the booking is successfully saved in the database.
     * Note: Admin email with document attachments is now handled by
     * BookingNotificationService to avoid duplicate emails. This service
     * handles WhatsApp notifications only.
     */
    public function notifyNewApplication(Booking $booking): array
    {
        $results = [];

        // Send WhatsApp notification (if enabled)
        if (config('services.admin_notifications.whatsapp_enabled', true)) {
            $results['whatsapp'] = $this->sendAdminWhatsApp($booking);
        }

        return $results;
    }

    /**
     * Send WhatsApp notification to admin.
     */
    protected function sendAdminWhatsApp(Booking $booking): array
    {
        $result = $this->whatsapp->sendNewApplicationNotification($booking);

        $this->logNotification(
            $booking,
            $result['channel'] ?? 'whatsapp',
            $result['recipient'] ?? $this->whatsapp->adminNumber,
            'application_created',
            $result['delivery_status'] ?? 'failed',
            $result['provider_reference'] ?? null,
            $result['error'] ?? null,
            $result['attempt_count'] ?? 0
        );

        return $result;
    }

    /**
     * Log a notification attempt to the database.
     */
    protected function logNotification(
        Booking $booking,
        string $channel,
        string $recipient,
        string $eventType,
        string $deliveryStatus,
        ?string $providerReference = null,
        ?string $errorDetails = null,
        int $attemptCount = 0
    ): void {
        try {
            NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->tracking_code,
                'channel' => $channel,
                'recipient' => $recipient,
                'event_type' => $eventType,
                'delivery_status' => $deliveryStatus,
                'provider_reference' => $providerReference,
                'attempt_count' => $attemptCount,
                'error_details' => $errorDetails,
                'sent_at' => $deliveryStatus === 'sent' ? now() : null,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to log notification: '.$e->getMessage());
        }
    }
}

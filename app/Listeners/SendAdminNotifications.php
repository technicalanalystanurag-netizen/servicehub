<?php

namespace App\Listeners;

use App\Events\ApplicationCreated;
use App\Services\AdminNotificationService;
use Illuminate\Support\Facades\Log;

class SendAdminNotifications
{
    public function __construct(
        protected AdminNotificationService $notificationService,
    ) {}

    /**
     * Handle the event. Only sends notifications after the booking is saved.
     */
    public function handle(ApplicationCreated $event): void
    {
        $booking = $event->booking;

        try {
            $results = $this->notificationService->notifyNewApplication($booking);

            Log::info('Admin notifications dispatched for order '.$booking->tracking_code, [
                'results' => $results,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send admin notifications for order '.$booking->tracking_code, [
                'error' => $e->getMessage(),
            ]);
        }
    }
}

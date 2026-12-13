<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Booking $booking,
        public string $oldStatus,
        public string $newStatus,
        public string $note = ''
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing('service');
        $serviceName = $booking->service ? $booking->service->name : 'Digital Service';
        $trackingUrl = route('orders.track', ['code' => $booking->tracking_code], false);

        return (new MailMessage)
            ->subject('Your Digital Cafe Application Status Updated - '.$booking->tracking_code)
            ->markdown('emails.booking-status-updated', [
                'booking' => $booking,
                'serviceName' => $serviceName,
                'trackingUrl' => $trackingUrl,
                'oldStatus' => $this->oldStatus,
                'newStatus' => $this->newStatus,
                'note' => $this->note,
            ]);
    }
}

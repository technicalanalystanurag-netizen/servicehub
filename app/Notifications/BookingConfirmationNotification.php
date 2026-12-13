<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected Booking $booking;

    protected string $adminEmail;

    public function __construct(Booking $booking, string $adminEmail = '')
    {
        $this->booking = $booking;
        $this->adminEmail = $adminEmail;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking;
        $serviceName = $booking->service ? $booking->service->name : 'Digital Service';
        $trackingUrl = route('orders.track', ['code' => $booking->tracking_code], false);

        return (new MailMessage)
            ->subject('Your Digital Cafe Online Application Has Been Received')
            ->markdown('emails.booking-confirmation', [
                'booking' => $booking,
                'serviceName' => $serviceName,
                'trackingUrl' => $trackingUrl,
                'adminEmail' => $this->adminEmail,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'tracking_code' => $this->booking->tracking_code,
        ];
    }
}

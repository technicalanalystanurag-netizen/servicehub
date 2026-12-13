<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminApplicationNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $adminEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Digital Cafe Application Received - '.$this->booking->tracking_code,
            to: $this->adminEmail,
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $service = $booking->service;
        $category = $service?->category;

        return new Content(
            view: 'emails.admin_application_notification',
            with: [
                'booking' => $booking,
                'service' => $service,
                'category' => $category,
                'orderLink' => url('/admin/bookings/'.$booking->id),
            ],
        );
    }
}

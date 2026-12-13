<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $oldStatus,
        public string $newStatus,
        public string $note = '',
        public ?string $fromAddress = null,
        public ?string $fromName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Application Status Updated - '.$this->booking->tracking_code,
            from: new Address(
                $this->fromAddress ?: config('mail.from.address', 'hello@example.com'),
                $this->fromName ?: config('mail.from.name', 'Digital Cafe Online')
            ),
        );
    }

    public function content(): Content
    {
        $booking = $this->booking->loadMissing('service');

        return new Content(
            view: 'emails.booking-status-updated',
            with: [
                'booking' => $booking,
                'serviceName' => $booking->service ? $booking->service->name : 'Digital Service',
                'trackingUrl' => route('orders.track', ['code' => $booking->tracking_code], false),
                'oldStatus' => $this->oldStatus,
                'newStatus' => $this->newStatus,
                'note' => $this->note,
            ],
        );
    }
}

<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingCompletedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $recipient,
        public string $note = '',
        public ?string $fromAddress = null,
        public ?string $fromName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Service Is Complete - '.$this->booking->tracking_code,
            to: $this->recipient,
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
            view: 'emails.booking-completed',
            with: [
                'booking' => $booking,
                'serviceName' => $booking->service?->name ?? 'Digital Service',
                'trackingUrl' => route('orders.track', ['code' => $booking->tracking_code], false),
                'note' => $this->note,
            ],
        );
    }
}

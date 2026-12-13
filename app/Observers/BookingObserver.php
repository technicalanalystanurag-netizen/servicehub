<?php

namespace App\Observers;

use App\Models\Booking;
use App\Services\AuditLogger;

class BookingObserver
{
    public function __construct(protected AuditLogger $audit) {}

    public function created(Booking $booking): void
    {
        $this->audit->log(
            'booking.created',
            $booking,
            "Booking {$booking->tracking_code} created for ".($booking->service?->name ?? 'a service').'.',
            [
                'status' => $booking->status,
                'payment_status' => $booking->payment_status,
                'total_amount' => $booking->total_amount,
                'service' => $booking->service?->name,
            ]
        );
    }

    public function updated(Booking $booking): void
    {
        if ($booking->wasChanged('status')) {
            $from = $booking->getOriginal('status');
            $to = $booking->status;
            $isCompletion = $to === 'completed';

            $this->audit->log(
                $isCompletion ? 'booking.completed' : 'booking.status_changed',
                $booking,
                $isCompletion
                    ? "Booking {$booking->tracking_code} marked completed."
                    : "Booking {$booking->tracking_code} status changed from {$from} to {$to}.",
                ['from' => $from, 'to' => $to]
            );
        }

        if ($booking->wasChanged('payment_status')) {
            $from = $booking->getOriginal('payment_status');
            $to = $booking->payment_status;

            $action = match ($to) {
                'approved' => 'booking.payment_verified',
                'paid' => 'booking.payment_received',
                'rejected' => 'booking.payment_rejected',
                default => 'booking.payment_updated',
            };

            $this->audit->log(
                $action,
                $booking,
                "Booking {$booking->tracking_code} payment status changed from {$from} to {$to}.",
                ['from' => $from, 'to' => $to, 'amount' => $booking->total_amount]
            );
        }
    }
}

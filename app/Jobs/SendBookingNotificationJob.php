<?php

namespace App\Jobs;

use App\Mail\AdminBookingNotification;
use App\Models\Booking;
use App\Services\MailConfigurator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendBookingNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var array<int, int> */
    public array $backoff = [10, 30];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $bookingId,
        public string $toEmail,
    ) {}

    /**
     * Execute the job in background.
     * Uses active DB SMTP settings (dynamic mailer) when configured, else default mailer.
     */
    public function handle(): void
    {
        $booking = Booking::with(['service', 'documents'])->find($this->bookingId);
        if (! $booking) {
            Log::warning('Queue Booking Mail: Booking not found', [
                'booking_id' => $this->bookingId,
            ]);

            return;
        }

        $from = MailConfigurator::apply();
        $mailer = $from ? 'dynamic_smtp' : config('mail.default', 'smtp');

        try {
            $mail = new AdminBookingNotification($booking, $this->toEmail);
            if ($from) {
                $mail = $mail->from($from['from_address'], $from['from_name']);
            }

            Mail::mailer($mailer)->to($this->toEmail)->send($mail);

            Log::info('Queue Booking Mail sent successfully', [
                'to' => $this->toEmail,
                'tracking_code' => $booking->tracking_code,
                'mailer' => $mailer,
                'attachments' => $booking->documents->count(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Queue Booking Mail failed: '.$e->getMessage(), [
                'booking_id' => $this->bookingId,
                'toEmail' => $this->toEmail,
            ]);

            throw $e;
        }
    }
}

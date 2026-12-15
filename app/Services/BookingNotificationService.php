<?php

namespace App\Services;

use App\Mail\AdminBookingNotification;
use App\Mail\BookingCompletedMail;
use App\Mail\BookingStatusUpdatedMail;
use App\Models\Booking;
use App\Models\NotificationLog;
use App\Models\Quotation;
use App\Models\User;
use App\Notifications\BookingConfirmationNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

class BookingNotificationService
{
    /**
     * Send all notifications for a new booking.
     * Only called after the booking is successfully saved in the database.
     *
     * @return array ['customer' => [...], 'admin' => [...]]
     */
    public function notifyNewBooking(Booking $booking): array
    {
        $results = [
            'customer' => null,
            'admin' => null,
        ];

        // Send customer confirmation email (if email provided)
        if (! empty($booking->customer_email)) {
            $results['customer'] = $this->sendCustomerConfirmation($booking);
        }

        // Send admin notification email with document attachments (if enabled)
        if (config('services.admin_notifications.email_enabled', true)) {
            $results['admin'] = $this->sendAdminNotification($booking);
        }

        return $results;
    }

    /**
     * Send confirmation email to the customer.
     */
    public function sendCustomerConfirmation(Booking $booking): array
    {
        $recipient = $booking->customer_email;

        try {
            $from = MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $recipient,
                'event_type' => 'booking_confirmation',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
            ]);

            $mailer = MailConfigurator::mailer();
            $notification = new BookingConfirmationNotification($booking, $this->getAdminEmail());

            // Send via mail channel directly (uses dynamic SMTP config / fallback mailer)
            $mailMessage = $notification->toMail($booking);
            $mailer->to($recipient)->send(
                new class($mailMessage, $booking) extends Mailable
                {
                    public function __construct(
                        public MailMessage $mailMessage,
                        public Booking $booking
                    ) {}

                    public function envelope(): Envelope
                    {
                        return new Envelope(
                            subject: $this->mailMessage->subject,
                        );
                    }

                    public function content(): Content
                    {
                        return new Content(
                            markdown: $this->mailMessage->markdown,
                            with: $this->mailMessage->viewData,
                        );
                    }
                }
            );

            $log->update([
                'delivery_status' => 'sent',
                'sent_at' => now(),
            ]);

            Log::info('Customer booking confirmation email sent', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'recipient' => $recipient,
                'mailer' => MailConfigurator::mailerName(),
            ]);

            return ['status' => 'sent', 'message' => 'Customer confirmation sent.'];

        } catch (\Exception $e) {
            Log::error('Failed to send customer booking confirmation', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update([
                    'delivery_status' => 'failed',
                    'error_details' => $e->getMessage(),
                ]);
            }

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Send booking notification to admin with attached documents.
     */
    public function sendAdminNotification(Booking $booking): array
    {
        $adminEmail = $this->getAdminEmail();

        if (empty($adminEmail)) {
            Log::warning('Admin booking notification skipped - no admin email configured', [
                'booking_id' => $booking->id,
            ]);

            return ['status' => 'skipped', 'message' => 'No admin email configured.'];
        }

        try {
            MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $adminEmail,
                'event_type' => 'admin_new_booking',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
            ]);

            // Send immediately (sync) so it's reliable
            MailConfigurator::mailer()->to($adminEmail)->send(new AdminBookingNotification($booking, $adminEmail));

            $log->update([
                'delivery_status' => 'sent',
                'sent_at' => now(),
            ]);

            Log::info('Admin booking notification email sent', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'admin_email' => $adminEmail,
                'mailer' => MailConfigurator::mailerName(),
            ]);

            return ['status' => 'sent', 'message' => 'Admin notification sent.'];

        } catch (\Exception $e) {
            Log::error('Failed to send admin booking notification', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update([
                    'delivery_status' => 'failed',
                    'error_details' => $e->getMessage(),
                ]);
            }

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Send status update email to the customer when booking status actually changes.
     *
     * `$idempotencyKey` makes the notification deliver-once: a replayed
     * transition that resolves to the same key is reported as skipped instead
     * of sending the customer a second email.
     */
    public function sendCustomerStatusUpdate(
        Booking $booking,
        string $oldStatus,
        string $newStatus,
        string $note = '',
        ?string $idempotencyKey = null
    ): array {
        $recipient = $booking->customer_email;

        if (empty($recipient)) {
            return ['status' => 'skipped', 'message' => 'No customer email.'];
        }

        if ($oldStatus === $newStatus) {
            return ['status' => 'skipped', 'message' => 'Status unchanged.'];
        }

        if ($idempotencyKey !== null && $this->notificationAlreadySent($booking, $idempotencyKey)) {
            return ['status' => 'skipped', 'message' => 'Notification already sent.'];
        }

        try {
            $from = MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $recipient,
                'event_type' => 'booking_status_updated',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
                'provider_reference' => $idempotencyKey,
            ]);

            MailConfigurator::mailer()->to($recipient)->send(
                new BookingStatusUpdatedMail(
                    $booking,
                    $oldStatus,
                    $newStatus,
                    $note,
                    $from['from_address'] ?? null,
                    $from['from_name'] ?? null,
                )
            );

            $log->update([
                'delivery_status' => 'sent',
                'sent_at' => now(),
            ]);

            Log::info('Customer booking status update email sent', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'recipient' => $recipient,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'mailer' => MailConfigurator::mailerName(),
            ]);

            return ['status' => 'sent', 'message' => 'Customer status update sent.'];
        } catch (\Throwable $e) {
            Log::error('Failed to send customer booking status update', [
                'booking_id' => $booking->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update([
                    'delivery_status' => 'failed',
                    'error_details' => $e->getMessage(),
                ]);
            }

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Determine whether a notification with this idempotency key was already
     * recorded for the booking.
     */
    protected function notificationAlreadySent(Booking $booking, string $idempotencyKey): bool
    {
        return NotificationLog::query()
            ->where('booking_id', $booking->id)
            ->where('provider_reference', $idempotencyKey)
            ->whereIn('delivery_status', ['pending', 'sent'])
            ->exists();
    }

    /**
     * Send quotation prepared notification to the customer.
     */
    public function sendQuotationPrepared(Booking $booking, Quotation $quotation): array
    {
        $recipient = $booking->customer_email;

        if (empty($recipient)) {
            return ['status' => 'skipped', 'message' => 'No customer email.'];
        }

        try {
            MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $recipient,
                'event_type' => 'quotation_prepared',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
            ]);

            MailConfigurator::mailer()->to($recipient)->send(new class($booking, $quotation) extends Mailable
            {
                use Queueable, SerializesModels;

                public function __construct(public Booking $booking, public Quotation $quotation) {}

                public function envelope(): Envelope
                {
                    return new Envelope(
                        subject: 'Quotation Prepared - '.$this->quotation->reference_number,
                    );
                }

                public function content(): Content
                {
                    $quotation = $this->quotation->loadMissing('items');

                    return new Content(
                        view: 'emails.quotation-prepared',
                        with: [
                            'booking' => $this->booking,
                            'quotation' => $quotation,
                            'trackingUrl' => route('orders.track', ['code' => $this->booking->tracking_code], false),
                            'quotationUrl' => route('bookings.quotation.show', ['booking' => $this->booking->id], false),
                            'validUntil' => $quotation->valid_until?->format('d M Y'),
                            'totalPayable' => $quotation->total_payable,
                        ],
                    );
                }
            });

            $log->update(['delivery_status' => 'sent', 'sent_at' => now()]);

            return ['status' => 'sent', 'message' => 'Quotation prepared email sent.'];

        } catch (\Exception $e) {
            Log::error('Failed to send quotation prepared email', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update(['delivery_status' => 'failed', 'error_details' => $e->getMessage()]);
            }

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Send quotation accepted notification to admin.
     */
    public function sendQuotationAccepted(Booking $booking, Quotation $quotation): array
    {
        $adminEmail = $this->getAdminEmail();

        if (empty($adminEmail)) {
            return ['status' => 'skipped', 'message' => 'No admin email configured.'];
        }

        try {
            MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $adminEmail,
                'event_type' => 'quotation_accepted',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
            ]);

            MailConfigurator::mailer()->to($adminEmail)->send(new class($booking, $quotation) extends Mailable
            {
                use Queueable, SerializesModels;

                public function __construct(public Booking $booking, public Quotation $quotation) {}

                public function envelope(): Envelope
                {
                    return new Envelope(
                        subject: 'Quotation Accepted - '.$this->quotation->reference_number,
                    );
                }

                public function content(): Content
                {
                    return new Content(
                        view: 'emails.quotation-accepted',
                        with: [
                            'booking' => $this->booking,
                            'quotation' => $this->quotation,
                            'trackingUrl' => route('orders.track', ['code' => $this->booking->tracking_code], false),
                            'totalPayable' => $this->quotation->total_payable,
                        ],
                    );
                }
            });

            $log->update(['delivery_status' => 'sent', 'sent_at' => now()]);

            return ['status' => 'sent', 'message' => 'Quotation accepted email sent to admin.'];

        } catch (\Exception $e) {
            Log::error('Failed to send quotation accepted email', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update(['delivery_status' => 'failed', 'error_details' => $e->getMessage()]);
            }

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Send quotation declined notification to admin.
     */
    public function sendQuotationDeclined(Booking $booking, Quotation $quotation): array
    {
        $adminEmail = $this->getAdminEmail();

        if (empty($adminEmail)) {
            return ['status' => 'skipped', 'message' => 'No admin email configured.'];
        }

        try {
            MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $adminEmail,
                'event_type' => 'quotation_declined',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
            ]);

            MailConfigurator::mailer()->to($adminEmail)->send(new class($booking, $quotation) extends Mailable
            {
                use Queueable, SerializesModels;

                public function __construct(public Booking $booking, public Quotation $quotation) {}

                public function envelope(): Envelope
                {
                    return new Envelope(
                        subject: 'Quotation Declined - '.$this->quotation->reference_number,
                    );
                }

                public function content(): Content
                {
                    return new Content(
                        view: 'emails.quotation-declined',
                        with: [
                            'booking' => $this->booking,
                            'quotation' => $this->quotation,
                            'trackingUrl' => route('orders.track', ['code' => $this->booking->tracking_code], false),
                        ],
                    );
                }
            });

            $log->update(['delivery_status' => 'sent', 'sent_at' => now()]);

            return ['status' => 'sent', 'message' => 'Quotation declined email sent to admin.'];

        } catch (\Exception $e) {
            Log::error('Failed to send quotation declined email', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update(['delivery_status' => 'failed', 'error_details' => $e->getMessage()]);
            }

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Send quotation clarification requested notification to admin.
     */
    public function sendQuotationClarificationRequested(Booking $booking, Quotation $quotation, string $note): array
    {
        $adminEmail = $this->getAdminEmail();

        if (empty($adminEmail)) {
            return ['status' => 'skipped', 'message' => 'No admin email configured.'];
        }

        try {
            MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $adminEmail,
                'event_type' => 'quotation_clarification',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
            ]);

            MailConfigurator::mailer()->to($adminEmail)->send(new class($booking, $quotation, $note) extends Mailable
            {
                use Queueable, SerializesModels;

                public function __construct(public Booking $booking, public Quotation $quotation, public string $note) {}

                public function envelope(): Envelope
                {
                    return new Envelope(
                        subject: 'Quotation Clarification Requested - '.$this->quotation->reference_number,
                    );
                }

                public function content(): Content
                {
                    return new Content(
                        view: 'emails.quotation-clarification',
                        with: [
                            'booking' => $this->booking,
                            'quotation' => $this->quotation,
                            'note' => $this->note,
                            'trackingUrl' => route('orders.track', ['code' => $this->booking->tracking_code], false),
                        ],
                    );
                }
            });

            $log->update(['delivery_status' => 'sent', 'sent_at' => now()]);

            return ['status' => 'sent', 'message' => 'Quotation clarification email sent to admin.'];

        } catch (\Exception $e) {
            Log::error('Failed to send quotation clarification email', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update(['delivery_status' => 'failed', 'error_details' => $e->getMessage()]);
            }

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Send "work started" email with estimated completion time.
     */
    public function sendWorkStarted(Booking $booking, ?string $oldStatus = null): array
    {
        $recipient = $booking->customer_email;

        if (empty($recipient)) {
            return ['status' => 'skipped', 'message' => 'No customer email.'];
        }

        try {
            $from = MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $recipient,
                'event_type' => 'booking_work_started',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
            ]);

            $eta = $booking->estimated_completion_at?->format('d M Y, h:i A') ?? 'soon';
            $serviceName = $booking->service?->name ?? 'your service';

            MailConfigurator::mailer()->to($recipient)->send(new BookingStatusUpdatedMail(
                $booking,
                (string) ($oldStatus ?: $booking->getOriginal('status') ?: 'approved'),
                'in_progress',
                "Your work has started for {$serviceName}. Estimated completion time: {$eta}.",
                $from['from_address'] ?? null,
                $from['from_name'] ?? null,
            ));

            $log->update([
                'delivery_status' => 'sent',
                'sent_at' => now(),
            ]);

            return ['status' => 'sent', 'message' => 'Work started email sent.'];

        } catch (\Throwable $e) {
            Log::error('Failed to send work started email', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update([
                    'delivery_status' => 'failed',
                    'error_details' => $e->getMessage(),
                ]);
            }

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Send the completion notice to the customer after the booking workflow
     * has been committed.
     *
     * @return array{customer_email: array<string, mixed>}
     */
    public function sendBookingCompleted(Booking $booking, string $note = ''): array
    {
        $recipient = $booking->customer_email ?: $booking->user?->email;

        if (empty($recipient)) {
            return [
                'customer_email' => ['status' => 'skipped', 'message' => 'No customer email.'],
            ];
        }

        try {
            $from = MailConfigurator::apply();

            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'order_id' => $booking->id,
                'channel' => 'email',
                'recipient' => $recipient,
                'event_type' => 'booking_completed',
                'delivery_status' => 'pending',
                'attempt_count' => 1,
            ]);

            MailConfigurator::mailer()->to($recipient)->send(new BookingCompletedMail(
                $booking,
                $recipient,
                $note,
                $from['from_address'] ?? null,
                $from['from_name'] ?? null,
            ));

            $log->update([
                'delivery_status' => 'sent',
                'sent_at' => now(),
            ]);

            Log::info('Customer booking completion email sent', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'recipient' => $recipient,
                'mailer' => MailConfigurator::mailerName(),
            ]);

            return [
                'customer_email' => ['status' => 'sent', 'message' => 'Completion email sent.'],
            ];
        } catch (\Throwable $e) {
            Log::error('Failed to send customer booking completion email', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'error' => $e->getMessage(),
            ]);

            if (isset($log)) {
                $log->update([
                    'delivery_status' => 'failed',
                    'error_details' => $e->getMessage(),
                ]);
            }

            return [
                'customer_email' => ['status' => 'failed', 'error' => $e->getMessage()],
            ];
        }
    }

    /**
     * Prevent duplicate submissions for same user/service/phone within a short window.
     */
    public function isDuplicateBooking(?int $userId, int $serviceId, ?string $phone, int $minutes = 5): bool
    {
        if (! $userId || ! $phone) {
            return false;
        }

        return Booking::query()
            ->where('user_id', $userId)
            ->where('service_id', $serviceId)
            ->where('whatsapp_number', $phone)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->exists();
    }

    /**
     * Get the configured admin notification email.
     */
    public function getAdminEmail(): string
    {
        $configured = config('services.admin_notifications.email');

        if (! empty($configured)) {
            return $configured;
        }

        // Fall back to first admin user's email
        $admin = User::where('role', 'admin')->first();

        return $admin?->email ?? '';
    }
}

<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminBookingNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $adminEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Booking Received — '.$this->booking->tracking_code,
            to: $this->adminEmail,
            from: new Address(
                config('mail.from.address', 'hello@example.com'),
                config('mail.from.name', 'Digital Cafe Online')
            ),
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $service = $booking->service;
        $category = $service?->category;
        $documents = $booking->documents;

        return new Content(
            view: 'emails.admin_booking_notification',
            with: [
                'booking' => $booking,
                'service' => $service,
                'category' => $category,
                'documents' => $documents,
                'orderLink' => url('/admin/bookings/'.$booking->id),
            ],
        );
    }

    /**
     * Build the mailable with document attachments.
     * Attachments are added here (not in content()) because the Content
     * class doesn't accept them in its constructor.
     */
    public function build(): self
    {
        $this->attachDocuments($this->booking);

        return $this;
    }

    /**
     * Attach booking documents to the email.
     * Only attaches documents that belong to this booking and are safe to attach.
     * Skips documents that are too large or cannot be read.
     */
    protected function attachDocuments(Booking $booking): void
    {
        $maxAttachmentSize = 10 * 1024 * 1024; // 10 MB max per attachment

        foreach ($booking->documents as $document) {
            if (! $document->file_path) {
                continue;
            }

            // Skip documents that are too large to attach
            if ($document->file_size && $document->file_size > $maxAttachmentSize) {
                Log::warning('Skipping document attachment (too large) for order '.$booking->tracking_code, [
                    'document_id' => $document->id,
                    'file_size' => $document->file_size,
                    'document_label' => $document->document_label,
                ]);

                continue;
            }

            // Verify the document belongs to this booking (security check)
            if ($document->booking_id !== $booking->id) {
                continue;
            }

            try {
                $filePath = $document->file_path;
                $disk = 'documents_encrypted';

                if (! Storage::disk($disk)->exists($filePath)) {
                    Log::warning('Document file not found for attachment, order '.$booking->tracking_code, [
                        'document_id' => $document->id,
                        'file_path' => $filePath,
                    ]);

                    continue;
                }

                $fileContent = Storage::disk($disk)->get($filePath);

                $this->attachData(
                    $fileContent,
                    $document->original_name ?? 'document',
                    [
                        'mime' => $document->mime_type ?? 'application/octet-stream',
                    ]
                );
            } catch (\Exception $e) {
                Log::error('Failed to attach document for order '.$booking->tracking_code, [
                    'document_id' => $document->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}

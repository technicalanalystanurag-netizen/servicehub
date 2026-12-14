<?php

namespace App\Mail;

use App\Models\ContactSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactSubmissionNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public ContactSubmission $submission,
        public string $adminEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Contact Form Submission — '.$this->submission->topic,
            to: $this->adminEmail,
            from: new Address(
                config('mail.from.address', 'hello@example.com'),
                config('mail.from.name', 'Digital Cafe Online')
            ),
        );
    }

    public function content(): Content
    {
        $submission = $this->submission;

        $topicLabels = [
            'competitive_exam' => 'Competitive Exam Form',
            'college_admission' => 'College/University Admission',
            'scholarship' => 'Scholarship Application',
            'certificate_passport' => 'Government Certificate / Passport',
            'status_query' => 'Application Status Query',
            'general' => 'General Inquiry',
        ];

        return new Content(
            view: 'emails.admin_contact_notification',
            with: [
                'submission' => $submission,
                'topicLabel' => $topicLabels[$submission->topic] ?? $submission->topic,
                'adminLink' => url('/admin/contact-submissions'),
            ],
        );
    }
}

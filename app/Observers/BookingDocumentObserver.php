<?php

namespace App\Observers;

use App\Models\BookingDocument;
use App\Services\AuditLogger;

class BookingDocumentObserver
{
    public function __construct(protected AuditLogger $audit) {}

    public function created(BookingDocument $document): void
    {
        $this->audit->log(
            'booking.document_uploaded',
            $document,
            "Document '".($document->document_label ?: $document->document_type)."' uploaded.",
            [
                'document_type' => $document->document_type,
                'document_label' => $document->document_label,
                'mime_type' => $document->mime_type,
                'file_size' => $document->file_size,
            ]
        );
    }

    public function updated(BookingDocument $document): void
    {
        if ($document->wasChanged('file_path')) {
            $this->audit->log(
                'booking.document_replaced',
                $document,
                "Document '".($document->document_label ?: $document->document_type)."' replaced.",
                [
                    'document_type' => $document->document_type,
                    'document_label' => $document->document_label,
                    'mime_type' => $document->mime_type,
                    'file_size' => $document->file_size,
                ]
            );
        }

        if ($document->wasChanged('is_verified')) {
            $verified = (bool) $document->is_verified;

            $this->audit->log(
                $verified ? 'booking.document_verified' : 'booking.document_unverified',
                $document,
                "Document '".($document->document_label ?: $document->document_type)."' ".($verified ? 'verified' : 'marked unverified').'.',
                [
                    'document_type' => $document->document_type,
                    'is_verified' => $verified,
                    'note' => $document->verification_note,
                ]
            );
        }
    }
}

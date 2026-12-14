<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReceiptService
{
    public function __construct(
        protected DocumentService $documentService
    ) {}

    /**
     * Generate a PDF receipt for a completed booking.
     *
     * @return string PDF content
     */
    public function generateReceipt(Booking $booking): string
    {
        $booking->loadMissing([
            'service',
            'documents',
            'currentOperator',
            'operatorAssignments.operator',
        ]);

        $pdf = Pdf::loadView('receipts.official', [
            'booking' => $booking,
            'generatedAt' => now(),
        ]);

        // Set paper size and orientation
        $pdf->setPaper('A4', 'portrait');

        // Set options for better rendering
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isFontSubsettingEnabled', true);

        return $pdf->output();
    }

    /**
     * Generate and store a PDF receipt for a booking.
     */
    public function generateAndStoreReceipt(Booking $booking): ?BookingDocument
    {
        // Webhook retries and the return URL can both call this, so reuse an
        // existing receipt instead of creating duplicate documents.
        $existing = BookingDocument::query()
            ->where('booking_id', $booking->id)
            ->where('document_type', 'receipt')
            ->latest('id')
            ->first();

        if ($existing && $existing->file_path && Storage::disk('documents_encrypted')->exists($existing->file_path)) {
            return $existing;
        }

        try {
            $pdfContent = $this->generateReceipt($booking);

            // Store in encrypted storage
            $filename = "receipt-{$booking->tracking_code}-".Str::uuid().'.pdf';
            $path = "receipts/{$booking->id}/{$filename}";

            // Store in encrypted documents disk
            Storage::disk('documents_encrypted')->put($path, $pdfContent);

            // Create document record
            $document = BookingDocument::create([
                'booking_id' => $booking->id,
                'document_type' => 'receipt',
                'document_label' => 'Official Receipt',
                'file_path' => $path,
                'original_name' => $filename,
                'mime_type' => 'application/pdf',
                'file_size' => strlen($pdfContent),
                'is_verified' => true,
                'verification_note' => 'Official receipt generated automatically on completion',
            ]);

            Log::info('Official receipt generated and stored', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'document_id' => $document->id,
                'file_path' => $path,
            ]);

            return $document;
        } catch (\Exception $e) {
            Log::error('Failed to generate receipt', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Get receipt as stream for download (via signed URL).
     */
    public function getReceiptStream(Booking $booking): string
    {
        return $this->generateReceipt($booking);
    }

    /**
     * Get receipt HTML for preview (without generating PDF).
     */
    public function getReceiptHtml(Booking $booking): string
    {
        $booking->loadMissing([
            'service',
            'documents',
            'currentOperator',
            'operatorAssignments.operator',
        ]);

        return view('receipts.official', [
            'booking' => $booking,
            'generatedAt' => now(),
            'preview' => true,
        ])->render();
    }
}

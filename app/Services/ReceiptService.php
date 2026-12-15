<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Quotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class ReceiptService
{
    /**
     * Components of the accepted pricing snapshot.
     *
     * Every key must be present for a snapshot to be considered complete, so
     * the receipt never renders a partially invented breakdown.
     */
    private const BREAKDOWN_KEYS = [
        'government_fee',
        'cafe_service_charge',
        'additional_charges',
        'tax_amount',
        'discount_amount',
        'total_payable',
    ];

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
            'breakdown' => $this->paymentBreakdown($booking),
        ]);

        // Set paper size and orientation
        $pdf->setPaper('A4', 'portrait');

        // Remote fetching is disabled on purpose: the receipt is fully
        // self-contained (local QR, local logo) and payment confirmation must
        // never block on an external HTTP fetch.
        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isFontSubsettingEnabled', true);

        return $pdf->output();
    }

    /**
     * Generate and store an encrypted PDF receipt for a booking.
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

        if ($existing && $existing->file_path && $this->documentService->exists($existing->file_path)) {
            // Historical receipts may still be stored as plaintext: encrypt
            // them in place so the bytes at rest are never a readable PDF.
            $this->documentService->migrateLegacyPlaintextReceipt($existing->file_path);

            return $existing;
        }

        try {
            $pdfContent = $this->generateReceipt($booking);

            $filename = 'Digital-Cafe-Receipt-'.$booking->tracking_code.'-'.$booking->receipt_number.'.pdf';

            // Store with encryption at rest, using the same Crypt contract as
            // every other encrypted document.
            $stored = $this->documentService->storeEncryptedContent(
                $pdfContent,
                'receipts/'.$booking->id,
                $filename,
                'application/pdf',
            );

            // Create document record
            $document = BookingDocument::create([
                'booking_id' => $booking->id,
                'document_type' => 'receipt',
                'document_label' => 'Official Receipt',
                'file_path' => $stored['path'],
                'original_name' => $stored['original_name'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['file_size'],
                'is_verified' => true,
                'verification_note' => 'Official receipt generated automatically on completion',
            ]);

            Log::info('Official receipt generated and stored', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'document_id' => $document->id,
                'file_path' => $stored['path'],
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
     * Build the accepted pricing breakdown shown on the receipt.
     *
     * The accepted snapshot is the financial source of truth. When no
     * accepted snapshot exists every component is reported as unavailable so
     * the receipt never invents a fee, tax, discount or total.
     *
     * @return array{available: bool, currency: string, reference_number: ?string, government_fee: ?float, cafe_service_charge: ?float, additional_charges: ?float, tax_amount: ?float, discount_amount: ?float, total: ?float, government_fee_included_in_total: bool}
     */
    public function paymentBreakdown(Booking $booking): array
    {
        $snapshot = $this->acceptedPricingSnapshot($booking);

        if ($snapshot === null) {
            return [
                'available' => false,
                'currency' => '₹',
                'reference_number' => null,
                'government_fee' => null,
                'cafe_service_charge' => null,
                'additional_charges' => null,
                'tax_amount' => null,
                'discount_amount' => null,
                'total' => null,
                'government_fee_included_in_total' => false,
            ];
        }

        return [
            'available' => true,
            'currency' => $this->currencySymbol($snapshot['currency'] ?? null),
            'reference_number' => $snapshot['reference_number'] ?? null,
            'government_fee' => (float) $snapshot['government_fee'],
            'cafe_service_charge' => (float) $snapshot['cafe_service_charge'],
            'additional_charges' => (float) $snapshot['additional_charges'],
            'tax_amount' => (float) $snapshot['tax_amount'],
            'discount_amount' => (float) $snapshot['discount_amount'],
            'total' => (float) $snapshot['total_payable'],
            // The accepted total is collected by Digital Cafe Online and
            // already contains the government fee component.
            'government_fee_included_in_total' => true,
        ];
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
            'breakdown' => $this->paymentBreakdown($booking),
            'preview' => true,
        ])->render();
    }

    /**
     * Resolve the accepted pricing snapshot for a booking.
     *
     * The immutable snapshot stored on the booking wins; an accepted
     * quotation is used as the fallback for fixed-price bookings.
     *
     * @return array<string, mixed>|null
     */
    protected function acceptedPricingSnapshot(Booking $booking): ?array
    {
        $snapshot = json_decode((string) $booking->quotation_snapshot, true);

        if (is_array($snapshot) && $this->isCompleteSnapshot($snapshot)) {
            return $snapshot;
        }

        $quotation = $booking->quotations()
            ->where('status', Quotation::STATUS_ACCEPTED)
            ->latest('version')
            ->first();

        if (! $quotation) {
            return null;
        }

        return [
            'reference_number' => $quotation->reference_number,
            'government_fee' => (float) ($quotation->government_fee ?? 0),
            'cafe_service_charge' => (float) ($quotation->cafe_service_charge ?? 0),
            'additional_charges' => (float) ($quotation->additional_charges ?? 0),
            'tax_amount' => (float) ($quotation->tax_amount ?? 0),
            'discount_amount' => (float) ($quotation->discount_amount ?? 0),
            'total_payable' => (float) ($quotation->total_payable ?? 0),
            'currency' => $quotation->currency,
        ];
    }

    /**
     * Determine whether a stored snapshot carries every breakdown component.
     *
     * @param  array<string, mixed>  $snapshot
     */
    protected function isCompleteSnapshot(array $snapshot): bool
    {
        foreach (self::BREAKDOWN_KEYS as $key) {
            if (! array_key_exists($key, $snapshot) || $snapshot[$key] === null) {
                return false;
            }
        }

        return true;
    }

    /**
     * Render a currency label for the accepted snapshot.
     */
    protected function currencySymbol(?string $currency): string
    {
        $currency = strtoupper(trim((string) $currency));

        return in_array($currency, ['', 'INR'], true) ? '₹' : $currency;
    }
}

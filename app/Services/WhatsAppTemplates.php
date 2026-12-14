<?php

namespace App\Services;

use App\Models\Booking;

/**
 * WhatsApp Message Templates for EasyFormApply / ServiceHub
 *
 * These templates follow Meta WhatsApp Business API template guidelines.
 * Each template must be pre-approved in the WhatsApp Business Manager.
 */
class WhatsAppTemplates
{
    /**
     * Template names as registered in WhatsApp Business Manager
     */
    public const TEMPLATES = [
        // New booking notifications
        'NEW_BOOKING_ADMIN' => 'new_booking_admin_notification',
        'NEW_BOOKING_CUSTOMER' => 'new_booking_customer_confirmation',

        // Status update notifications
        'STATUS_ASSIGNED' => 'booking_status_assigned',
        'STATUS_IN_PROGRESS' => 'booking_status_in_progress',
        'STATUS_NEEDS_INFO' => 'booking_status_needs_info',
        'STATUS_COMPLETED' => 'booking_status_completed',
        'STATUS_REJECTED' => 'booking_status_rejected',

        // Document related
        'DOCUMENT_VERIFIED' => 'document_verified',
        'DOCUMENT_REJECTED' => 'document_rejected',
        'DOCUMENT_REPLACEMENT_REQUESTED' => 'document_replacement_requested',
        'DOCUMENT_REPLACEMENT_APPROVED' => 'document_replacement_approved',
        'DOCUMENT_REPLACEMENT_REJECTED' => 'document_replacement_rejected',

        // Payment related
        'PAYMENT_RECEIVED' => 'payment_received',
        'PAYMENT_FAILED' => 'payment_failed',
        'PAYMENT_REFUND_INITIATED' => 'refund_initiated',
        'PAYMENT_REFUND_COMPLETED' => 'refund_completed',

        // Reminders
        'APPOINTMENT_REMINDER' => 'appointment_reminder',
        'DOCUMENT_PENDING_REMINDER' => 'document_pending_reminder',
        'PAYMENT_PENDING_REMINDER' => 'payment_pending_reminder',

        // Custom task
        'CUSTOM_TASK_QUOTE' => 'custom_task_quote',
        'CUSTOM_TASK_APPROVED' => 'custom_task_approved',

        // Operator notifications
        'OPERATOR_NEW_TASK' => 'operator_new_task_assigned',
        'OPERATOR_TASK_COMPLETED' => 'operator_task_completed',
    ];

    /**
     * Template variable mappings for each template
     * These map booking data to template variables
     */
    public const VARIABLE_MAPS = [
        // New booking admin notification
        // Variables: {{1}} Tracking Code, {{2}} Customer Name, {{3}} Service, {{4}} Phone, {{5}} Date/Time, {{6}} Status
        self::TEMPLATES['NEW_BOOKING_ADMIN'] => [
            'variables' => ['tracking_code', 'customer_name', 'service_name', 'phone', 'datetime', 'status'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'customer_name' => 'Rajesh Kumar',
                'service_name' => 'PAN Card Application',
                'phone' => '+919876543210',
                'datetime' => '15 Dec 2026, 10:30 AM',
                'status' => 'Pending',
            ],
        ],

        // New booking customer confirmation
        // Variables: {{1}} Tracking Code, {{2}} Service, {{3}} Date/Time, {{4}} Amount
        self::TEMPLATES['NEW_BOOKING_CUSTOMER'] => [
            'variables' => ['tracking_code', 'service_name', 'datetime', 'amount'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'service_name' => 'PAN Card Application',
                'datetime' => '15 Dec 2026, 10:30 AM',
                'amount' => '₹150.00',
            ],
        ],

        // Status: Assigned to operator
        // Variables: {{1}} Tracking Code, {{2}} Operator Name, {{3}} Service, {{4}} Expected Completion
        self::TEMPLATES['STATUS_ASSIGNED'] => [
            'variables' => ['tracking_code', 'operator_name', 'service_name', 'expected_completion'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'operator_name' => 'Priya Sharma',
                'service_name' => 'PAN Card Application',
                'expected_completion' => 'Within 24 hours',
            ],
        ],

        // Status: In Progress
        // Variables: {{1}} Tracking Code, {{2}} Service, {{3}} Progress Note
        self::TEMPLATES['STATUS_IN_PROGRESS'] => [
            'variables' => ['tracking_code', 'service_name', 'progress_note'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'service_name' => 'PAN Card Application',
                'progress_note' => 'Form filled on NSDL portal, awaiting document verification',
            ],
        ],

        // Status: Needs Info
        // Variables: {{1}} Tracking Code, {{2}} Service, {{3}} Missing Info, {{4}} Deadline
        self::TEMPLATES['STATUS_NEEDS_INFO'] => [
            'variables' => ['tracking_code', 'service_name', 'missing_info', 'deadline'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'service_name' => 'PAN Card Application',
                'missing_info' => 'Clear photo of Aadhaar card (front side)',
                'deadline' => '24 hours',
            ],
        ],

        // Status: Completed
        // Variables: {{1}} Tracking Code, {{2}} Service, {{3}} Receipt Number, {{4}} Official Ref
        self::TEMPLATES['STATUS_COMPLETED'] => [
            'variables' => ['tracking_code', 'service_name', 'receipt_number', 'official_ref'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'service_name' => 'PAN Card Application',
                'receipt_number' => 'RCP-XYZ789',
                'official_ref' => 'NSDL-20261215-001234',
            ],
        ],

        // Status: Rejected
        // Variables: {{1}} Tracking Code, {{2}} Service, {{3}} Reason
        self::TEMPLATES['STATUS_REJECTED'] => [
            'variables' => ['tracking_code', 'service_name', 'reason'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'service_name' => 'PAN Card Application',
                'reason' => 'Name mismatch between Aadhaar and application',
            ],
        ],

        // Document Verified
        // Variables: {{1}} Tracking Code, {{2}} Document Name, {{3}} Verified At
        self::TEMPLATES['DOCUMENT_VERIFIED'] => [
            'variables' => ['tracking_code', 'document_name', 'verified_at'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'document_name' => 'Aadhaar Card',
                'verified_at' => '15 Dec 2026, 11:00 AM',
            ],
        ],

        // Document Rejected
        // Variables: {{1}} Tracking Code, {{2}} Document Name, {{3}} Reason
        self::TEMPLATES['DOCUMENT_REJECTED'] => [
            'variables' => ['tracking_code', 'document_name', 'reason'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'document_name' => 'Aadhaar Card',
                'reason' => 'Blurry image, text not readable',
            ],
        ],

        // Document Replacement Requested
        // Variables: {{1}} Tracking Code, {{2}} Original Document, {{2}} New Document
        self::TEMPLATES['DOCUMENT_REPLACEMENT_REQUESTED'] => [
            'variables' => ['tracking_code', 'original_document', 'new_document'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'original_document' => 'Aadhaar Card (blurry)',
                'new_document' => 'Aadhaar Card (clear)',
            ],
        ],

        // Document Replacement Approved
        self::TEMPLATES['DOCUMENT_REPLACEMENT_APPROVED'] => [
            'variables' => ['tracking_code', 'document_name'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'document_name' => 'Aadhaar Card',
            ],
        ],

        // Document Replacement Rejected
        self::TEMPLATES['DOCUMENT_REPLACEMENT_REJECTED'] => [
            'variables' => ['tracking_code', 'document_name', 'reason'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'document_name' => 'Aadhaar Card',
                'reason' => 'Still blurry, please retake photo',
            ],
        ],

        // Payment Received
        self::TEMPLATES['PAYMENT_RECEIVED'] => [
            'variables' => ['tracking_code', 'amount', 'payment_method', 'receipt_number'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'amount' => '₹150.00',
                'payment_method' => 'UPI',
                'receipt_number' => 'RCP-XYZ789',
            ],
        ],

        // Refund Initiated
        self::TEMPLATES['PAYMENT_REFUND_INITIATED'] => [
            'variables' => ['tracking_code', 'refund_amount', 'reason', 'expected_days'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'refund_amount' => '₹150.00',
                'reason' => 'Service cancelled by customer',
                'expected_days' => '5-7 business days',
            ],
        ],

        // Refund Completed
        self::TEMPLATES['PAYMENT_REFUND_COMPLETED'] => [
            'variables' => ['tracking_code', 'refund_amount', 'refund_id', 'date'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'refund_amount' => '₹150.00',
                'refund_id' => 'RFD-123456',
                'date' => '20 Dec 2026',
            ],
        ],

        // Appointment Reminder
        self::TEMPLATES['APPOINTMENT_REMINDER'] => [
            'variables' => ['tracking_code', 'service_name', 'date', 'time', 'location'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'service_name' => 'Passport Appointment',
                'date' => '20 Dec 2026',
                'time' => '10:30 AM',
                'location' => 'PSK Ranchi',
            ],
        ],

        // Document Pending Reminder
        self::TEMPLATES['DOCUMENT_PENDING_REMINDER'] => [
            'variables' => ['tracking_code', 'missing_documents', 'deadline'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'missing_documents' => 'Aadhaar Card, Passport Photo',
                'deadline' => '24 hours',
            ],
        ],

        // Payment Pending Reminder
        self::TEMPLATES['PAYMENT_PENDING_REMINDER'] => [
            'variables' => ['tracking_code', 'amount', 'due_date', 'payment_link'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'amount' => '₹150.00',
                'due_date' => '20 Dec 2026',
                'payment_link' => 'https://pay.example.com/abc123',
            ],
        ],

        // Custom Task Quote
        self::TEMPLATES['CUSTOM_TASK_QUOTE'] => [
            'variables' => ['tracking_code', 'task_summary', 'quoted_price', 'validity_days'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'task_summary' => 'Property document verification',
                'quoted_price' => '₹500.00',
                'validity_days' => '7',
            ],
        ],

        // Operator New Task Assigned
        self::TEMPLATES['OPERATOR_NEW_TASK'] => [
            'variables' => ['tracking_code', 'customer_name', 'service_name', 'deadline'],
            'sample' => [
                'tracking_code' => 'TDP-ABCD-1234',
                'customer_name' => 'Rajesh Kumar',
                'service_name' => 'PAN Card Application',
                'deadline' => '24 hours',
            ],
        ],
    ];

    /**
     * Get template variable values from a booking for a specific template
     */
    public static function getVariablesForBooking(string $templateName, Booking $booking): array
    {
        $service = $booking->service;
        $operator = $booking->currentOperator;

        $baseVars = [
            'tracking_code' => $booking->tracking_code,
            'customer_name' => $booking->customer_name,
            'service_name' => $service?->name ?? 'Custom Task',
            'phone' => $booking->whatsapp_number,
            'datetime' => $booking->booking_date.' '.$booking->booking_time,
            'status' => ucfirst(str_replace('_', ' ', $booking->status)),
            'amount' => $booking->total_amount ? '₹'.number_format((float) $booking->total_amount, 2) : 'To be confirmed',
            'receipt_number' => $booking->receipt_number ?? '—',
            'official_ref' => '—',
            'operator_name' => $operator?->name ?? 'Not assigned',
            'expected_completion' => 'Within 24 hours',
            'progress_note' => 'Processing your request',
            'missing_info' => 'As requested by operator',
            'deadline' => '24 hours',
            'receipt_number' => $booking->receipt_number ?? '—',
            'official_ref' => '—',
            'reason' => 'As specified by operator',
            'verified_at' => now()->format('d M Y, h:i A'),
            'document_name' => 'Document',
            'new_document' => 'Updated document',
            'original_document' => 'Original document',
            'refund_amount' => '₹0.00',
            'expected_days' => '5-7 business days',
            'refund_id' => '—',
            'date' => now()->format('d M Y'),
            'task_summary' => 'Custom task request',
            'quoted_price' => 'To be confirmed',
            'validity_days' => '7',
            'operator_name' => $operator?->name ?? 'Operator',
        ];

        // Merge with template-specific variables
        $templateMap = self::VARIABLE_MAPS[$templateName] ?? [];
        $templateVars = $templateMap['variables'] ?? [];

        $result = [];
        foreach ($templateVars as $var) {
            $result[$var] = $baseVars[$var] ?? '—';
        }

        return $result;
    }

    /**
     * Build template components array for WhatsApp API
     */
    public static function buildComponents(string $templateName, Booking $booking): array
    {
        $variables = self::getVariablesForBooking($templateName, $booking);
        $templateMap = self::VARIABLE_MAPS[$templateName] ?? [];
        $varOrder = $templateMap['variables'] ?? [];

        $components = [];
        $bodyParams = [];

        foreach ($varOrder as $var) {
            $bodyParams[] = [
                'type' => 'text',
                'text' => $variables[$var] ?? '—',
            ];
        }

        if (! empty($bodyParams)) {
            $components[] = [
                'type' => 'body',
                'parameters' => $bodyParams,
            ];
        }

        return $components;
    }

    /**
     * Get template name for a booking status change
     */
    public static function getTemplateForStatusChange(string $oldStatus, string $newStatus): ?string
    {
        $statusTemplates = [
            'assigned' => self::TEMPLATES['STATUS_ASSIGNED'],
            'in_progress' => self::TEMPLATES['STATUS_IN_PROGRESS'],
            'needs_info' => self::TEMPLATES['STATUS_NEEDS_INFO'],
            'completed' => self::TEMPLATES['STATUS_COMPLETED'],
            'rejected' => self::TEMPLATES['STATUS_REJECTED'],
        ];

        return $statusTemplates[$newStatus] ?? null;
    }
}

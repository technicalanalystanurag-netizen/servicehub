<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Booking Received — {{ $booking->tracking_code }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #1e3a8a; color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center; }
        .header .brand { color: #f97316; font-weight: bold; font-size: 24px; }
        .content { background: #f8fafc; padding: 20px; border-radius: 0 0 8px 8px; border: 1px solid #e2e8f0; }
        .table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table th { text-align: left; padding: 10px; background: #e2e8f0; font-weight: bold; width: 40%; }
        .table td { padding: 10px; border-bottom: 1px solid #cbd5e1; }
        .btn { display: inline-block; background: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; margin-top: 15px; font-weight: bold; }
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .documents { background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; padding: 15px; margin-top: 20px; }
        .documents h3 { margin-top: 0; color: #1e293b; font-size: 16px; }
        .doc-list { list-style: none; padding: 0; margin: 10px 0 0 0; }
        .doc-list li { padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .doc-list li:last-child { border-bottom: none; }
        .doc-meta { color: #64748b; font-size: 12px; }
        .attachment-note { color: #64748b; font-size: 12px; font-style: italic; margin-top: 10px; }
        .footer { margin-top: 20px; font-size: 12px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">{{ config('ui.brand.name', 'Digital Cafe Online') }}</div>
            <p style="margin: 5px 0 0;">New Booking Received</p>
        </div>
        <div class="content">
            <p>Hello Admin,</p>
            <p>A new booking has been submitted on {{ config('ui.brand.name', 'Digital Cafe Online') }}.</p>

            <table class="table">
                <tr><th>Application Reference</th><td><strong>{{ $booking->tracking_code }}</strong></td></tr>
                <tr><th>Receipt Number</th><td>{{ $booking->receipt_number }}</td></tr>
                <tr><th>Customer Name</th><td>{{ $booking->customer_name }}</td></tr>
                <tr><th>Customer Email</th><td>{{ $booking->customer_email ?? 'Not provided' }}</td></tr>
                <tr><th>Customer Mobile</th><td>{{ $booking->whatsapp_number }}</td></tr>
                <tr><th>Service Name</th><td>{{ $service?->name ?? 'Custom Task' }}</td></tr>
                <tr><th>Category</th><td>{{ $category?->name ?? 'N/A' }}</td></tr>
                <tr><th>Booking Date</th><td>{{ $booking->booking_date ? $booking->booking_date->format('d M Y') : 'N/A' }}</td></tr>
                <tr><th>Booking Time</th><td>{{ $booking->booking_time ?? 'N/A' }}</td></tr>
                <tr><th>Submission Date/Time</th><td>{{ $booking->created_at ? $booking->created_at->format('d M Y, h:i A') : 'N/A' }}</td></tr>
                <tr><th>Order Status</th><td><span class="status-badge status-{{ $booking->status }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span></td></tr>
                <tr><th>Service Charge</th><td>{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'To be confirmed after review' }}</td></tr>
                <tr><th>Customer Notes</th><td>{{ $booking->customer_notes ?? 'None provided' }}</td></tr>
            </table>

            @if($documents && $documents->count() > 0)
                <div class="documents">
                    <h3>📎 Uploaded Documents ({{ $documents->count() }})</h3>
                    <ul class="doc-list">
                        @foreach($documents as $doc)
                            <li>
                                <strong>{{ $doc->document_label }}</strong>
                                <div class="doc-meta">
                                    Type: {{ $doc->document_type }} | Size: {{ number_format($doc->file_size ?? 0 / 1024, 2) }} KB | MIME: {{ $doc->mime_type ?? 'N/A' }}
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <p class="attachment-note">Documents are attached to this email. For security, do not forward this email to unauthorized recipients.</p>
                </div>
            @else
                <div class="documents">
                    <h3>📎 Uploaded Documents</h3>
                    <p style="color: #64748b; font-size: 14px;">No documents were uploaded with this booking.</p>
                </div>
            @endif

            <div style="margin-top: 20px;">
                <a href="{{ $orderLink }}" class="btn">View Order in Admin Dashboard</a>
            </div>

            <div class="footer">
                <p>This is an automated notification from {{ config('ui.brand.name', 'Digital Cafe Online') }}.</p>
                <p>Please do not reply to this email.</p>
                <p>&copy; {{ date('Y') }} {{ config('ui.brand.name', 'Digital Cafe Online') }}. All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>

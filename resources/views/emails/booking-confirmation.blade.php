<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Application Received - {{ $booking->tracking_code }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #0f172a; color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center; }
        .header .brand { color: #f97316; font-weight: bold; font-size: 24px; }
        .content { background: #f8fafc; padding: 20px; border-radius: 0 0 8px 8px; border: 1px solid #e2e8f0; }
        .table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table th { text-align: left; padding: 10px; background: #e2e8f0; font-weight: bold; width: 40%; }
        .table td { padding: 10px; border-bottom: 1px solid #cbd5e1; }
        .btn { display: inline-block; background: #f97316; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; margin-top: 15px; font-weight: bold; }
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .footer { margin-top: 20px; font-size: 12px; color: #64748b; text-align: center; }
        .note-box { background: #fffbeb; border: 1px solid #fcd34d; padding: 12px; border-radius: 6px; margin-top: 15px; font-size: 14px; }
        .status-box { background: #d1fae5; border: 1px solid #86efac; padding: 12px; border-radius: 6px; margin-top: 15px; font-size: 14px; color: #065f46; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">{{ config('ui.brand.name', 'Digital Cafe Online') }}</div>
            <p style="margin: 5px 0 0;">Application Received</p>
        </div>
        <div class="content">
            <p>Hello <strong>{{ $booking->customer_name }}</strong>,</p>

            <div class="status-box">
                <strong>✅ Your application has been received and is awaiting processing.</strong><br>
                Our team will review your submission and process it on the relevant government portal.
            </div>

            <p>Here are your booking details:</p>

            <table class="table">
                <tr><th>Tracking Code</th><td><strong>{{ $booking->tracking_code }}</strong></td></tr>
                <tr><th>Receipt Number</th><td>{{ $booking->receipt_number }}</td></tr>
                <tr><th>Service</th><td>{{ $serviceName }}</td></tr>
                <tr><th>Service charge</th><td>{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'To be confirmed after review' }}</td></tr>
                <tr><th>Booking Date</th><td>{{ $booking->booking_date->format('d M Y') }}</td></tr>
                <tr><th>Booking Time</th><td>{{ $booking->booking_time }}</td></tr>
                <tr><th>Status</th><td><span class="status-badge status-{{ $booking->status }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span></td></tr>
            </table>

            <div style="text-align: center; margin-top: 25px;">
                <a href="{{ $trackingUrl }}" class="btn">Track Your Application</a>
            </div>

            <div class="note-box">
                <strong>📋 Important Notes:</strong><br>
                • Save your Tracking Code: <strong>{{ $booking->tracking_code }}</strong> for future reference<br>
                • This is our service desk fee only. Official government fees are paid directly to the respective portal<br>
                • You will receive WhatsApp updates on <strong>{{ $booking->whatsapp_number }}</strong><br>
                • Track your application anytime using the button above<br>
                • Approval is decided by the relevant government authority, not by {{ config('ui.brand.name', 'Digital Cafe Online') }}
            </div>

            @if($adminEmail)
                <div style="margin-top: 20px; padding: 12px; background: #f1f5f9; border-radius: 6px;">
                    <strong>📞 Support:</strong> If you need assistance, please contact our support team at
                    <strong>{{ $adminEmail }}</strong> or reach out via WhatsApp.
                </div>
            @endif

            <div class="footer">
                <p>This is an automated confirmation from {{ config('ui.brand.name', 'Digital Cafe Online') }}.</p>
                <p>&copy; {{ date('Y') }} {{ config('ui.brand.name', 'Digital Cafe Online') }}. All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>

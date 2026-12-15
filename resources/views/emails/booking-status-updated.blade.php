<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Application Status Updated - {{ $booking->tracking_code }}</title>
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
        .status { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; background: #dbeafe; color: #1e40af; }
        .note { background: #fff7ed; border: 1px solid #fed7aa; padding: 12px; border-radius: 6px; margin-top: 15px; }
        .footer { margin-top: 20px; font-size: 12px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">Digital Cafe</div>
            <p style="margin: 5px 0 0;">Application Status Updated</p>
        </div>
        <div class="content">
            <p>Dear {{ $booking->customer_name }},</p>
            <p>Your application status has been updated. Please find the latest details below.</p>

            <table class="table">
                <tr><th>Service Name</th><td>{{ $serviceName }}</td></tr>
                <tr><th>Tracking Code</th><td>{{ $booking->tracking_code }}</td></tr>
                <tr><th>Receipt Number</th><td>{{ $booking->receipt_number }}</td></tr>
                <tr><th>Previous Status</th><td><span class="status">{{ str_replace('_', ' ', ucfirst($oldStatus)) }}</span></td></tr>
                <tr><th>Current Status</th><td><span class="status">{{ str_replace('_', ' ', ucfirst($newStatus)) }}</span></td></tr>
                @if(!empty($booking->estimated_completion_at))
                    <tr><th>Estimated Completion</th><td>{{ $booking->estimated_completion_at->format('d M Y, h:i A') }}</td></tr>
                @endif
                @if(!empty($booking->work_started_at))
                    <tr><th>Work Started</th><td>{{ $booking->work_started_at->format('d M Y, h:i A') }}</td></tr>
                @endif
            </table>

            @if(!empty($note))
                <div class="note">
                    <strong>Note:</strong> {{ $note }}
                </div>
            @endif

            <p style="margin-top: 20px; text-align: center;">
                <a href="{{ url($trackingUrl) }}" class="btn">Track Your Application</a>
            </p>

            <p style="margin-top: 20px; font-size: 14px; color: #64748b;">
                If you have any questions, reply to this email or contact our support team.
            </p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Digital Cafe. All rights reserved.</p>
        </div>
    </div>
</body>
</html>

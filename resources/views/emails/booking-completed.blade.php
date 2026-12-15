<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Service Completed - {{ $booking->tracking_code }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #1f2937; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #0f172a; color: #fff; padding: 24px; border-radius: 8px 8px 0 0; text-align: center; }
        .header .brand { color: #f97316; font-weight: 700; font-size: 24px; }
        .content { background: #f8fafc; padding: 24px; border: 1px solid #e2e8f0; border-top: 0; border-radius: 0 0 8px 8px; }
        .details { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .details th, .details td { padding: 10px 0; border-bottom: 1px solid #cbd5e1; text-align: left; }
        .details th { width: 38%; color: #475569; }
        .note { padding: 14px; background: #fff7ed; border-left: 4px solid #f97316; }
        .button { display: inline-block; margin-top: 18px; padding: 12px 20px; background: #f97316; color: #fff; text-decoration: none; font-weight: 700; border-radius: 6px; }
        .footer { margin-top: 20px; color: #64748b; font-size: 13px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="brand">Digital Cafe Online</div>
        <h1 style="margin: 12px 0 0; font-size: 24px;">Service completed</h1>
    </div>
    <div class="content">
        <p>Hello {{ $booking->customer_name ?: 'Customer' }},</p>
        <p>Your request for <strong>{{ $serviceName }}</strong> has been marked as completed.</p>

        <table class="details" role="presentation">
            <tr>
                <th scope="row">Tracking code</th>
                <td>{{ $booking->tracking_code }}</td>
            </tr>
            <tr>
                <th scope="row">Service</th>
                <td>{{ $serviceName }}</td>
            </tr>
            @if($booking->completed_at)
                <tr>
                    <th scope="row">Completed on</th>
                    <td>{{ $booking->completed_at->format('d M Y, H:i') }}</td>
                </tr>
            @endif
        </table>

        @if($note !== '')
            <div class="note">
                <strong>Completion note</strong>
                <p style="margin: 8px 0 0; white-space: pre-wrap;">{{ $note }}</p>
            </div>
        @endif

        <a class="button" href="{{ $trackingUrl }}">Track your request</a>

        <p class="footer">This completion notice confirms the ServiceHub workflow status. It is not an acknowledgement by any government authority.</p>
    </div>
</div>
</body>
</html>

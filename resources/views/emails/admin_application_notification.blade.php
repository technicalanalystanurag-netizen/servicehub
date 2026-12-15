<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Digital Cafe Application</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #1e3a8a; color: white; padding: 20px; border-radius: 8px 8px 0 0; }
        .content { background: #f8fafc; padding: 20px; border-radius: 0 0 8px 8px; border: 1px solid #e2e8f0; }
        .table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table th { text-align: left; padding: 10px; background: #e2e8f0; font-weight: bold; }
        .table td { padding: 10px; border-bottom: 1px solid #cbd5e1; }
        .btn { display: inline-block; background: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; margin-top: 15px; }
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .footer { margin-top: 20px; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="margin: 0;">Digital Cafe Online</h1>
            <p style="margin: 5px 0 0;">New Service Application Received</p>
        </div>
        <div class="content">
            <p>Hello Admin,</p>
            <p>A new service application has been submitted on Digital Cafe Online.</p>

            <table class="table">
                <tr><th>Order ID</th><td>{{ $booking->tracking_code }}</td></tr>
                <tr><th>Customer Name</th><td>{{ $booking->customer_name }}</td></tr>
                <tr><th>Customer Email</th><td>{{ optional($booking->user)->email ?? 'N/A' }}</td></tr>
                <tr><th>Customer Mobile</th><td>{{ $booking->whatsapp_number }}</td></tr>
                <tr><th>Service Name</th><td>{{ $service?->name ?? 'Custom Task' }}</td></tr>
                <tr><th>Category</th><td>{{ $category?->name ?? 'N/A' }}</td></tr>
                <tr><th>Application Date & Time</th><td>{{ $booking->booking_date }} {{ $booking->booking_time }}</td></tr>
                <tr><th>Order Status</th><td><span class="status-badge status-pending">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span></td></tr>
                <tr><th>Service Charge</th><td>{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'To be confirmed after review' }}</td></tr>
                <tr><th>Official Fee</th><td>Collected with the payment and tracked separately (varies by service)</td></tr>
            </table>

            <div style="margin-top: 20px;">
                <a href="{{ $orderLink }}" class="btn">View Order in Admin Dashboard</a>
            </div>

            <div class="footer">
                <p>This is an automated notification from Digital Cafe Online.</p>
                <p>Please do not reply to this email.</p>
            </div>
        </div>
    </div>
</body>
</html>

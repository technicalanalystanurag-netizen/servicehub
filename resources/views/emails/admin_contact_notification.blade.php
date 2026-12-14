<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Contact Form Submission</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #1e3a8a; color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center; }
        .header .brand { font-weight: bold; font-size: 24px; }
        .content { background: #f8fafc; padding: 20px; border-radius: 0 0 8px 8px; border: 1px solid #e2e8f0; }
        .table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table th { text-align: left; padding: 10px; background: #e2e8f0; font-weight: bold; width: 35%; }
        .table td { padding: 10px; border-bottom: 1px solid #cbd5e1; }
        .btn { display: inline-block; background: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; margin-top: 15px; font-weight: bold; }
        .footer { margin-top: 20px; font-size: 12px; color: #64748b; text-align: center; }
        .topic-badge { display: inline-block; background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">{{ config('ui.brand.name', 'Digital Cafe Online') }}</div>
            <p style="margin: 5px 0 0;">New Contact Form Submission</p>
        </div>
        <div class="content">
            <p>Hello Admin,</p>
            <p>A new contact form submission has been received on {{ config('ui.brand.name', 'Digital Cafe Online') }}.</p>

            <span class="topic-badge">{{ $topicLabel }}</span>

            <table class="table">
                <tr><th>Name</th><td>{{ $submission->name }}</td></tr>
                <tr><th>Mobile</th><td>{{ $submission->mobile }}</td></tr>
                <tr><th>Email</th><td>{{ $submission->email }}</td></tr>
                <tr><th>Topic</th><td>{{ $topicLabel }}</td></tr>
                <tr><th>Submitted At</th><td>{{ $submission->created_at->format('d M Y, h:i A') }}</td></tr>
                <tr><th>Status</th><td><strong>{{ ucfirst($submission->status) }}</strong></td></tr>
            </table>

            <div style="margin-top: 20px;">
                <h3 style="margin-top: 0; color: #1e3a8a;">Message</h3>
                <div style="background: white; padding: 15px; border-radius: 6px; border: 1px solid #e2e8f0; white-space: pre-wrap;">{{ $submission->message }}</div>
            </div>

            <div style="margin-top: 20px;">
                <a href="{{ $adminLink }}" class="btn">View All Contact Submissions</a>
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

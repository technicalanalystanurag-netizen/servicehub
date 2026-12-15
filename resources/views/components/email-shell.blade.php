<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        body { margin: 0; padding: 0; background: #f8fafc; color: #1f2937; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; }
        .container { max-width: 640px; margin: 0 auto; padding: 24px; }
        .header { background: #0f172a; color: #ffffff; padding: 24px; border-radius: 8px 8px 0 0; font-size: 24px; font-weight: 700; }
        .header span { color: #f97316; }
        .content { background: #ffffff; border: 1px solid #e2e8f0; border-top: 0; padding: 24px; border-radius: 0 0 8px 8px; }
        .content h1 { margin: 0 0 20px; color: #0f172a; font-size: 22px; }
        .details { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .details td { padding: 10px 0; border-bottom: 1px solid #cbd5e1; }
        .details td:first-child { width: 38%; color: #475569; }
        .button { display: inline-block; margin: 8px 0; padding: 12px 24px; background: #c2410c; color: #ffffff !important; font-weight: 700; text-decoration: none; border-radius: 6px; }
        .footer { padding-top: 16px; color: #64748b; font-size: 13px; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">Digital Cafe <span>Online</span></div>
        <div class="content">
            <h1>{{ $title }}</h1>
            {{ $slot }}
        </div>
        <div class="footer">
            Digital Cafe Online is an independent digital service and cyber cafe assistance platform. We are not a government department or official government portal.
        </div>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $statusText }} - Digital Cafe Online</title>
    <link rel="icon" type="image/png" href="{{ asset('images/service_hub_logo.png') }}">
    <script src="https://unpkg.com/lucide@1.91.0/dist/umd/lucide.min.js" defer></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --saas-navy: #0f172a;
            --saas-orange: #f97316;
            --saas-orange-text: #c2410c;
            --saas-bg: #f8fafc;
            --saas-surface: #ffffff;
            --saas-border: #e2e8f0;
            --saas-slate: #64748b;
            --saas-navy-muted: #475569;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--saas-bg);
            color: var(--saas-slate);
            line-height: 1.6;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .error-container {
            max-width: 480px;
            padding: 32px 24px;
            text-align: center;
            background: var(--saas-surface);
            border: 2px solid var(--saas-border);
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .error-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #fef3c7;
            color: #92400e;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 24px;
        }
        .error-429 .error-icon { background: #fee2e2; color: #b91c1c; }
        .error-500 .error-icon { background: #fee2e2; color: #b91c1c; }
        .error-503 .error-icon { background: #fee2e2; color: #b91c1c; }
        .error-404 .error-icon { background: #dbeafe; color: #2563eb; }
        .error-403 .error-icon { background: #f3e8ff; color: #7c3aed; }
        .error-419 .error-icon { background: #fef3c7; color: #92400e; }
        .error-400 .error-icon { background: #fef3c7; color: #92400e; }
        .error-401 .error-icon { background: #f3e8ff; color: #7c3aed; }
        .error-422 .error-icon { background: #fef3c7; color: #92400e; }

        h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--saas-navy);
            margin-bottom: 12px;
            line-height: 1.3;
        }
        p {
            color: var(--saas-slate);
            margin-bottom: 24px;
            font-size: 16px;
        }
        .retry-info {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            color: #991b1b;
            font-size: 14px;
        }
        .retry-info .countdown {
            display: block;
            margin-top: 8px;
            font-size: 18px;
            font-weight: 700;
            color: #b91c1c;
            font-family: monospace;
        }
        .btn-group {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-primary {
            background: var(--saas-orange);
            color: var(--saas-navy);
        }
        .btn-primary:hover { background: #ea580c; }
        .btn-secondary {
            background: #f1f5f9;
            color: var(--saas-navy);
            border: 2px solid var(--saas-border);
        }
        .btn-secondary:hover { background: #e2e8f0; }
        .btn-icon { width: 20px; height: 20px; }
        .footer {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid var(--saas-border);
            font-size: 12px;
            color: var(--saas-slate);
        }
        .footer a {
            color: var(--saas-orange-text);
            text-decoration: none;
        }
        .footer a:hover { text-decoration: underline; }
        @media (max-width: 640px) {
            .error-container { margin: 16px; padding: 24px 16px; }
            h1 { font-size: 24px; }
        }
    </style>
</head>
<body>
    <div class="error-container error-{{ $statusCode }}">
        <div class="error-icon">
            <i data-lucide="alert-circle"></i>
        </div>
        <h1>{{ $statusCode }} {{ $statusText }}</h1>
        <p>{{ $message }}</p>

        @if($retryAfter !== null && $retryAfter > 0)
            <div class="retry-info">
                <p>Please wait before trying again.</p>
                <span class="countdown" id="countdown">{{ sprintf('%02d:%02d', intdiv((int) $retryAfter, 60), ((int) $retryAfter) % 60) }}</span>
                <p style="margin-top:8px; font-size: 12px; opacity: 0.8;">Updates automatically</p>
            </div>
        @endif

        <div class="btn-group">
            @if($homeLink)
                <a href="{{ $homeLink }}" class="btn btn-primary">
                    <i data-lucide="home" class="btn-icon"></i> Go Home
                </a>
            @endif
            @if($retryButton)
                <button onclick="location.reload()" class="btn btn-secondary">
                    <i data-lucide="rotate-ccw" class="btn-icon"></i> Try Again
                </button>
            @endif
        </div>

        <div class="footer">
            Digital Cafe Online &mdash; Online Digital Service &amp; Cyber Cafe
        </div>
    </div>

    <script>
        // Simple countdown for retry-after
        let secondsRemaining = {{ $retryAfter ?? 0 }};
        const countdownEl = document.getElementById('countdown');
        if (countdownEl && secondsRemaining > 0) {
            const interval = setInterval(() => {
                secondsRemaining--;
                const m = Math.floor(secondsRemaining / 60);
                const s = secondsRemaining % 60;
                countdownEl.textContent = m.toString().padStart(2, '0') + ':' + s.toString().padStart(2, '0');
                if (secondsRemaining <= 0) {
                    clearInterval(interval);
                    countdownEl.textContent = '00:00';
                }
            }, 1000);
        }

        // Initialize lucide icons
        if (window.lucide) { lucide.createIcons(); }
    </script>
</body>
</html>

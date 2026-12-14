@extends('layouts.app')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Admin settings</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Mail Settings</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Configure SMTP for booking/admin emails. Password is encrypted in DB. No property ID logic is used.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to dashboard</a>
    </div>
</section>

@if ($errors->any())
    <div class="mb-6 rounded-lg border border-saas-danger/30 bg-saas-danger/5 p-4 text-sm text-saas-navy" role="alert" aria-live="assertive">
        <p class="font-semibold text-saas-navy">Please fix the following:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-saas-navy">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('success'))
    <div class="mb-6 rounded-lg border border-saas-success/30 bg-saas-success/5 p-4 text-sm text-saas-navy">
        {{ session('success') }}
    </div>
@endif

@if ($migrationPending)
    <div class="mb-6 rounded-lg border border-saas-warning/30 bg-saas-warning/5 p-4 text-sm text-saas-navy">
        <p class="font-semibold text-saas-navy">Mail settings table abhi ready nahi hai.</p>
        <p class="mt-1 text-saas-slate">`mail_settings` migration run karne ke baad yahan SMTP save/test kaam karega. (Migration run karne se pehle approval zaroori hai.)</p>
    </div>
@endif

<div class="grid gap-6 xl:grid-cols-2">
    <section class="rounded-lg border border-saas-border bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-saas-navy mb-6 flex items-center gap-2">
            <i data-lucide="info" class="w-5 h-5 text-saas-orange-text"></i>
            SMTP Configuration
        </h2>
        <p class="mt-2 text-sm text-saas-slate">Used by booking/admin emails through a dedicated dynamic mailer.</p>

        <form method="POST" action="{{ route('admin.mail.settings.save') }}" class="mt-6 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-saas-navy muted">SMTP Host</label>
                    <input type="text" name="host" value="{{ old('host', $setting?->host) }}" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition" placeholder="sandbox.smtp.mailtrap.io" required>
                </label>
                <label class="block text-sm font-medium text-saas-navy mb-1">Port</label>
                <input type="number" name="port" value="{{ old('port', $setting?->port ?? 587) }}" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition" min="1" max="65535" required>
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-saas-navy mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username', $setting?->username) }}" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition" placeholder="Mailtrap username / SMTP login" autocomplete="off" required>
                </label>
                <label class="block text-sm font-medium text-saas-navy mb-1">Password</label>
                <input type="password" name="password" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition" placeholder="{{ $setting?->password ? 'Leave blank to keep existing' : 'SMTP password' }}">
                <span class="mt-1 block text-xs text-saas-navy-muted">Leave blank to keep existing encrypted password.</span>
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-saas-navy mb-1">Encryption</label>
                <select name="encryption" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    @php $enc = old('encryption', $setting?->encryption ?? 'tls'); @endphp
                    <option value="tls" @selected($enc === 'tls')>TLS</option>
                    <option value="ssl" @selected($enc === 'ssl')>SSL</option>
                    <option value="" @selected($enc === null || $enc === '')>None</option>
                </select>
                <label class="block text-sm font-medium text-saas-navy mb-1">From Name</label>
                <input type="text" name="from_name" value="{{ old('from_name', $setting?->from_name ?? config('app.name')) }}" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </label>
            </div>

            <label class="block text-sm font-medium text-saas-navy mb-1">From Address</label>
            <input type="email" name="from_address" value="{{ old('from_address', $setting?->from_address) }}" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition" placeholder="Defaults to MAIL_FROM_ADDRESS">
            </label>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" class="border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy" @disabled($migrationPending)>Save Mail Settings</button>
                <span class="text-xs text-saas-navy-muted">Secrets are never shown in logs/UI.</span>
            </div>
        </form>
    </section>

    <section class="rounded-lg border border-saas-border bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-saas-navy mb-6 flex items-center gap-2">
            <i data-lucide="info" class="w-5 h-5 text-saas-orange-text"></i>
            Test Delivery
        </h2>
        <p class="mt-2 text-sm text-saas-slate">Sends a simple test email using the saved dynamic SMTP settings. Use only with approved test inbox (e.g. Mailtrap).</p>

        <div class="mt-4 rounded-lg border border-saas-border bg-saas-bg p-4 text-sm text-saas-navy-muted">
            <p><span class="font-semibold">Configured:</span> {{ $setting && $setting->activeyn ? 'Yes (active setting found)' : 'No active setting saved' }}</p>
            <p class="mt-1"><span class="font-semibold">Mailer:</span> dynamic_smtp (falls back to default mailer when not configured)</p>
            <p class="mt-1"><span class="font-semibold">Current default mailer (.env):</span> {{ config('mail.default') }}</p>
        </div>

        <form method="POST" action="{{ route('admin.mail.settings.test') }}" class="mt-6 space-y-4">
            @csrf
            <label class="block text-sm font-medium text-saas-navy mb-1">Test recipient email</label>
            <input type="email" name="test_email" value="{{ old('test_email') }}" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition" placeholder="your-mailtrap-inbox@example.test" required>
            <button type="submit" class="rounded-md border border-saas-border-strong px-5 py-2.5 text-sm font-semibold text-saas-navy transition hover:border-saas-navy" @disabled($migrationPending)>Send Test Email</button>
        </form>

        <div class="mt-6 border-t border-saas-border pt-4 text-xs text-saas-navy-muted space-y-1">
            <p><span class="font-semibold">Configured:</span> {{ $setting && $setting->activeyn ? 'Yes (active setting found)' : 'No active setting saved' }}</p>
            <p class="mt-1"><span class="font-semibold">Mailer:</span> dynamic_smtp (falls back to default mailer when not configured)</p>
            <p class="mt-1"><span class="font-semibold">Current default mailer (.env):</span> {{ config('mail.default') }}</p>
            <p class="mt-1 text-xs text-saas-navy-muted">Real delivery proof requires real SMTP/Mailtrap credentials and inbox evidence.</p>
        </div>
    </section>
</div>
@endsection
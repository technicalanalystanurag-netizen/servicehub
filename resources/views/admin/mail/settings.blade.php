@extends('layouts.app')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Admin settings</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">Mail Settings</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">Configure SMTP for booking/admin emails. Password is encrypted in DB. No property ID logic is used.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="w-fit rounded-md border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Back to dashboard</a>
    </div>
</section>

@if ($errors->any())
    <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
        <p class="font-semibold">Please fix the following:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('success'))
    <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
        {{ session('success') }}
    </div>
@endif

@if ($migrationPending)
    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <p class="font-semibold">Mail settings table abhi ready nahi hai.</p>
        <p class="mt-1">`mail_settings` migration run karne ke baad yahan SMTP save/test kaam karega. (Migration run karne se pehle approval zaroori hai.)</p>
    </div>
@endif

<div class="grid gap-6 xl:grid-cols-2">
    <section class="rounded-lg border border-neutral-200 bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold tracking-tight text-neutral-950">SMTP Configuration</h2>
        <p class="mt-2 text-sm text-neutral-600">Used by booking/admin emails through a dedicated dynamic mailer.</p>

        <form method="POST" action="{{ route('admin.mail.settings.save') }}" class="mt-6 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm">
                    <span class="mb-1 block font-medium text-neutral-800">SMTP Host</span>
                    <input type="text" name="host" value="{{ old('host', $setting?->host) }}" class="w-full rounded-md border border-neutral-300 px-3 py-2" placeholder="sandbox.smtp.mailtrap.io" required>
                </label>
                <label class="block text-sm">
                    <span class="mb-1 block font-medium text-neutral-800">Port</span>
                    <input type="number" name="port" value="{{ old('port', $setting?->port ?? 587) }}" class="w-full rounded-md border border-neutral-300 px-3 py-2" min="1" max="65535" required>
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm">
                    <span class="mb-1 block font-medium text-neutral-800">Username</span>
                    <input type="text" name="username" value="{{ old('username', $setting?->username) }}" class="w-full rounded-md border border-neutral-300 px-3 py-2" placeholder="Mailtrap username / SMTP login" autocomplete="off" required>
                </label>
                <label class="block text-sm">
                    <span class="mb-1 block font-medium text-neutral-800">Password</span>
                    <input type="password" name="password" class="w-full rounded-md border border-neutral-300 px-3 py-2" placeholder="{{ $setting?->password ? 'Leave blank to keep existing' : 'SMTP password' }}">
                    <span class="mt-1 block text-xs text-neutral-500">Leave blank to keep existing encrypted password.</span>
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm">
                    <span class="mb-1 block font-medium text-neutral-800">Encryption</span>
                    <select name="encryption" class="w-full rounded-md border border-neutral-300 px-3 py-2">
                        @php $enc = old('encryption', $setting?->encryption ?? 'tls'); @endphp
                        <option value="tls" @selected($enc === 'tls')>TLS</option>
                        <option value="ssl" @selected($enc === 'ssl')>SSL</option>
                        <option value="" @selected($enc === null || $enc === '')>None</option>
                    </select>
                </label>
                <label class="block text-sm">
                    <span class="mb-1 block font-medium text-neutral-800">From Name</span>
                    <input type="text" name="from_name" value="{{ old('from_name', $setting?->from_name ?? config('app.name')) }}" class="w-full rounded-md border border-neutral-300 px-3 py-2">
                </label>
            </div>

            <label class="block text-sm">
                <span class="mb-1 block font-medium text-neutral-800">From Address</span>
                <input type="email" name="from_address" value="{{ old('from_address', $setting?->from_address) }}" class="w-full rounded-md border border-neutral-300 px-3 py-2" placeholder="Defaults to MAIL_FROM_ADDRESS">
            </label>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" class="rounded-md border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950" @disabled($migrationPending)>Save Mail Settings</button>
                <span class="text-xs text-neutral-500">Secrets are never shown in logs/UI.</span>
            </div>
        </form>
    </section>

    <section class="rounded-lg border border-neutral-200 bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold tracking-tight text-neutral-950">Test Delivery</h2>
        <p class="mt-2 text-sm text-neutral-600">Sends a simple test email using the saved dynamic SMTP settings. Use only with approved test inbox (e.g. Mailtrap).</p>

        <div class="mt-4 rounded-md bg-neutral-50 p-4 text-sm text-neutral-700">
            <p><span class="font-semibold">Configured:</span> {{ $setting && $setting->activeyn ? 'Yes (active setting found)' : 'No active setting saved' }}</p>
            <p class="mt-1"><span class="font-semibold">Mailer:</span> dynamic_smtp (falls back to default mailer when not configured)</p>
            <p class="mt-1"><span class="font-semibold">Current default mailer (.env):</span> {{ config('mail.default') }}</p>
        </div>

        <form method="POST" action="{{ route('admin.mail.settings.test') }}" class="mt-6 space-y-4">
            @csrf
            <label class="block text-sm">
                <span class="mb-1 block font-medium text-neutral-800">Test recipient email</span>
                <input type="email" name="test_email" value="{{ old('test_email') }}" class="w-full rounded-md border border-neutral-300 px-3 py-2" placeholder="your-mailtrap-inbox@example.test" required>
            </label>
            <button type="submit" class="rounded-md border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950" @disabled($migrationPending)>Send Test Email</button>
        </form>

        <div class="mt-6 border-t border-neutral-200 pt-4 text-xs text-neutral-500 space-y-1">
            <p>Booking/admin notifications: save-first DB behavior remains unchanged.</p>
            <p>Admin booking mail includes uploaded documents as safe attachments (private disk, size-limited).</p>
            <p>Real delivery proof requires real SMTP/Mailtrap credentials and inbox evidence.</p>
        </div>
    </section>
</div>
@endsection

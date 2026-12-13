@props(['tracking', 'order', 'name', 'phone', 'service', 'amount', 'qrUrl' => null, 'class' => ''])
@php
    $cardClass = 'border-2 border-ink bg-ink p-6 text-white sm:p-8';
    $classes = trim("{$cardClass} {$class}");
    $qr = $qrUrl ?? "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=https://easyformapply.com/track/{$order}";
@endphp
<div class="{{ $classes }}">
    <div class="flex items-center justify-between mb-4">
        <img src="{{ asset('images/service_hub_logo.png') }}" alt="Digital Cafe Online" class="h-12 w-auto object-contain brightness-0 invert">
        <span class="font-hand font-bold text-lg text-terracotta">✓ REGISTERED</span>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 mb-6">
        <div>
            <p class="text-xs font-hand font-bold text-terracotta/80 uppercase tracking-wide">Receipt Number</p>
            <p class="font-mono text-lg font-bold">{{ $tracking }}</p>
        </div>
        <div>
            <p class="text-xs font-hand font-bold text-terracotta/80 uppercase tracking-wide">Order Tracking ID</p>
            <p class="font-mono text-lg font-bold">{{ $order }}</p>
        </div>
        <div>
            <p class="text-xs font-hand font-bold text-terracotta/80 uppercase tracking-wide">Applicant Name</p>
            <p class="font-hand text-lg">{{ $name }}</p>
        </div>
        <div>
            <p class="text-xs font-hand font-bold text-terracotta/80 uppercase tracking-wide">WhatsApp Contact</p>
            <p class="font-hand text-lg">{{ $phone }}</p>
        </div>
        <div>
            <p class="text-xs font-hand font-bold text-terracotta/80 uppercase tracking-wide">Service Description</p>
            <p class="font-hand text-lg">{{ $service }}</p>
        </div>
        <div>
            <p class="text-xs font-hand font-bold text-terracotta/80 uppercase tracking-wide">Payment Status</p>
            <p class="flex items-center gap-2 font-hand text-lg">
                <span class="bg-terracotta text-white px-2 py-0.5 rounded text-sm">💳 VERIFIED PAID</span>
                <span>₹{{ number_format($amount, 2) }}</span>
            </p>
        </div>
    </div>
    <div class="flex items-center justify-center mb-4">
        <img src="{{ $qr }}" alt="Verification QR" class="h-24 w-24 object-contain">
        <p class="ml-4 text-center text-xs font-hand text-terracotta/80">Digital Verification QR</p>
    </div>
    <p class="text-xs font-hand text-terracotta/80 text-center border-t border-ink/20 pt-4">
        <strong>Cyber Cafe Service Disclaimer:</strong> This receipt confirms your application registration with our cyber cafe desk. Our operator reviews documents, resizes files according to official portal requirements, and notifies you via WhatsApp.
    </p>
    <div class="mt-4 flex flex-wrap gap-2 justify-center">
        <button onclick="navigator.clipboard.writeText('{{ $tracking }}')" class="bg-terracotta hover:bg-terracotta-dark text-white font-hand text-sm font-bold px-4 py-2 rounded-xl border-2 border-ink shadow-ink wobbly-btn">📋 Copy Slip</button>
        <button onclick="window.print()" class="bg-parchment-200 hover:bg-parchment-300 text-ink font-hand text-sm font-bold px-4 py-2 rounded-xl border-2 border-ink shadow-ink-sm wobbly-btn">🖨️ Print / PDF</button>
        <a href="/bookings/track?code={{ $order }}" class="bg-accentBlue hover:bg-blue-600 text-white font-hand text-sm font-bold px-4 py-2 rounded-xl border-2 border-ink shadow-ink-sm wobbly-btn">Track ➔</a>
    </div>
    <div class="mt-4 text-center text-[10px] font-mono text-ink-muted">
        {{ config('ui.brand.name') }} • WhatsApp / Call: {{ config('ui.business.phone', 'Contact via platform') }}
    </div>
</div>
@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Policy</p>
            <h1 class="mt-2 max-w-3xl font-display text-5xl font-semibold tracking-tight text-saas-navy">Refund & Cancellation Policy</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Fair and transparent refund rules for our cyber cafe services. Last updated: {{ now()->format('F j, Y') }}</p>
        </div>
    </div>
</section>

<article class="max-w-3xl mx-auto prose-saas space-y-8">
    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">1. Cancellation by Candidate</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            You may cancel your application before the operator begins processing:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Before operator assignment:</strong> the Digital Cafe Online service charge for work not yet started is assessed for a full refund</li>
            <li><strong>After operator assignment but before submission:</strong> the Digital Cafe Online service charge for work already completed is deducted, and the remaining service charge is assessed for a refund</li>
            <li><strong>After form submission on government portal:</strong> the Digital Cafe Online service charge is normally not refundable, because the work is complete</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            To cancel, use the tracking page or contact us via WhatsApp with your tracking code.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">2. Failed Portal Submissions & Server Downtime</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>If the government portal is down or returns an error, we retry the submission</li>
            <li>If submission cannot be completed because of sustained portal issues, you may request a full refund of the Digital Cafe Online service charge</li>
            <li>{{ config('ui.disclosure.government_fee_refund') }}</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">3. Duplicate Payments</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>If you accidentally pay twice for the same application, contact us immediately with both transaction IDs</li>
            <li>Duplicate Digital Cafe Online service charges are refunded to the original payment method once the duplicate is confirmed</li>
            <li>Duplicate government fees collected with your payment are tracked separately and handled with the refund review</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">4. How to Request a Refund</h2>
        <ol class="list-decimal list-inside space-y-2 text-saas-slate">
            <li>Contact us via WhatsApp (@if (config('services.whatsapp.admin_number')) {{ config('services.whatsapp.admin_number') }} @else the contact details on this site @endif) or email (refunds@digitalcafeonline.in)</li>
            <li>Provide your tracking code (e.g., TDP-XXXX-XXXX) and registered mobile number</li>
            <li>State the reason for refund request</li>
            <li>Our team reviews the request and confirms the outcome</li>
            <li>Approved refunds are processed to the original payment method and tracked until the gateway confirms the refund</li>
        </ol>
        <p class="text-saas-slate leading-relaxed mt-4">
            Refunds are issued to the original payment method. Cash payments are refunded via UPI/bank transfer.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">5. Non-Refundable Scenarios</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Government application fees collected with your payment</li>
            <li>Services where the operator has completed form submission</li>
            <li>Applications rejected due to applicant-provided incorrect information</li>
            <li>Digital Cafe Online service charges for completed custom tasks</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            {{ config('ui.disclosure.government_fee_inline') }}
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">6. Refund Processing</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Your request is reviewed and the outcome is confirmed before any refund is created</li>
            <li>An approved refund is sent to the original payment method and tracked until the payment gateway confirms it</li>
            <li>The gateway, not this platform, controls when the money reaches your account</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">7. Contact for Refund Queries</h2>
        <ul class="list-disc list-inside space-y-1 text-saas-slate">
            <li>WhatsApp: @if (config('services.whatsapp.admin_number')) {{ config('services.whatsapp.admin_number') }} (type "REFUND" + your tracking code) @else use the tracking page to reach us @endif</li>
            <li>Email: refunds@digitalcafeonline.in</li>
            <li>Address: Uttar Pradesh, India (address to be updated)</li>
        </ul>
    </section>
</article>
@endsection
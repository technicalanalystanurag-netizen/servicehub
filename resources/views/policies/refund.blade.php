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
            <li><strong>Before operator assignment:</strong> 100% refund of Digital Cafe Online desk fee (official government fee is non-refundable as paid directly to government)</li>
            <li><strong>After operator assigned but before submission:</strong> 50% refund of Digital Cafe Online desk fee</li>
            <li><strong>After form submission on government portal:</strong> No refund of Digital Cafe Online desk fee (work completed)</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            To cancel, use the tracking page or contact us via WhatsApp with your tracking code.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">2. Failed Portal Submissions & Server Downtime</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>If the government portal is down or returns an error, we will retry submission within 24 hours</li>
            <li>If submission cannot be completed within 48 hours due to sustained portal issues, you may request a full refund of the Digital Cafe Online desk fee</li>
            <li>Official government fees are never refunded by Digital Cafe Online (paid directly to government)</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">3. Duplicate Payments</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>If you accidentally pay twice for the same application, contact us immediately with both transaction IDs</li>
            <li>Duplicate Digital Cafe Online desk fees will be refunded within 5 business days</li>
            <li>Duplicate official government fees must be addressed with the respective government department</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">4. How to Request a Refund</h2>
        <ol class="list-decimal list-inside space-y-2 text-saas-slate">
            <li>Contact us via WhatsApp ({{ config('ui.business.phone', 'Contact via platform') }}) or email (refunds@digitalcafeonline.in)</li>
            <li>Provide your tracking code (e.g., TDP-XXXX-XXXX) and registered mobile number</li>
            <li>State the reason for refund request</li>
            <li>Our team will review within 2 business days</li>
            <li>Approved refunds are processed to the original payment method within 5-7 business days</li>
        </ol>
        <p class="text-saas-slate leading-relaxed mt-4">
            Refunds are issued to the original payment method. Cash payments are refunded via UPI/bank transfer.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">5. Non-Refundable Scenarios</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Government application fees (paid directly to government portals)</li>
            <li>Services where the operator has completed form submission</li>
            <li>Applications rejected due to applicant-provided incorrect information</li>
            <li>Cancellation requests after 48 hours of submission</li>
            <li>Digital Cafe Online desk fees for completed custom tasks</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">6. Refund Processing Timeline</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Review: 2 business days</li>
            <li>Approval: 1 business day</li>
            <li>Processing: 3-5 business days to original payment method</li>
            <li>Total: 5-8 business days from request</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">7. Contact for Refund Queries</h2>
        <ul class="list-disc list-inside space-y-1 text-saas-slate">
            <li>WhatsApp: {{ config('ui.business.phone', 'Contact via platform') }} (type "REFUND" + your tracking code)</li>
            <li>Email: refunds@digitalcafeonline.in</li>
            <li>Address: Uttar Pradesh, India (address to be updated)</li>
        </ul>
    </section>
</article>
@endsection
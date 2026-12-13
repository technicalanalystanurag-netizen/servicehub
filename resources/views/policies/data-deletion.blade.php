@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Policy</p>
            <h1 class="mt-2 max-w-3xl font-display text-5xl font-semibold tracking-tight text-saas-navy">Citizen Data Deletion Protocol</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Exercise your right to erasure under the DPDP Act. Permanently delete your uploaded documents and personal data.</p>
        </div>
    </div>
</section>

<article class="max-w-2xl mx-auto prose-saas space-y-8">
    <section class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6">
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">Self-Service Data Erasure Request</h2>
        <p class="text-saas-slate leading-relaxed mb-6">
            Enter your tracking code and registered mobile number to permanently purge all your uploaded documents from our encrypted vault. 
            This action is irreversible and complies with the Digital Personal Data Protection Act, 2023.
        </p>

        <form method="POST" action="{{ route('data.deletion.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label for="tracking_code" class="block font-bold text-sm text-saas-navy mb-1">Tracking Code <span class="text-saas-danger">*</span></label>
                <input type="text" 
                       id="tracking_code" 
                       name="tracking_code" 
                       placeholder="e.g. TDP-K9X7-2M4P" 
                       class="w-full bg-white border-2 border-ink rounded-xl px-4 py-3 font-mono uppercase font-bold text-center text-saas-navy placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-forest shadow-inner tracking-wider"
                       required
                       autocomplete="off">
                <p class="mt-1 text-xs text-saas-slate">Format: TDP-XXXX-XXXX (from your receipt)</p>
            </div>

            <div>
                <label for="mobile_number" class="block font-bold text-sm text-saas-navy mb-1">Registered Mobile Number <span class="text-saas-danger">*</span></label>
                <input type="tel" 
                       id="mobile_number" 
                       name="mobile_number" 
                       placeholder="e.g. 9876543210" 
                       maxlength="10"
                       class="w-full bg-white border-2 border-ink rounded-xl px-4 py-3 text-saas-navy placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-forest"
                       required
                       autocomplete="tel">
                <p class="mt-1 text-xs text-saas-slate">Must match the mobile number used during application</p>
            </div>

            <div class="bg-saas-danger/10 border border-saas-danger/30 text-saas-danger p-4 rounded-lg">
                <p class="font-bold text-sm">⚠️ This action is irreversible.</p>
                <p class="text-sm mt-1">All uploaded documents (Aadhaar, photos, certificates, payment screenshots) will be permanently deleted from our encrypted vault. You will not be able to recover them.</p>
            </div>

            <button type="submit" 
                    class="w-full bg-saas-danger hover:bg-red-700 text-white font-bold text-lg py-4 rounded-xl border-2 border-red-700 shadow-lg wobbly-btn">
                Purge My Uploaded Documents Immediately ➔
            </button>
        </form>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">What Gets Deleted</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>All uploaded identity documents (Aadhaar, PAN, photos, certificates)</li>
            <li>Payment screenshots and receipts</li>
            <li>Custom task documents and descriptions</li>
            <li>Operator notes and remarks related to your documents</li>
            <li>Document verification records</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            <strong>Not deleted:</strong> Application tracking records (tracking code, status, timestamps), billing records (required for accounting), and communication logs (required for legal compliance).
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">Digital Shredder Protocol</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            Our deletion process follows the <strong>Digital Shredder Protocol</strong>:
        </p>
        <ol class="list-decimal list-inside space-y-2 text-saas-slate">
            <li>Request validated against tracking code + mobile number</li>
            <li>All associated encrypted files located in vault</li>
            <li>Files securely overwritten (DoD 5220.22-M standard)</li>
            <li>Database references anonymized (tracking code retained for audit)</li>
            <li>Deletion logged in immutable audit trail</li>
            <li>Confirmation sent to registered mobile via WhatsApp</li>
        </ol>
        <p class="text-saas-slate leading-relaxed mt-4">
            The process completes within 24 hours. You will receive a confirmation with a deletion certificate.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">What Is NOT Deleted (Legal Retention)</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            Certain records must be retained per legal requirements:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Application tracking records (code, status, timestamps) — for audit trail</li>
            <li>Billing/payment records — required for tax compliance (7 years)</li>
            <li>Communication logs (WhatsApp/email timestamps) — for dispute resolution</li>
            <li>Operator assignment logs — for accountability</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            These records are anonymized (personal identifiers removed) but retained in aggregated form.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">Confirmation & Certificate</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            Upon successful deletion, you will receive:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>WhatsApp confirmation with deletion timestamp</li>
            <li>Digital Deletion Certificate (PDF) with unique certificate ID</li>
            <li>List of purged document types and counts</li>
            <li>Audit trail reference for future verification</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">Need Help?</h2>
        <ul class="list-disc list-inside space-y-1 text-saas-slate">
            <li>WhatsApp: {{ config('ui.business.phone', 'Contact via platform') }} (type "DELETE" + your tracking code)</li>
            <li>Email: privacy@digitalcafeonline.in</li>
            <li>Data Protection Officer: privacy@digitalcafeonline.in</li>
        </ul>
    </section>
</article>
@endsection
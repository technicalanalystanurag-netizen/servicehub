@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Policy</p>
            <h1 class="mt-2 max-w-3xl font-display text-5xl font-semibold tracking-tight text-saas-navy">Terms of Service</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">By using Digital Cafe Online, you agree to these terms. Last updated: {{ now()->format('F j, Y') }}</p>
        </div>
    </div>
</section>

<article class="max-w-3xl mx-auto prose-saas space-y-8">
    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">1. Independent Service Provider Notice</h2>
        <p class="text-saas-slate leading-relaxed">
            Digital Cafe Online is an independent private digital documentation service desk and cyber cafe service. 
            <strong>We are NOT affiliated with, endorsed by, or an agency of any government recruitment commission, university, or government department.</strong>
            We act as a technical intermediary to help citizens accurately fill and submit forms on official government portals.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">2. Separation of Fees</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            Our pricing is transparent and separated into two components:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Digital Cafe Online Desk Fee:</strong> A nominal technical service fee (₹30–₹120) for operator typing, document scanning, photo sizing, portal submission, and quality assurance.</li>
            <li><strong>Official Government Fee:</strong> The actual government application fee charged by the respective department/portal, paid directly to the government.</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            <strong>The Digital Cafe Online desk fee does NOT include the official government application fee.</strong> 
            Official fees are paid directly to the respective government portal during submission. 
            We display both amounts clearly before you proceed.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">3. Applicant Accuracy & Verification Responsibilities</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            You are solely responsible for the accuracy and completeness of all information and documents you provide:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>All personal details (name, DOB, address, contact info) must match your official documents</li>
            <li>Uploaded documents must be clear, legible, and valid (not expired)</li>
            <li>You must review the filled form before operator submission</li>
            <li>Any errors due to incorrect information provided by you are your responsibility</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">4. No Guarantee of Selection or Outcome</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            <strong>Digital Cafe Online assists exclusively with technical form data-entry, document compression, and portal submission.</strong>
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Candidate eligibility is determined solely by the examining authority/university/government commission</li>
            <li>Examination admit card issuance depends solely on the official authority</li>
            <li>Scrutiny, merit lists, and final selections are determined entirely and independently by the relevant authority</li>
            <li>Digital Cafe Online cannot guarantee job selection, exam approval, certificate issuance, or any specific outcome</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            Our role ends at accurate form submission and receipt delivery. Post-submission processes are entirely outside our control.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">5. Service Availability & Modifications</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Services are subject to government portal availability and operating hours</li>
            <li>We may temporarily suspend services for maintenance or portal downtime</li>
            <li>Prices and service offerings may change with notice</li>
            <li>We reserve the right to refuse service for incomplete/invalid documentation</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">6. Intellectual Property</h2>
        <p class="text-saas-slate leading-relaxed">
            All Digital Cafe Online branding, website content, designs, and technology are our property. 
            Government form layouts and content belong to respective government authorities. 
            You retain ownership of your personal documents and data.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">7. Limitation of Liability</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            To the maximum extent permitted by law:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Digital Cafe Online is not liable for government portal errors, delays, or rejections</li>
            <li>We are not liable for indirect, consequential, or punitive damages</li>
            <li>Our total liability is limited to the Digital Cafe Online desk fee paid for the specific service</li>
            <li>We are not liable for third-party actions (government portals, payment processors, WhatsApp)</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">8. Governing Law & Jurisdiction</h2>
        <p class="text-saas-slate leading-relaxed">
            These Terms are governed by the laws of India. 
            Any disputes shall be subject to the exclusive jurisdiction of courts in Uttar Pradesh, India.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">9. Changes to Terms</h2>
        <p class="text-saas-slate leading-relaxed">
            We may update these Terms with notice. Continued use constitutes acceptance. 
            Material changes will be notified via WhatsApp/email and posted here with a revised date.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">10. Contact</h2>
        <p class="text-saas-slate leading-relaxed">
            Questions about these Terms? Contact us at:
        </p>
        <ul class="list-disc list-inside space-y-1 text-saas-slate">
            <li>Email: legal@digitalcafeonline.in</li>
            <li>Phone/WhatsApp: {{ config('ui.business.phone', 'Contact via platform') }}</li>
            <li>Address: Uttar Pradesh, India (address to be updated)</li>
        </ul>
    </section>
</article>
@endsection
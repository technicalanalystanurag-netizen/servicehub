@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Policy</p>
            <h1 class="mt-2 max-w-3xl font-display text-5xl font-semibold tracking-tight text-saas-navy">Privacy Policy & Citizen Data Protection</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">How we collect, use, and protect your personal information. Last updated: {{ now()->format('F j, Y') }}</p>
        </div>
    </div>
</section>

<article class="max-w-3xl mx-auto prose-saas space-y-8">
    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">1. Commitment to Citizen Privacy</h2>
        <p class="text-saas-slate leading-relaxed">
            Digital Cafe Online ("we", "our", "us") is committed to protecting the privacy of every citizen who uses our cyber cafe and digital documentation services. 
            This Privacy Policy explains what information we collect, how we use it, and your rights under the Digital Personal Data Protection Act, 2023 (DPDP Act) and other applicable laws.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">2. Information We Collect</h2>
        <p class="text-saas-slate leading-relaxed mb-4">We collect the following categories of personal information:</p>
        
        <h3 class="font-display text-xl font-semibold text-saas-navy mb-2">2.1 Information You Provide Directly</h3>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Identity Information:</strong> Full name, mobile number, email address</li>
            <li><strong>Government ID Documents:</strong> Aadhaar, PAN, Voter ID, Driving License, Passport (uploaded for form processing)</li>
            <li><strong>Application Details:</strong> Service requests, form data, supporting certificates, photographs</li>
            <li><strong>Communication:</strong> WhatsApp messages, support tickets, feedback</li>
        </ul>

        <h3 class="font-display text-xl font-semibold text-saas-navy mb-2 mt-4">2.2 Information Collected Automatically</h3>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Usage Data:</strong> Pages visited, services viewed, time spent, device information</li>
            <li><strong>Technical Data:</strong> IP address, browser type, operating system, referral source</li>
            <li><strong>Cookies & Similar Technologies:</strong> As described in our Cookie Policy (see Section 5)</li>
        </ul>

        <h3 class="font-display text-xl font-semibold text-saas-navy mb-2 mt-4">2.3 Information from Third Parties</h3>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>Payment processors (Cashfree) for transaction verification</li>
            <li>Government portals for form submission status</li>
            <li>WhatsApp Business API for notification delivery</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">3. The Digital Shredder Protocol (Data Retention & Deletion)</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            We enforce a strict <strong>Digital Shredder Protocol</strong> aligned with DPDP Act best practices:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Encrypted Temporary Vault:</strong> Uploaded documents are stored in AES-256 encrypted storage solely to complete your requested form.</li>
            <li><strong>Auto-Deletion Trigger:</strong> Once your submission receipt is generated and delivered to your WhatsApp, your files are queued for permanent deletion.</li>
            <li><strong>Retention Period:</strong> Documents are retained for a maximum of 30 days after service completion, then permanently erased.</li>
            <li><strong>No Monetization:</strong> We never sell, rent, or monetize citizen data. Your documents are never used for advertising or profiling.</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            You can request immediate deletion at any time via our <a href="{{ route('data.deletion') }}" class="text-saas-orange-text hover:underline">Data Deletion Portal</a>.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">4. How We Use Your Data</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Service Fulfillment:</strong> Process government form submissions, certificate applications, and exam registrations</li>
            <li><strong>Communication:</strong> Send tracking codes, status updates, and receipts via WhatsApp</li>
            <li><strong>Quality & Security:</strong> Monitor service quality, prevent fraud, ensure platform stability</li>
            <li><strong>Legal Compliance:</strong> Meet DPDP Act, IT Act, and government portal requirements</li>
            <li><strong>Service Improvement:</strong> Analyze aggregated usage patterns (with consent) to enhance our services</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">5. Cookies, Web Beacons & Third-Party Advertising</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            We use cookies and similar technologies to improve your experience. Our Consent Management Platform lets you control non-essential cookies:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Necessary (Always On):</strong> Session management, security, form functionality</li>
            <li><strong>Analytics (Optional):</strong> Google Analytics for usage insights</li>
            <li><strong>Advertising (Optional):</strong> Google AdSense for ad personalization</li>
            <li><strong>Functional (Optional):</strong> Facebook SDK for login/sharing, chat widget</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            You can manage your preferences anytime via the Consent Banner or our <a href="{{ route('privacy') }}" class="text-saas-orange-text hover:underline">Cookie Policy</a>.
            Opt-out links: 
            <a href="https://www.google.com/settings/ads" class="text-saas-orange-text hover:underline" target="_blank" rel="noopener">Google Ads Settings</a>, 
            <a href="https://www.aboutads.info/choices/" class="text-saas-orange-text hover:underline" target="_blank">About Ads Choices</a>, 
            <a href="https://optout.networkadvertising.org" class="text-saas-orange-text hover:underline" target="_blank">Network Advertising Opt-out</a>.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">6. Data Sharing & Disclosure</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            We do not sell your personal information. We share data only in these limited circumstances:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Service Providers:</strong> Payment processors (Cashfree), cloud storage, notification services (under strict contracts)</li>
            <li><strong>Government Portals:</strong> Only the data required for form submission on official government websites</li>
            <li><strong>Legal Requirements:</strong> When required by law, court order, or regulatory authority</li>
            <li><strong>Business Transfers:</strong> In case of merger/acquisition, with notice and continued privacy protection</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">7. Your Rights (Under DPDP Act)</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            As a data principal, you have the following rights:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Right to Access:</strong> Request a copy of your personal data</li>
            <li><strong>Right to Correction:</strong> Update inaccurate or incomplete data</li>
            <li><strong>Right to Erasure:</strong> Request deletion via our <a href="{{ route('data.deletion') }}" class="text-saas-orange-text hover:underline">Data Deletion Portal</a></li>
            <li><strong>Right to Portability:</strong> Receive your data in a structured format</li>
            <li><strong>Right to Object:</strong> Opt out of processing for marketing/analytics</li>
            <li><strong>Right to Withdraw Consent:</strong> At any time, without affecting prior processing</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">8. Security Measures</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li>AES-256 encryption for documents at rest (Digital Shredder vault)</li>
            <li>TLS 1.3 for data in transit</li>
            <li>Signed, time-limited URLs for document access (15-minute TTL)</li>
            <li>Role-based access control (citizen, operator, admin)</li>
            <li>Regular security audits and penetration testing</li>
        </ul>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">9. Children's Privacy</h2>
        <p class="text-saas-slate leading-relaxed">
            Our services are not directed to children under 18. We do not knowingly collect data from minors without verifiable parental consent.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">10. Grievance Redressal & Data Protection Officer</h2>
        <p class="text-saas-slate leading-relaxed mb-4">
            For privacy concerns, complaints, or to exercise your rights:
        </p>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Data Protection Officer:</strong> privacy@digitalcafeonline.in</li>
            <li><strong>Grievance Officer:</strong> grievances@digitalcafeonline.in</li>
            <li><strong>Phone:</strong> {{ config('ui.business.phone', 'Contact via platform') }} (WhatsApp available)</li>
            <li><strong>Address:</strong> Uttar Pradesh, India (address to be updated)</li>
        </ul>
        <p class="text-saas-slate leading-relaxed mt-4">
            We aim to respond to all grievances within 7 business days as per DPDP Act requirements.
        </p>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">11. Changes to This Policy</h2>
        <p class="text-saas-slate leading-relaxed">
            We may update this policy to reflect legal or operational changes. Material changes will be notified via WhatsApp/email and posted here with a revised "Last Updated" date.
        </p>
    </section>
</article>
@endsection
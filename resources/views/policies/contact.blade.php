@extends('layouts.app')

@php
    $contactWhatsAppNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number'));
@endphp

@section('content')
@if(app()->environment('qa'))
<section class="mx-auto max-w-3xl rounded-2xl border border-saas-border bg-saas-surface p-8 shadow-sm" role="status">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">QA support information</p>
    <h1 class="mt-3 font-display text-3xl font-semibold text-saas-navy">Contact channels are disabled in QA</h1>
    <p class="mt-4 leading-7 text-saas-slate">This isolated environment is not connected to a live support desk. Do not enter personal information or try to send a message, call, or WhatsApp. Use only the synthetic test data shown in the QA guide.</p>
</section>
@else
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Contact</p>
            <h1 class="mt-2 max-w-3xl font-display text-5xl font-semibold tracking-tight text-saas-navy">Contact Our Cyber Cafe Desk</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">We're here to help. Reach out via WhatsApp, email, or visit our desk.</p>
        </div>
    </div>
</section>

<article class="max-w-3xl mx-auto prose-saas space-y-8">
    <section class="grid gap-6 md:grid-cols-2">
        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6">
            <h2 class="font-display text-xl font-bold text-saas-navy mb-4">Instant Helpline & WhatsApp</h2>
            <p class="text-saas-slate leading-relaxed mb-4">Fastest way to reach us — typically replies within minutes.</p>
            <div class="space-y-3">
                @if($contactWhatsAppNumber !== '')
                    <a href="https://wa.me/{{ $contactWhatsAppNumber }}?text=Namaste%20Digital%20Cafe%20Online%2C%20I%20need%20help%20with"
                       target="_blank" rel="noopener"
                       class="flex items-center gap-3 bg-saas-success hover:bg-emerald-600 text-white px-4 py-3 rounded-xl transition wobbly-btn">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.466-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.139-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.148-.669-1.612-.916-2.207-.247-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.262.489 1.694.626.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.21-.57-.347z"/></svg>
                        <span class="font-hand font-bold text-lg">Chat on WhatsApp</span>
                    </a>
                @endif
                <a href="tel:{{ config('ui.business.phone') }}" 
                   class="flex items-center gap-3 bg-terracotta hover:bg-terracotta-dark text-white px-4 py-3 rounded-xl transition wobbly-btn">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1C10 21 3 14 3 4S14 3 14 4c0 .55.45 1 1 1h3.5c1.25 0 2.45.2 3.57.57.35.11.75.03 1.02-.24l2.2-2.2c2.83-1.44 5.15-3.76 6.59-6.59-1.31-1.31-3.43-2.13-5.73-2.13-4.02 0-7.39 3.02-7.39 7.39 0 2.3 1.05 4.43 2.73 5.73z"/></svg>
                    <span class="font-hand font-bold text-lg">Call Desk</span>
                </a>
            </div>
        </div>

        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6">
            <h2 class="font-display text-xl font-bold text-saas-navy mb-4">Desk Office Address</h2>
            <address class="text-saas-slate leading-relaxed not-italic space-y-2">
                <p><strong>Digital Cafe Online Cyber Cafe Desk</strong></p>
                <p>Uttar Pradesh, India</p>
                <p>Uttar Pradesh, India</p>
                <p class="mt-4">
                    <a href="#" 
                       target="_blank" rel="noopener"
                       class="text-saas-orange-text hover:underline flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <span>View on Google Maps</span>
                    </a>
                </p>
            </address>
        </div>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">Send Us a Message</h2>
        <p class="text-saas-slate leading-relaxed mb-6">For detailed inquiries, grievances, or feedback, use the form below. We typically respond within 24 hours.</p>
        
        <form method="POST" action="{{ route('contact.submit') }}" class="space-y-5">
            @csrf
            
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="name" class="block font-bold text-sm text-saas-navy mb-1">Your Full Name <span class="text-saas-danger">*</span></label>
                    <input type="text" id="name" name="name" required
                           class="w-full bg-white border-2 border-ink rounded-xl px-4 py-3 text-saas-navy placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-forest">
                </div>
                
                <div>
                    <label for="mobile" class="block font-bold text-sm text-saas-navy mb-1">WhatsApp / Mobile Number <span class="text-saas-danger">*</span></label>
                    <input type="tel" id="mobile" name="mobile" required maxlength="10"
                           class="w-full bg-white border-2 border-ink rounded-xl px-4 py-3 text-saas-navy placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-forest">
                </div>
            </div>
            
            <div>
                <label for="email" class="block font-bold text-sm text-saas-navy mb-1">Email Address <span class="text-saas-danger">*</span></label>
                <input type="email" id="email" name="email" required
                       class="w-full bg-white border-2 border-ink rounded-xl px-4 py-3 text-saas-navy placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-forest">
            </div>
            
            <div>
                <label for="topic" class="block font-bold text-sm text-saas-navy mb-1">Service or Topic <span class="text-saas-danger">*</span></label>
                <select id="topic" name="topic" required
                        class="w-full bg-white border-2 border-ink rounded-xl px-4 py-3 text-saas-navy focus:outline-none focus:ring-2 focus:ring-forest appearance-none bg-no-repeat bg-right pr-10"
                        style="background-image: url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E\"); background-position: right 0.5rem center; background-size: 1.5em 1.5em;">
                    <option value="" disabled selected>Select a topic</option>
                    <option value="competitive_exam">Competitive Exam Form (SSC, JSSC, UPSC)</option>
                    <option value="college_admission">College or University Admission</option>
                    <option value="scholarship">Scholarship Application (e-Kalyan, NSP)</option>
                    <option value="certificate_passport">Government Certificate / Passport</option>
                    <option value="status_query">Application Status or Correction Query</option>
                    <option value="general">General Inquiry / Grievance Redressal</option>
                </select>
            </div>
            
            <div>
                <label for="message" class="block font-bold text-sm text-saas-navy mb-1">How Can We Assist You? <span class="text-saas-danger">*</span></label>
                <textarea id="message" name="message" rows="5" required
                          class="w-full bg-white border-2 border-ink rounded-xl px-4 py-3 text-saas-navy placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-forest resize-none"
                          placeholder="Describe your query, issue, or request in detail..."></textarea>
            </div>
            
            <button type="submit" class="w-full sm:w-auto bg-saas-orange hover:bg-saas-orange-dark text-white px-8 py-3 rounded-xl font-bold text-lg border-2 border-ink shadow-ink wobbly-btn">
                Send Message to Desk ✉️
            </button>
        </form>
    </section>

    <section>
        <h2 class="font-display text-2xl font-bold text-saas-navy mb-4">Other Ways to Reach Us</h2>
        <ul class="list-disc list-inside space-y-2 text-saas-slate">
            <li><strong>Email:</strong> support@digitalcafeonline.in (general), refunds@digitalcafeonline.in (refunds), privacy@digitalcafeonline.in (privacy)</li>
            <li><strong>Grievance Redressal:</strong> grievances@digitalcafeonline.in (responded within 7 business days)</li>
            <li><strong>Data Protection Officer:</strong> privacy@digitalcafeonline.in (DPDP Act complaints)</li>
        </ul>
    </section>
</article>
@endif
@endsection
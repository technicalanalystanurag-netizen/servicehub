@extends('layouts.app')

@section('content')
<div class="content-container py-8 sm:py-10">

@if(session('warning'))
    <div class="mb-6 rounded-xl border border-saas-warning/30 bg-saas-warning/10 p-4 text-sm text-saas-navy" role="status">{{ session('warning') }}</div>
@endif

<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
        <div class="max-w-3xl">
            <h1 class="font-display text-3xl font-semibold tracking-tight text-saas-navy sm:text-4xl lg:text-5xl">{{ $service->hindi_name ?? $service->name }}</h1>
            @if($service->hindi_name)
                <p class="mt-2 text-sm font-medium text-saas-slate">{{ $service->name }}</p>
            @endif
            <p class="mt-4 max-w-2xl text-base leading-7 text-saas-slate">{{ $service->short_description }}</p>
            <p class="mt-3 max-w-2xl leading-7 text-saas-slate">{{ $service->description }}</p>
        </div>
        <div class="shrink-0">
            @if($service->requiresManualQuote())
                <a href="{{ route('services.custom-task') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-saas-orange hover:bg-saas-orange-dark text-saas-navy px-6 py-3 text-sm font-semibold transition">
                    Request a Quote
                    <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                </a>
            @elseif($service->hasApprovedCafeCharge())
                <a href="{{ route('services.apply', $service) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-saas-orange hover:bg-saas-orange-dark text-saas-navy px-6 py-3 text-sm font-semibold transition shadow-sm">
                    Apply Now
                    <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                </a>
            @else
                <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-saas-navy hover:bg-saas-navy-light text-white px-6 py-3 text-sm font-semibold transition">
                    Ask About Availability
                    <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                </a>
            @endif
        </div>
    </div>
</section>

<section class="mb-8 overflow-hidden rounded-2xl border border-saas-border bg-saas-bg">
    <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->coverImageAlt() }}" width="1200" height="675" fetchpriority="high" decoding="async" class="max-h-[28rem] w-full object-cover">
</section>

<section class="mb-8">
    <div class="grid gap-8 lg:grid-cols-3">
        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6">
            <h2 class="font-display text-lg font-semibold text-saas-navy mb-4">Service Details</h2>
            <dl class="space-y-4">
                <div class="border-b border-saas-border pb-3">
                    <dt class="text-sm text-saas-slate">Digital Cafe service charge</dt>
                    <dd class="mt-1 text-sm font-semibold text-saas-navy">
                        @if($service->requiresManualQuote())
                            Manual quotation after operator review
                        @elseif($service->hasApprovedCafeCharge())
                            ₹{{ number_format((float) $service->cafe_service_charge, 2) }}
                        @else
                            Pending
                        @endif
                    </dd>
                </div>
                <div class="border-b border-saas-border pb-3">
                    <dt class="text-sm text-saas-slate">Official government fee</dt>
                    <dd class="mt-1 text-sm font-semibold text-saas-navy">
                        @if($service->hasVerifiedGovernmentFee())
                            ₹{{ number_format((float) $service->government_fee, 2) }}
                        @else
                            {{ $service->government_fee_note ?: 'Varies; check the official portal.' }}
                        @endif
                    </dd>
                    @if($service->government_fee_source_url)
                        <a href="{{ $service->government_fee_source_url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block text-xs font-semibold text-saas-orange-text underline">Fee source (official portal)</a>
                    @endif
                </div>
                <div class="bg-saas-warning/10 border border-saas-warning/30 rounded-lg p-3">
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-saas-warning flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 011-1h1a1 1 0 100-2H9z" clip-rule="evenodd"></path>
                        </svg>
                        <div class="text-xs text-saas-slate">
                            <strong>Fee transparency:</strong> Government fees are separate from the Digital Cafe charge. A combined total is shown only when every applicable component has a verified amount and source.
                        </div>
                    </div>
                </div>
                <div class="flex justify-between border-b border-saas-border pb-2">
                    <dt class="text-sm text-saas-slate">Applicable tax</dt>
                    <dd class="text-right text-sm font-semibold text-saas-navy">
                        @if($service->hasVerifiedTaxAmount())
                            ₹{{ number_format((float) $service->tax_amount, 2) }}
                        @else
                            Pending verification
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between border-b border-saas-border pb-2">
                    <dt class="text-sm text-saas-slate">Estimated Time</dt>
                    <dd class="text-sm font-semibold text-saas-navy">{{ $service->duration }} minutes</dd>
                </div>
                <div class="flex justify-between border-b border-saas-border pb-2">
                    <dt class="text-sm text-saas-slate">Category</dt>
                    <dd class="text-sm font-semibold text-saas-navy">{{ $service->category?->name ?? 'General' }}</dd>
                </div>
                <div class="flex justify-between border-b border-saas-border pb-2">
                    <dt class="text-sm text-saas-slate">Provider</dt>
                    <dd class="text-sm font-semibold text-saas-navy">{{ $service->provider?->name ?? 'Digital Cafe Online' }}</dd>
                </div>
                <div class="flex justify-between border-b border-saas-border pb-2">
                    <dt class="text-sm text-saas-slate">Research status</dt>
                    <dd class="text-sm font-semibold text-saas-navy">{{ str($service->verification_status ?? 'requires_admin_review')->replace('_', ' ')->title() }}</dd>
                </div>
                @if($service->research_verified_at)
                    <div class="flex justify-between border-b border-saas-border pb-2">
                        <dt class="text-sm text-saas-slate">Research checked</dt>
                        <dd class="text-sm font-semibold text-saas-navy">{{ $service->research_verified_at->format('d M Y') }}</dd>
                    </div>
                @endif
            </dl>
            <div class="mt-4 rounded-lg border border-saas-border p-3 text-xs leading-5 text-saas-slate">
                <p><strong>Tax:</strong> {{ $service->tax_treatment_note ?: 'Tax treatment has not been verified.' }}</p>
                <p class="mt-2"><strong>Total payable:</strong>
                    @if($service->totalPayable() !== null)
                        ₹{{ number_format($service->totalPayable(), 2) }}
                    @else
                        Not calculated; applicable fees or tax still require verification.
                    @endif
                </p>
                @if($service->tax_source_url)
                    <a href="{{ $service->tax_source_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block font-semibold text-saas-orange-text underline">Tax source</a>
                @endif
            </div>
        </div>

        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6">
            <h2 class="font-display text-lg font-semibold text-saas-navy mb-4">Required Documents</h2>
            @if($service->document_checklist)
                <ul class="space-y-3 text-sm text-saas-slate">
                    @foreach(explode("\n", $service->document_checklist) as $doc)
                        @if(trim($doc))
                            <li class="flex items-start gap-3">
                                <i data-lucide="check-circle" class="w-4 h-4 text-saas-success mt-0.5"></i>
                                {{ trim($doc) }}
                            </li>
                        @endif
                    @endforeach
                </ul>
            @else
                <p class="text-saas-slate">The official document checklist has not been verified. Confirm the requirements for your case on the linked portal.</p>
            @endif
        </div>

        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6">
            <h2 class="font-display text-lg font-semibold text-saas-navy mb-4">Eligibility &amp; processing</h2>
            <p class="text-sm leading-6 text-saas-slate">{{ $service->eligibility ?: 'Confirm applicant-specific eligibility on the official portal.' }}</p>
            @if($service->processing_notes)
                <p class="mt-4 text-sm leading-6 text-saas-slate">{{ $service->processing_notes }}</p>
            @endif
            @if($service->official_application_url)
                <a href="{{ $service->official_application_url }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-saas-orange-text underline">
                    Open official application portal
                    <i data-lucide="external-link" class="h-4 w-4" aria-hidden="true"></i>
                </a>
            @endif
            @if($service->research_source_url)
                <p class="mt-3 text-xs text-saas-slate">
                    Research source:
                    <a href="{{ $service->research_source_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold underline">{{ parse_url($service->research_source_url, PHP_URL_HOST) }}</a>
                    @if($service->research_verified_at)
                        · checked {{ $service->research_verified_at->format('d M Y') }}
                    @endif
                </p>
            @endif
        </div>

        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6">
            <h2 class="font-display text-lg font-semibold text-saas-navy mb-4">How It Works</h2>
            <ol class="space-y-4 text-sm text-saas-slate">
                <li class="flex items-start gap-3">
                    <span class="bg-saas-navy text-white text-xs font-bold w-6 h-6 rounded-full flex-shrink-0 flex items-center justify-center mt-1">1</span>
                    <span>Send a service request with your contact details.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="bg-saas-navy text-white text-xs font-bold w-6 h-6 rounded-full flex-shrink-0 flex items-center justify-center mt-1">2</span>
                    <span>Upload your documents (photos or PDFs).</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="bg-saas-navy text-white text-xs font-bold w-6 h-6 rounded-full flex-shrink-0 flex items-center justify-center mt-1">3</span>
                    <span>An operator reviews the request. You control and review any information submitted to an official portal.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="bg-saas-navy text-white text-xs font-bold w-6 h-6 rounded-full flex-shrink-0 flex items-center justify-center mt-1">4</span>
                    <span>Receive your receipt and confirmation on WhatsApp.</span>
                </li>
            </ol>
        </div>
    </div>
</section>

</div>{{-- end content-container --}}
@endsection
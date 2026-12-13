@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Marketplace</p>
            <h1 class="mt-2 max-w-3xl font-display text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Choose Your Service</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Browse reviewed document, government-portal and cyber cafe assistance for Uttar Pradesh and India. Authority decisions and eligibility remain with the relevant department.</p>
</div>
    </div>
    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
        <form action="{{ route('services.catalog') }}" method="GET" role="search" class="grid w-full max-w-4xl grid-cols-[minmax(0,1fr)_auto] gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
            @if($selectedCategory)
                <input type="hidden" name="category" value="{{ $selectedCategory->slug }}">
            @endif
            <label for="serviceCatalogSearch" class="sr-only">Search available services</label>
            <input id="serviceCatalogSearch" type="search" name="q" value="{{ $search }}" placeholder="Search PAN, certificates, printing, exam forms..." class="col-span-2 min-w-0 rounded-xl border border-saas-border bg-white px-4 py-3 text-sm text-saas-navy placeholder:text-saas-slate focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20 sm:col-span-1">
            <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-saas-navy-light focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                <i data-lucide="search" class="h-4 w-4" aria-hidden="true"></i>
                Search
            </button>
            <div class="col-span-2 grid grid-cols-2 gap-2 sm:col-span-1 sm:w-64">
                <label class="sr-only" for="minimumServicePrice">Minimum cafe service charge</label>
                <input id="minimumServicePrice" type="number" min="0" step="0.01" name="min_price" value="{{ $minPrice }}" placeholder="Min ₹" class="min-w-0 rounded-xl border border-saas-border bg-white px-3 py-3 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
                <label class="sr-only" for="maximumServicePrice">Maximum cafe service charge</label>
                <input id="maximumServicePrice" type="number" min="0" step="0.01" name="max_price" value="{{ $maxPrice }}" placeholder="Max ₹" class="min-w-0 rounded-xl border border-saas-border bg-white px-3 py-3 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
            </div>
        </form>
        @if($search || $minPrice !== null || $maxPrice !== null)
            <a href="{{ $selectedCategory ? route('services.catalog', ['category' => $selectedCategory->slug]) : route('services.catalog') }}" class="text-sm font-semibold text-saas-slate underline underline-offset-4 hover:text-saas-orange">Clear filters</a>
        @endif
    </div>
</section>

<div class="mb-8 p-4 bg-saas-warning/10 border border-saas-warning/30 rounded-xl">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-saas-warning flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 011-1h1a1 1 0 100-2H9z" clip-rule="evenodd"></path>
        </svg>
        <div>
            <p class="text-sm font-semibold text-saas-warning">Transparent service pricing</p>
            <p class="text-xs text-saas-slate mt-1">
                Only services reviewed and approved for publication appear here. Digital Cafe charges and tax are shown separately from government fees; unverified amounts remain pending.
            </p>
        </div>
    </div>
</div>

<section id="servicesCatalog" class="scroll-mt-[90px]">
    <div class="mb-10">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate mb-4">Browse by Category</p>
        <nav aria-label="Filter services by category" class="flex flex-wrap gap-2">
            <a href="{{ route('services.catalog') }}" @if(! $selectedCategory) aria-current="page" @endif class="px-4 py-2 rounded-full text-sm font-medium transition {{ !$selectedCategory ? 'bg-saas-navy text-white' : 'bg-saas-bg text-saas-slate hover:bg-saas-border' }}">
                All Services
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('services.catalog', ['category' => $cat->slug]) }}" @if($selectedCategory && $selectedCategory->slug === $cat->slug) aria-current="page" @endif class="px-4 py-2 rounded-full text-sm font-medium transition {{ $selectedCategory && $selectedCategory->slug === $cat->slug ? 'bg-saas-navy text-white' : 'bg-saas-bg text-saas-slate hover:bg-saas-border' }}">
                    {{ $cat->emoji }} {{ $cat->name }}
                </a>
            @endforeach
        </nav>
    </div>

    <div class="mt-8 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-display text-2xl font-bold text-saas-navy">
            @if($selectedCategory)
                {{ $selectedCategory->name }}
            @elseif($search)
                Search results for &ldquo;{{ $search }}&rdquo;
            @else
                All Services
            @endif
        </h2>
        <p class="text-sm text-saas-slate" aria-live="polite">{{ $services->total() }} {{ $services->total() === 1 ? 'service' : 'services' }} available</p>
    </div>
    <div class="grid gap-6 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 mt-6">
        @if($services->count() > 0)
            @foreach($services as $service)
                <article class="group border border-saas-border bg-white rounded-2xl overflow-hidden hover:shadow-md transition">
                    <div class="relative aspect-[4/3] bg-saas-bg overflow-hidden">
                        <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->coverImageAlt() }}" width="900" height="675" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        @if($service->is_featured)
                            <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-saas-navy shadow-sm">Featured</span>
                        @endif
                    </div>
                    <div class="p-5">
                        <h3 class="font-display text-lg font-semibold text-saas-navy">{{ $service->hindi_name ?? $service->name }}</h3>
                        @if($service->hindi_name)
                            <p class="mt-1 text-xs font-medium text-saas-slate">{{ $service->name }}</p>
                        @endif
                        <span class="mt-2 inline-flex rounded-full bg-saas-bg px-2.5 py-1 text-xs font-semibold text-saas-slate">
                            {{ str($service->verification_status ?? 'requires_admin_review')->replace('_', ' ')->title() }}
                        </span>
                        <div class="mt-3 rounded-lg bg-saas-bg p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-saas-slate">Digital Cafe charge</p>
                            @if($service->hasApprovedCafeCharge())
                                <p class="mt-1 text-lg font-bold text-saas-navy">₹{{ number_format((float) $service->cafe_service_charge, 2) }}</p>
                            @else
                                <p class="mt-1 text-sm font-semibold text-saas-warning">Pending</p>
                            @endif
                            <p class="mt-2 text-xs text-saas-slate">
                                Government fee:
                                @if($service->hasVerifiedGovernmentFee())
                                    ₹{{ number_format((float) $service->government_fee, 2) }}
                                @else
                                    {{ $service->government_fee_note ?: 'Varies; check the official portal.' }}
                                @endif
                            </p>
                            <p class="mt-1 text-xs text-saas-slate">
                                Applicable tax:
                                @if($service->hasVerifiedTaxAmount())
                                    ₹{{ number_format((float) $service->tax_amount, 2) }}
                                @else
                                    Pending verification
                                @endif
                            </p>
                            <p class="mt-1 text-xs text-saas-slate">
                                Total payable:
                                @if($service->totalPayable() !== null)
                                    ₹{{ number_format($service->totalPayable(), 2) }}
                                @else
                                    Pending verification
                                @endif
                            </p>
                        </div>
                        <p class="text-sm text-saas-slate mb-3 line-clamp-2 mt-2">{{ $service->short_description }}</p>
                        <p class="text-xs leading-5 text-saas-slate line-clamp-2">
                            Documents: {{ str($service->document_checklist ?: 'Confirm applicant-specific requirements on the official portal.')->limit(100) }}
                        </p>
                        <div class="mt-4 flex flex-col gap-2">
                            <a href="{{ route('services.show', $service) }}" class="w-full border border-saas-border bg-white py-3 px-4 text-center text-sm font-semibold text-saas-navy rounded-xl transition hover:bg-saas-bg">View service details</a>
                            @if($service->requiresManualQuote())
                                <a href="{{ route('services.custom-task') }}" class="w-full bg-saas-orange hover:bg-saas-orange-dark text-white text-center py-3 px-4 text-sm font-semibold rounded-xl transition block">Request a quote</a>
                            @elseif($service->hasApprovedCafeCharge())
                                <a href="{{ route('services.apply', $service) }}" class="w-full bg-saas-orange hover:bg-saas-orange-dark text-white text-center py-3 px-4 text-sm font-semibold rounded-xl transition block">Request service</a>
                            @else
                                <a href="{{ route('contact') }}" class="w-full bg-saas-navy hover:bg-saas-navy-light text-white text-center py-3 px-4 text-sm font-semibold rounded-xl transition block">Ask about availability</a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        @else
            <div class="col-span-full text-center py-12">
                @if($search || $selectedCategory)
                    <p class="font-semibold text-saas-navy">No services match these filters.</p>
                    <p class="mt-2 text-sm text-saas-slate">Try a different search or browse another category.</p>
                @else
                    <p class="font-semibold text-saas-navy">No reviewed services are available right now.</p>
                    <p class="mt-2 text-sm text-saas-slate">Please check back soon or contact our support team.</p>
                    <a href="{{ route('contact') }}" class="mt-4 inline-flex font-semibold text-saas-orange underline underline-offset-2 hover:text-saas-orange-dark">Contact support</a>
                @endif
            </div>
        @endif
    </div>
    @if(method_exists($services, 'links'))
        <div class="mt-8">{{ $services->links() }}</div>
    @endif
</section>
 </div>

<section class="border-y border-saas-border/10 bg-saas-surface py-20 scroll-mt-[90px]" id="howItWorksSection">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="font-display text-saas-navy">
                <span class="block font-saas text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">How It Works</span>
                <span class="mt-4 block text-3xl font-semibold tracking-tight sm:text-4xl">Simple Steps to Get Your Digital Service Done</span>
            </h2>
            <p class="mt-6 max-w-2xl mx-auto leading-7 text-saas-navy-muted">Choose a reviewed service, check the fee breakdown, and send a request to Digital Cafe. This does not submit an application to a government portal.</p>
        </div>

        <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-4">
            <div class="bg-white border-2 border-saas-border rounded-2xl p-8 text-center hover:border-saas-orange transition-colors group">
                <div class="w-12 h-12 rounded-full bg-saas-navy text-white flex items-center justify-center mx-auto mb-6 group-hover:bg-saas-orange transition-colors">
                    <i data-lucide="compass" class="w-6 h-6"></i>
                </div>
                <h3 class="font-display text-xl font-semibold text-saas-navy mb-3">01. Choose Your Digital Service</h3>
                <p class="text-saas-navy-muted leading-relaxed text-sm">Browse our catalog of government forms, certificates, printing, and cyber cafe services. Pick the one you need.</p>
            </div>

            <div class="bg-white border-2 border-saas-border rounded-2xl p-8 text-center hover:border-saas-orange transition-colors group">
                <div class="w-12 h-12 rounded-full bg-saas-navy text-white flex items-center justify-center mx-auto mb-6 group-hover:bg-saas-orange transition-colors">
                    <i data-lucide="upload" class="w-6 h-6"></i>
                </div>
                <h3 class="font-display text-xl font-semibold text-saas-navy mb-3">02. Upload Required Documents</h3>
                <p class="text-saas-navy-muted leading-relaxed text-sm">Snap clear photos or PDFs of your ID proof, photos, and any supporting documents through our secure upload.</p>
            </div>

            <div class="bg-white border-2 border-saas-border rounded-2xl p-8 text-center hover:border-saas-orange transition-colors group">
                <div class="w-12 h-12 rounded-full bg-saas-navy text-white flex items-center justify-center mx-auto mb-6 group-hover:bg-saas-orange transition-colors">
                    <i data-lucide="user-check" class="w-6 h-6"></i>
                </div>
                <h3 class="font-display text-xl font-semibold text-saas-navy mb-3">03. Operator Reviews and Processes Your Request</h3>
                <p class="text-saas-navy-muted leading-relaxed text-sm">An operator can help prepare your application. You review the details and complete any steps that must be done by the applicant.</p>
            </div>

            <div class="bg-white border-2 border-saas-border rounded-2xl p-8 text-center hover:border-saas-orange transition-colors group">
                <div class="w-12 h-12 rounded-full bg-saas-navy text-white flex items-center justify-center mx-auto mb-6 group-hover:bg-saas-orange transition-colors">
                    <i data-lucide="check-circle-2" class="w-6 h-6"></i>
                </div>
                <h3 class="font-display text-xl font-semibold text-saas-navy mb-3">04. Receive Confirmation and Track Your Order</h3>
                <p class="text-saas-navy-muted leading-relaxed text-sm">Receive a tracking code after submitting your service request, then check its status online.</p>
            </div>
        </div>

        <div class="mt-12 text-center">
            <a href="{{ route('services.catalog') }}" class="inline-flex items-center justify-center bg-saas-orange hover:bg-saas-orange-dark text-white px-8 py-3 text-sm font-semibold rounded-xl transition shadow-lg shadow-saas-orange/20">
                Browse All Services
                <i data-lucide="arrow-right" class="w-4 h-4 ml-2"></i>
            </a>
        </div>
    </div>
</section>
@endsection
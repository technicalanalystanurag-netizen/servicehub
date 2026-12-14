@extends('layouts.app')

@section('content')
<div class="content-container py-8 sm:py-10">

{{-- ============================================================
     Page Introduction
     ============================================================ --}}
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <p class="eyebrow">Marketplace • हमारी ऑनलाइन सेवाएं</p>
            <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-saas-navy sm:text-4xl lg:text-5xl">
                Choose Your Service
            </h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-saas-slate">
                Browse reviewed government forms, certificates, competitive exam applications, and cyber cafe assistance.
                Authority decisions and eligibility remain with the relevant department.
                <br>
                <span class="text-xs text-saas-slate/70">
                    घर बैठे — फोटो भेजें — certified operator portal पर submit करेगा — WhatsApp पर receipt
                </span>
            </p>
        </div>
    </div>

    {{-- Search & Price Filter Row --}}
    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
        <form action="{{ route('services.catalog') }}" method="GET" role="search"
              class="flex flex-1 flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end min-w-0">
            @if($selectedCategory)
                <input type="hidden" name="category" value="{{ $selectedCategory->slug }}">
            @endif

            {{-- Search input + button --}}
            <div class="flex flex-1 min-w-0 gap-2">
                <label for="serviceCatalogSearch" class="sr-only">Search available services</label>
                <input id="serviceCatalogSearch" type="search" name="q" value="{{ $search }}"
                    placeholder="SSC Form, PAN Card, Caste Certificate, NEET..."
                    class="flex-1 min-w-0 rounded-xl border border-saas-border bg-white px-4 py-3 text-sm text-saas-navy placeholder:text-saas-slate focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
                <button type="submit"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-saas-navy-light focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                    <i data-lucide="search" class="h-4 w-4" aria-hidden="true"></i>
                    Search
                </button>
            </div>

            {{-- Price range --}}
            <div class="flex gap-2">
                <label class="sr-only" for="minimumServicePrice">Minimum cafe service charge</label>
                <input id="minimumServicePrice" type="number" min="0" step="1" name="min_price" value="{{ $minPrice }}"
                    placeholder="Min ₹"
                    class="w-28 min-w-0 rounded-xl border border-saas-border bg-white px-3 py-3 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
                <label class="sr-only" for="maximumServicePrice">Maximum cafe service charge</label>
                <input id="maximumServicePrice" type="number" min="0" step="1" name="max_price" value="{{ $maxPrice }}"
                    placeholder="Max ₹"
                    class="w-28 min-w-0 rounded-xl border border-saas-border bg-white px-3 py-3 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
            </div>
        </form>

        @if($search || $minPrice !== null || $maxPrice !== null)
            <a href="{{ $selectedCategory ? route('services.catalog', ['category' => $selectedCategory->slug]) : route('services.catalog') }}"
               class="shrink-0 text-sm font-semibold text-saas-slate underline underline-offset-4 hover:text-saas-orange-text">
               Clear filters
            </a>
        @endif
    </div>
</section>

{{-- Pricing transparency notice --}}
<div class="mb-8 rounded-xl border border-saas-warning/30 bg-saas-warning/10 p-4">
    <div class="flex items-start gap-3">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-saas-warning" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 011-1h1a1 1 0 100-2H9z" clip-rule="evenodd"></path>
        </svg>
        <div>
            <p class="text-sm font-semibold text-saas-warning">Transparent service pricing</p>
            <p class="mt-1 text-xs text-saas-slate">
                Only services reviewed and approved for publication appear here.
                Digital Cafe charges are shown separately from government fees; unverified amounts remain pending.
                Official government fees are paid directly to designated authorities.
            </p>
        </div>
    </div>
</div>

{{-- ============================================================
     Services Catalog Section
     ============================================================ --}}
<section id="servicesCatalog" class="scroll-mt-24">

    {{-- Category Filter Navigation --}}
    <div class="mb-8">
        <p class="mb-4 text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Browse by Category</p>
        <nav aria-label="Filter services by category" class="flex flex-wrap gap-2">
            <a href="{{ route('services.catalog') }}"
               @if(! $selectedCategory) aria-current="page" @endif
               class="rounded-full px-4 py-2 text-sm font-medium transition {{ !$selectedCategory ? 'bg-saas-navy text-white' : 'bg-saas-bg text-saas-slate hover:bg-saas-border' }}">
                All Services
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('services.catalog', ['category' => $cat->slug]) }}"
                   @if($selectedCategory && $selectedCategory->slug === $cat->slug) aria-current="page" @endif
                   class="rounded-full px-4 py-2 text-sm font-medium transition {{ $selectedCategory && $selectedCategory->slug === $cat->slug ? 'bg-saas-navy text-white' : 'bg-saas-bg text-saas-slate hover:bg-saas-border' }}">
                    {{ $cat->emoji ?? '' }} {{ $cat->name }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Results header --}}
    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-display text-2xl font-bold text-saas-navy">
            @if($selectedCategory)
                {{ $selectedCategory->emoji ?? '' }} {{ $selectedCategory->name }}
                @if($selectedCategory->hindi_name)
                    <span class="ml-2 text-base font-normal text-saas-slate">{{ $selectedCategory->hindi_name }}</span>
                @endif
            @elseif($search)
                Search results for &ldquo;{{ $search }}&rdquo;
            @else
                All Services
            @endif
        </h2>
        <p class="text-sm text-saas-slate" aria-live="polite">
            {{ $services->total() }} {{ $services->total() === 1 ? 'service' : 'services' }} available
        </p>
    </div>

    {{-- Service Grid --}}
    <div class="grid gap-6 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @if($services->count() > 0)
            @foreach($services as $service)
                <article class="group flex flex-col border border-saas-border bg-white rounded-2xl overflow-hidden hover:shadow-lg hover:shadow-saas-navy/10 transition duration-300">

                    {{-- Cover image --}}
                    <div class="relative aspect-[4/3] bg-saas-bg overflow-hidden">
                        <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->coverImageAlt() }}"
                             width="900" height="675" loading="lazy" decoding="async"
                             class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        @if($service->is_featured)
                            <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-saas-navy shadow-sm">Featured</span>
                        @endif
                    </div>

                    {{-- Card body --}}
                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="font-display text-sm font-semibold text-saas-navy leading-snug">
                            {{ $service->hindi_name ?? $service->name }}
                        </h3>
                        @if($service->hindi_name)
                            <p class="mt-0.5 text-xs font-medium text-saas-slate">{{ $service->name }}</p>
                        @endif

                        {{-- Fee breakdown --}}
                        <div class="mt-3 rounded-xl bg-saas-bg p-3 space-y-1.5">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wide text-saas-slate">Digital Cafe charge</span>
                                @if($service->hasApprovedCafeCharge())
                                    <span class="text-base font-bold text-saas-orange-text">₹{{ number_format((float) $service->cafe_service_charge, 0) }}</span>
                                @else
                                    <span class="text-sm font-semibold text-saas-warning">Pending</span>
                                @endif
                            </div>
                            <div class="flex items-baseline justify-between gap-2 text-xs text-saas-slate">
                                <span>Govt fee</span>
                                <span class="font-medium text-saas-navy text-right">
                                    @if($service->hasVerifiedGovernmentFee())
                                        ₹{{ number_format((float) $service->government_fee, 0) }}
                                    @else
                                        {{ $service->government_fee_note ? \Str::limit($service->government_fee_note, 28) : 'Varies / check portal' }}
                                    @endif
                                </span>
                            </div>
                            @if($service->totalPayable() !== null)
                                <div class="flex items-baseline justify-between gap-2 border-t border-saas-border pt-1.5 text-xs font-bold text-saas-navy">
                                    <span>Total</span>
                                    <span>₹{{ number_format($service->totalPayable(), 0) }}</span>
                                </div>
                            @endif
                        </div>

                        @if($service->short_description)
                            <p class="mt-3 text-xs text-saas-slate line-clamp-2 leading-relaxed">{{ $service->short_description }}</p>
                        @endif

                        {{-- Action buttons --}}
                        <div class="mt-auto pt-4 flex flex-col gap-2">
                            <a href="{{ route('services.show', $service) }}"
                               class="w-full rounded-xl border border-saas-border bg-white py-2.5 px-4 text-center text-xs font-semibold text-saas-navy transition hover:bg-saas-bg">
                               View Details
                            </a>
                            @if($service->requiresManualQuote())
                                <a href="{{ route('services.custom-task') }}"
                                   class="w-full rounded-xl bg-saas-orange hover:bg-saas-orange-dark text-white text-center py-2.5 px-4 text-xs font-semibold transition block">
                                   Request a Quote
                                </a>
                            @elseif($service->hasApprovedCafeCharge())
                                <a href="{{ route('services.apply', $service) }}"
                                   class="w-full rounded-xl bg-saas-orange hover:bg-saas-orange-dark text-white text-center py-2.5 px-4 text-xs font-semibold transition block">
                                   Request Service →
                                </a>
                            @else
                                <a href="{{ route('contact') }}"
                                   class="w-full rounded-xl bg-saas-navy hover:bg-saas-navy-light text-white text-center py-2.5 px-4 text-xs font-semibold transition block">
                                   Ask About Availability
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        @else
            <div class="col-span-full rounded-2xl border border-dashed border-saas-border bg-saas-bg py-16 text-center">
                @if($search || $selectedCategory)
                    <p class="font-semibold text-saas-navy">No services match these filters.</p>
                    <p class="mt-2 text-sm text-saas-slate">Try a different search or browse another category.</p>
                    <a href="{{ route('services.catalog') }}" class="mt-4 inline-flex font-semibold text-saas-orange-text underline underline-offset-2">View all services</a>
                @else
                    <p class="font-semibold text-saas-navy">No reviewed services are available right now.</p>
                    <p class="mt-2 text-sm text-saas-slate">Please check back soon or contact our support team.</p>
                    <a href="{{ route('contact') }}" class="mt-4 inline-flex font-semibold text-saas-orange-text underline underline-offset-2 hover:text-saas-orange-dark">Contact support</a>
                @endif
            </div>
        @endif
    </div>

    @if(method_exists($services, 'links'))
        <div class="mt-8">{{ $services->links() }}</div>
    @endif
</section>

</div>{{-- end content-container --}}

{{-- ============================================================
     How It Works – full-bleed section
     ============================================================ --}}
<section class="section-wrap border-y border-saas-border/10 bg-saas-surface py-14 sm:py-16 scroll-mt-24"
         id="howItWorksSection">
    <div class="content-container">
        <div class="mb-10 text-center">
            <p class="eyebrow">How It Works</p>
            <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-saas-navy sm:text-4xl">
                Simple Steps to Get Your Digital Service Done
            </h2>
            <p class="mt-4 mx-auto max-w-2xl text-sm leading-7 text-saas-navy-muted">
                Choose a reviewed service, upload documents, and send a request to Digital Cafe.
                <strong>This does not submit an application directly to a government portal.</strong>
            </p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['emoji' => '📝', 'num' => '01',
                 'title' => 'Choose Your Digital Service',
                 'hindi' => 'सेवा चुनें',
                 'desc'  => 'Browse our catalog of government forms, certificates, printing, and cyber cafe services. Pick the one you need.'],
                ['emoji' => '📸', 'num' => '02',
                 'title' => 'Upload Required Documents',
                 'hindi' => 'दस्तावेज़ अपलोड करें',
                 'desc'  => 'Snap clear photos or PDFs of your Aadhaar, photos, signature, and any supporting documents through our secure upload.'],
                ['emoji' => '💻', 'num' => '03',
                 'title' => 'Operator Reviews & Processes',
                 'hindi' => 'ऑपरेटर फॉर्म भरता है',
                 'desc'  => 'An operator helps prepare and submit your application. You review and authorize all information before it goes to the portal.'],
                ['emoji' => '🧾', 'num' => '04',
                 'title' => 'Receive Confirmation & Track',
                 'hindi' => 'WhatsApp पर रसीद पाएं',
                 'desc'  => 'Receive a tracking code and official receipt on WhatsApp after your service request is submitted. Check status anytime.'],
            ] as $step)
                <div class="group relative flex flex-col items-center rounded-2xl border-2 border-saas-border bg-white p-7 text-center hover:border-saas-orange transition-colors">
                    <div class="absolute -top-4 left-1/2 -translate-x-1/2 flex h-8 w-8 items-center justify-center rounded-full bg-white border-2 border-saas-navy text-xs font-bold text-saas-navy shadow-sm">
                        {{ $step['num'] }}
                    </div>
                    <div class="mt-3 text-4xl">{{ $step['emoji'] }}</div>
                    <h3 class="mt-4 font-display text-sm font-semibold text-saas-navy leading-snug">{{ $step['title'] }}</h3>
                    <p class="text-xs font-medium text-saas-orange-text mt-1">{{ $step['hindi'] }}</p>
                    <p class="mt-2 text-xs leading-relaxed text-saas-navy-muted">{{ $step['desc'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-10 text-center">
            <a href="{{ route('services.catalog') }}" class="btn-primary gap-2">
                Browse All Services
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
        </div>
    </div>
</section>
@endsection

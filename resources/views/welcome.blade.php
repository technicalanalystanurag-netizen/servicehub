@extends('layouts.app')

@section('content')
@php
    $heroSlides = [
        ['image' => config('images.hero.slides.0'), 'label' => 'People collaborating over laptops'],
        ['image' => config('images.hero.slides.1'), 'label' => 'Online form filling'],
        ['image' => config('images.hero.slides.2'), 'label' => 'Document scanning'],
        ['image' => config('images.hero.slides.3'), 'label' => 'Government certificates'],
        ['image' => config('images.hero.slides.4'), 'label' => 'Exam form assistance'],
        ['image' => config('images.hero.slides.5'), 'label' => 'Customer support'],
    ];
    $categoryIcons = [
        'Identity & Documents' => '🪪',
        'Government Certificates' => '🏆',
        'Government Schemes' => '👥',
        'Education & Exams' => '🎓',
        'Employment & Jobs' => '💼',
        'Digital & Cyber Cafe Services' => '🖨️',
    ];
    // Slugs come from the database so the catalog filter (which matches slug, not name) works.
    $categories = $homepageCategories
        ->map(fn ($category) => [
            'name' => $category->name,
            'slug' => $category->slug,
            'icon' => $categoryIcons[$category->name] ?? '📌',
        ])
        ->all();
@endphp

{{-- ============================================================ --}}
{{-- Customer homepage --}}
{{-- ============================================================ --}}
<div id="view-customer-home" class="w-full flex-col flex-1">

    {{-- Homepage Quick Tracking & Document Management Strip --}}
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-3 pb-1">
        <div class="bg-white border border-saas-border rounded-2xl p-4 sm:p-5 shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 sm:gap-6">
            <div class="flex items-start sm:items-center gap-3 sm:gap-4 w-full lg:w-auto">
                <div class="w-10 h-10 rounded-xl bg-saas-bg border border-saas-border flex items-center justify-center text-saas-navy flex-shrink-0" aria-hidden="true">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-display text-sm sm:text-base font-bold text-saas-navy leading-tight">Already submitted a booking?</h2>
                        <span class="bg-saas-bg text-saas-slate text-[11px] font-saas font-semibold px-2 py-0.5 rounded-full border border-saas-border">Citizen desk</span>
                    </div>
                    <p class="font-saas text-xs sm:text-sm text-saas-slate leading-tight mt-1">
                        Enter your booking reference to track status and manage documents.
                    </p>
                </div>
            </div>

            <form id="homepageQuickTrackForm" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center lg:w-auto" novalidate>
                <label for="homepageQuickTrackInput" class="sr-only">Booking reference</label>
                <input type="text" id="homepageQuickTrackInput" name="code" autocomplete="off" spellcheck="false"
                    placeholder="e.g. TDP-4F2K-9QXA"
                    class="w-full sm:w-64 lg:w-72 px-4 py-2.5 bg-saas-surface border border-saas-border rounded-xl text-sm font-mono uppercase font-semibold text-saas-navy placeholder:normal-case placeholder:font-sans placeholder:text-saas-slate-light focus:outline-none focus:ring-2 focus:ring-saas-orange tracking-wide"
                    aria-describedby="homepageQuickTrackHelp">
                <button id="homepageQuickTrackButton" type="submit" class="flex h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-saas-navy px-5 text-sm font-semibold text-white transition-colors hover:bg-saas-navy-light disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                    <span>Track booking</span>
                    <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </form>
        </div>
        <p id="homepageQuickTrackHelp" class="mt-2 px-1 text-xs text-saas-slate">Use the tracking code from your receipt or WhatsApp confirmation — format: <span class="font-mono font-semibold">TDP-XXXX-XXXX</span>.</p>
        <p id="homepageQuickTrackError" class="mt-1 px-1 text-xs text-red-600 hidden" role="status" aria-live="polite"></p>
    </div>

    <main class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8 sm:space-y-12 pb-28 md:pb-16 flex-1">
        <h1 class="sr-only">All Your Digital Services, Now Online — Digital Cafe Online</h1>

        {{-- ============================================================ --}}
        {{-- MOBILE HERO & CATEGORY EXPERIENCE --}}
        {{-- ============================================================ --}}
        <section class="md:hidden space-y-4 pt-1" id="mobileHeroSection">
            {{-- Mobile Hero --}}
            <div class="relative h-64 rounded-2xl bg-saas-navy overflow-hidden">
                <img src="{{ config('images.hero.slides.0') }}" alt="People working together around laptops in a shared workspace" width="1440" height="960" class="h-full w-full object-cover object-center opacity-80" loading="eager" fetchpriority="high" decoding="async" onerror="this.onerror=null;this.src='{{ config('images.fallback') }}';">
                <div class="absolute inset-0 bg-gradient-to-t from-saas-navy via-saas-navy/75 to-transparent"></div>
                <div class="absolute bottom-0 left-0 p-4 w-full">
                    <p class="text-xs font-semibold uppercase tracking-widest text-saas-orange font-saas">Online Digital Service Desk</p>
                    <p class="text-2xl font-bold text-white leading-tight">All Your Digital Services,<br><span class="text-saas-orange">Now Online.</span></p>
                    <p class="mt-2 text-sm text-white/90 max-w-sm">Get help with online forms, documents, and application tracking.</p>
                </div>
            </div>

            <div class="px-1 pt-2">
                <div class="flex flex-wrap gap-4 justify-center">
                    <a href="{{ route('services.catalog') }}" class="bg-saas-orange hover:bg-saas-orange-dark text-white px-6 py-3 text-sm font-bold rounded-xl transition shadow-lg shadow-saas-orange/30 flex items-center gap-2">
                        Explore Services →
                    </a>
                    <a href="{{ route('orders.track') }}" class="border-2 border-saas-navy text-saas-navy px-6 py-3 text-sm font-bold rounded-xl transition flex items-center gap-2">
                        Track Application
                    </a>
                </div>
            </div>

            {{-- Mobile Search Box --}}
            <form action="{{ route('services.catalog') }}" method="GET" role="search" class="px-1 relative">
                <label for="citizenServicesSearchInputMobile" class="sr-only">Search digital services</label>
                <div class="flex gap-2">
                    <div class="relative min-w-0 flex-1">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-base text-saas-slate" aria-hidden="true">🔍</span>
                        <input type="search" id="citizenServicesSearchInputMobile" name="q" oninput="handleCitizenServicesSearch(this.value)" placeholder="Search PAN card, certificates, exam forms..." class="w-full min-w-0 rounded-xl border-2 border-saas-border bg-saas-surface py-2.5 pl-10 pr-10 font-saas text-base text-saas-navy shadow-sm placeholder:text-saas-slate/70 focus:border-saas-orange focus:outline-none">
                        <button type="button" id="mobileSearchClearBtn" onclick="clearCitizenServicesSearch()" aria-label="Clear search" class="hidden absolute right-3 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-saas-navy/10 hover:bg-saas-navy/20 flex items-center justify-center text-xs font-bold text-saas-navy cursor-pointer">✕</button>
                    </div>
                    <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-saas-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-saas-navy-light focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                        <i data-lucide="search" class="h-4 w-4" aria-hidden="true"></i>
                        <span class="sr-only sm:not-sr-only">Search</span>
                    </button>
                </div>

                {{-- Instant Live Mobile Search Results Container --}}
                <div id="mobileSearchResultsContainer" class="hidden mt-2.5 bg-saas-surface border-2 border-saas-border rounded-2xl p-3 shadow-md space-y-2">
                    <div class="flex items-center justify-between border-b border-saas-border/15 pb-2">
                        <span id="mobileSearchCountBadge" class="font-saas font-bold text-sm text-saas-success">Matching categories</span>
                        <button type="button" onclick="clearCitizenServicesSearch()" class="font-saas text-xs font-bold text-saas-slate hover:text-saas-orange underline cursor-pointer">Clear ✕</button>
                    </div>
                    <div id="mobileSearchResultsList" class="space-y-2 max-h-[380px] overflow-y-auto pr-1"></div>
                    <div class="pt-1.5 border-t border-saas-border/15 text-center">
                        <a id="mobileSearchCatalogLink" href="{{ route('services.catalog') }}" class="font-saas text-xs font-bold text-saas-success hover:text-saas-orange underline block">
                            Search all services for this phrase
                        </a>
                    </div>
                </div>
            </form>

            {{-- Swipeable Horizontal Category Pills --}}
            <div class="px-1">
                <div class="no-scrollbar flex items-center gap-2 overflow-x-auto py-1 px-0.5 -mx-0.5 text-xs font-saas font-bold text-saas-navy" id="mobileCategoryPillsBar">
                    <button onclick="filterCitizenServices('all', this)" class="mobile-cat-pill active flex-shrink-0 bg-saas-orange text-white border-2 border-saas-border px-3.5 py-1.5 rounded-xl shadow-sm cursor-pointer whitespace-nowrap active:scale-95 transition-all" data-category="all">
                        [ All ]
                    </button>
                    @foreach($categories as $category)
                        <button onclick="filterCitizenServices('{{ $category['name'] }}', this)" class="mobile-cat-pill flex-shrink-0 bg-saas-surface text-saas-navy border-2 border-saas-border px-3.5 py-1.5 rounded-xl shadow-sm cursor-pointer whitespace-nowrap active:scale-95 transition-all" data-category="{{ $category['name'] }}">
                            {{ $category['icon'] }} {{ $category['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Touch-Friendly Category Cards Stack --}}
            <div class="space-y-2.5 pt-1 px-1" id="mobileCategoryCardsList">
                @forelse($categories as $category)
                    <a href="{{ route('services.category', ['category' => $category['slug']]) }}" data-category="{{ $category['name'] }}" class="bg-saas-surface hover:bg-saas-bg border-2 border-saas-border rounded-2xl p-3.5 shadow-sm flex items-center justify-between gap-3 active:scale-[0.98] transition-transform block">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-saas-orange/10 border-2 border-saas-border flex items-center justify-center text-2xl flex-shrink-0 shadow-sm">
                                {{ $category['icon'] }}
                            </div>
                            <div class="text-left">
                                <h3 class="font-display text-2xl font-bold text-saas-navy leading-tight">{{ $category['name'] }}</h3>
                                <p class="font-saas text-xs text-saas-slate">Browse {{ strtolower($category['name'] ) }} services</p>
                            </div>
                        </div>
                        <span class="text-saas-navy font-bold text-xl pr-1">›</span>
                    </a>
                @empty
                    <div class="rounded-2xl border border-saas-border bg-white p-5 text-center">
                        <p class="text-sm font-semibold text-saas-navy">Service categories are being updated.</p>
                        <a href="{{ route('services.catalog') }}" class="mt-2 inline-flex text-sm font-semibold text-saas-orange underline underline-offset-2">Browse all available services</a>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- DESKTOP HERO SECTION --}}
        {{-- ============================================================ --}}
        <section class="hidden md:block relative min-h-[520px] overflow-hidden bg-saas-navy lg:min-h-[600px]" data-slideshow aria-label="Digital Cafe Online hero">
            @foreach($heroSlides as $index => $slide)
                <div class="absolute inset-0 transition-opacity duration-1000 {{ $index === 0 ? 'opacity-100' : 'opacity-0' }}" data-slide>
                    <img src="{{ $slide['image'] }}" alt="{{ $slide['label'] }}" width="1440" height="960" decoding="async" class="h-full w-full object-cover object-center" @if($index === 0) loading="eager" fetchpriority="high" @else loading="lazy" @endif onerror="this.onerror=null;this.src='{{ config('images.fallback') }}';">
                    <div class="absolute inset-0 bg-gradient-to-r from-saas-navy/90 via-saas-navy/70 to-saas-navy/35"></div>
                </div>
            @endforeach

            <div class="relative z-10 mx-auto flex min-h-[520px] max-w-7xl flex-col justify-center px-4 py-12 sm:px-6 lg:min-h-[600px] lg:px-8">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-saas-orange text-xs font-semibold font-sans uppercase tracking-wider mb-6">
                        <i data-lucide="zap" class="w-4 h-4" aria-hidden="true"></i>
                        Online Digital Service Desk
                    </div>
                    <p class="max-w-2xl text-4xl font-bold tracking-tight sm:text-5xl lg:text-6xl font-serif-display text-white leading-tight mb-6">
                        All Your Digital Services,<br>
                        <span class="text-saas-orange">Now Online.</span>
                    </p>
                    <p class="mt-4 max-w-xl text-lg leading-7 text-white/90 font-sans">
                        Get operator help with government forms, certificates, exam applications, and everyday digital tasks.
                    </p>
                    <div class="mt-10 flex flex-wrap gap-4">
                        <a href="{{ route('services.catalog') }}" class="btn-primary flex items-center gap-2">
                            Explore Services
                            <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('orders.track') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border-2 border-white/70 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-white hover:text-saas-navy focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            Track Application
                            <i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i>
                        </a>
                    </div>
                    <form action="{{ route('services.catalog') }}" method="GET" role="search" class="mt-6 flex max-w-xl gap-2 rounded-2xl bg-white/95 p-2 shadow-xl">
                        <label for="heroServiceSearch" class="sr-only">Search available digital services</label>
                        <input id="heroServiceSearch" type="search" name="q" placeholder="Search PAN card, certificates, exam forms..." class="min-w-0 flex-1 rounded-xl border border-saas-border bg-white px-4 py-3 text-sm text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange">
                        <button type="submit" class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-saas-navy px-4 py-3 text-sm font-semibold text-white transition hover:bg-saas-navy-light focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                            <i data-lucide="search" class="h-4 w-4" aria-hidden="true"></i>
                            Find a service
                        </button>
                    </form>
                    <div class="mt-10 flex flex-wrap items-center gap-6 text-white/90">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 text-saas-orange flex items-center justify-center">
                                <i data-lucide="clock" class="w-5 h-5" aria-hidden="true"></i>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wider text-white/70">Response time</p>
                                <p class="text-sm font-semibold text-white">Operator-assisted support</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 text-saas-orange flex items-center justify-center">
                                <i data-lucide="shield-check" class="w-5 h-5" aria-hidden="true"></i>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wider text-white/70">Document handling</p>
                                <p class="text-sm font-semibold text-white">Secure encrypted uploads</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" class="absolute left-4 top-1/2 z-20 hidden h-10 w-10 -translate-y-1/2 border border-white/30 bg-white/10 text-xl text-white transition-all duration-300 hover:bg-white hover:text-saas-navy md:block rounded-full" data-prev aria-label="Previous slide">
                <i data-lucide="chevron-left" class="w-5 h-5"></i>
            </button>
            <button type="button" class="absolute right-4 top-1/2 z-20 hidden h-10 w-10 -translate-y-1/2 border border-white/30 bg-white/10 text-xl text-white transition-all duration-300 hover:bg-white hover:text-saas-navy md:block rounded-full" data-next aria-label="Next slide">
                <i data-lucide="chevron-right" class="w-5 h-5"></i>
            </button>
            <div class="absolute bottom-8 left-1/2 z-20 flex -translate-x-1/2 gap-3">
                @foreach($heroSlides as $index => $slide)
                    <button type="button" class="h-2.5 w-2.5 rounded-full bg-white/30 transition-all duration-300 hover:bg-white {{ $index === 0 ? 'bg-white' : '' }}" data-indicator="{{ $index }}" aria-label="Go to slide {{ $index + 1 }}"></button>
                @endforeach
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- TRUST BAR --}}
        {{-- ============================================================ --}}
        <section class="border-b border-saas-border/10 bg-saas-bg py-10 sm:py-14" aria-label="Digital Cafe features">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6 text-center">
                    <p class="font-sans text-sm font-semibold uppercase tracking-widest text-saas-orange">Digital Cafe features</p>
                    <p class="mt-2 text-sm text-saas-slate">Helpful assistance from your first form to final status update.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 lg:gap-6">
                @foreach([
                    ['icon' => 'laptop', 'text' => 'Operator-assisted applications'],
                    ['icon' => 'indian-rupee', 'text' => 'Clear service charges'],
                    ['icon' => 'shield-check', 'text' => 'Protected document uploads'],
                    ['icon' => 'file-text', 'text' => 'Application status tracking'],
                    ['icon' => 'headphones', 'text' => 'Dedicated operator support'],
                ] as $item)
                    <div class="flex items-center gap-3 group">
                        <div class="w-10 h-10 shrink-0 rounded-xl bg-white border border-saas-border flex items-center justify-center text-lg group-hover:bg-saas-orange group-hover:text-white transition-all duration-300 shadow-sm hover:shadow-md">
                            @if(preg_match('/^[a-z0-9\-]+$/', $item['icon']))
                                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                                @else
                                    <span class="text-xl leading-none" aria-hidden="true">{{ $item['icon'] }}</span>
                                @endif
                        </div>
                        <span class="font-sans text-sm font-semibold text-saas-navy group-hover:text-saas-orange transition-colors">{{ $item['text'] }}</span>
                    </div>
                @endforeach
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- FEATURED SERVICES --}}
        {{-- ============================================================ --}}
        <section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8" id="servicesCatalog">
            <div class="mb-12 max-w-2xl text-center">
                <p class="font-sans text-sm font-semibold uppercase tracking-widest text-saas-orange">Featured digital services</p>
                <h2 class="mt-4 font-serif-display text-4xl font-bold tracking-tight text-saas-navy sm:text-5xl">Digital services for everyday needs.</h2>
                <p class="mt-6 max-w-lg mx-auto text-lg text-saas-slate font-sans leading-relaxed">
                    Browse services that have been reviewed and approved for publication. Each listing explains the available assistance and fee status.
                </p>
            </div>
            <div class="mx-auto grid max-w-5xl gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($featuredServices as $service)
                    <div class="card-modern group">
                        <div class="aspect-[4/3] overflow-hidden bg-saas-bg border border-saas-border rounded-t-2xl">
                            <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->coverImageAlt() }}" width="900" height="675" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        </div>
                        <div class="p-6">
                            <h3 class="font-serif-display text-xl font-bold text-saas-navy mb-3">{{ $service->name }}</h3>
                            <p class="mt-2 leading-6 text-saas-slate text-sm">{{ $service->short_description }}</p>
                            <a href="{{ route('services.show', $service) }}" class="mt-6 inline-flex items-center gap-2 btn-outline text-xs font-bold py-2 px-4 rounded-lg">
                                View service
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-saas-border bg-saas-bg p-8 text-center text-sm text-saas-slate sm:col-span-2 lg:col-span-3">Featured services will appear here after research and administrator approval.</p>
                @endforelse
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- HOW IT WORKS (4 STEPS) --}}
        {{-- ============================================================ --}}
        <section class="border-b border-saas-border/10 bg-saas-bg py-20 sm:py-28" id="howItWorksSection">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <h2 class="font-serif-display text-saas-navy">
                        <span class="block font-sans text-sm font-semibold uppercase tracking-widest text-saas-orange">How It Works</span>
                        <span class="mt-4 block text-4xl font-bold tracking-tight sm:text-5xl">Simple Steps to Get Your Digital Service Done</span>
                    </h2>
                    <p class="mt-6 max-w-2xl mx-auto leading-7 text-saas-navy-muted">Choose a reviewed service, send a request, and track its status. Government applications and decisions remain with the relevant authority.</p>
                </div>

                <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-4">
                    {{-- Step 1 --}}
                    <div class="card-modern group relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-b from-saas-navy/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                        <div class="relative z-10">
                            <div class="w-12 h-12 rounded-xl bg-saas-navy text-white flex items-center justify-center mx-auto mb-6 group-hover:bg-saas-orange transition-colors">
                                <i data-lucide="compass" class="w-6 h-6"></i>
                            </div>
                            <div class="absolute -top-3 left-1/2 -translate-x-1/2 w-8 h-8 rounded-full bg-white border border-saas-navy flex items-center justify-center text-xs font-bold text-saas-navy">01</div>
                            <h3 class="font-serif-display text-xl font-bold text-saas-navy mb-3">Choose Your Digital Service</h3>
                            <p class="text-saas-slate leading-relaxed text-sm">Browse our catalog of government forms, certificates, printing, and cyber cafe services. Pick the one you need.</p>
                        </div>
                    </div>

                    {{-- Step 2 --}}
                    <div class="card-modern group relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-b from-saas-navy/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                        <div class="relative z-10">
                            <div class="w-12 h-12 rounded-xl bg-saas-navy text-white flex items-center justify-center mx-auto mb-6 group-hover:bg-saas-orange transition-colors">
                                <i data-lucide="upload" class="w-6 h-6"></i>
                            </div>
                            <div class="absolute -top-3 left-1/2 -translate-x-1/2 w-8 h-8 rounded-full bg-white border border-saas-navy flex items-center justify-center text-xs font-bold text-saas-navy">02</div>
                            <h3 class="font-serif-display text-xl font-bold text-saas-navy mb-3">Upload Required Documents</h3>
                            <p class="text-saas-slate leading-relaxed text-sm">Snap clear photos or PDFs of your ID proof, photos, and any supporting documents through our secure upload.</p>
                        </div>
                    </div>

                    {{-- Step 3 --}}
                    <div class="card-modern group relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-b from-saas-navy/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                        <div class="relative z-10">
                            <div class="w-12 h-12 rounded-xl bg-saas-navy text-white flex items-center justify-center mx-auto mb-6 group-hover:bg-saas-orange transition-colors">
                                <i data-lucide="user-check" class="w-6 h-6"></i>
                            </div>
                            <div class="absolute -top-3 left-1/2 -translate-x-1/2 w-8 h-8 rounded-full bg-white border border-saas-navy flex items-center justify-center text-xs font-bold text-saas-navy">03</div>
                            <h3 class="font-serif-display text-xl font-bold text-saas-navy mb-3">Operator Reviews and Processes Your Request</h3>
                            <p class="text-saas-slate leading-relaxed text-sm">Our verified operator fills your form, submits it on the official portal, and tracks progress on your behalf.</p>
                        </div>
                    </div>

                    {{-- Step 4 --}}
                    <div class="card-modern group relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-b from-saas-navy/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                        <div class="relative z-10">
                            <div class="w-12 h-12 rounded-xl bg-saas-navy text-white flex items-center justify-center mx-auto mb-6 group-hover:bg-saas-orange transition-colors">
                                <i data-lucide="check-circle-2" class="w-6 h-6"></i>
                            </div>
                            <div class="absolute -top-3 left-1/2 -translate-x-1/2 w-8 h-8 rounded-full bg-white border border-saas-navy flex items-center justify-center text-xs font-bold text-saas-navy">04</div>
                            <h3 class="font-serif-display text-xl font-bold text-saas-navy mb-3">Receive Confirmation and Track Your Order</h3>
                            <p class="text-saas-slate leading-relaxed text-sm">Get your receipt and tracking code on WhatsApp. Track your application status anytime online.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-16 text-center">
                    <a href="{{ route('services.catalog') }}" class="btn-primary gap-2">
                        Browse All Services
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- WHY CHOOSE DIGITAL CAFE ONLINE (Trust Commitments) --}}
        {{-- ============================================================ --}}
        <section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8" id="whyChooseSection">
            <div class="text-center mb-16">
                <p class="font-sans text-sm font-semibold uppercase tracking-widest text-saas-orange">Why Choose Us</p>
                <h2 class="mt-4 font-serif-display text-4xl font-bold tracking-tight text-saas-navy sm:text-5xl">Trust, clarity, and control in every booking.</h2>
                <p class="mt-6 max-w-2xl mx-auto leading-7 text-saas-navy-muted">We combine verified operators, transparent pricing, and secure document handling to give you peace of mind.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-3 lg:grid-cols-5">
                @foreach([
                    ['icon' => 'shield-check', 'title' => 'Verified Providers', 'desc' => 'All operators are verified and trained for government portal submissions.'],
                    ['icon' => 'indian-rupee', 'title' => 'Transparent Pricing', 'desc' => 'Clear desk fees with no hidden charges. Official fees paid directly to government portals.'],
                    ['icon' => 'lock', 'title' => 'Private Documents', 'desc' => 'Uploaded documents are handled through the platform to process your service request.'],
                    ['icon' => 'file-check-2', 'title' => 'Application Tracking', 'desc' => 'Use your tracking code to check your request status online.'],
                    ['icon' => 'message-circle', 'title' => 'Dedicated Support', 'desc' => 'Cyber cafe operators assist you every step of the way.'],
                ] as $benefit)
                    <div class="card-modern p-6 text-center group">
                        <div class="w-12 h-12 rounded-xl bg-saas-orange/10 text-saas-orange flex items-center justify-center mx-auto mb-4 group-hover:bg-saas-orange group-hover:text-white transition-colors">
                            @if(preg_match('/^[a-z0-9\-]+$/', $benefit['icon']))
                                <i data-lucide="{{ $benefit['icon'] }}" class="w-6 h-6"></i>
                            @else
                                <span class="text-2xl leading-none" aria-hidden="true">{{ $benefit['icon'] }}</span>
                            @endif
                        </div>
                        <h3 class="font-serif-display text-lg font-bold text-saas-navy mb-2">{{ $benefit['title'] }}</h3>
                        <p class="text-saas-slate text-sm leading-relaxed">{{ $benefit['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- SERVICE CATEGORIES --}}
        {{-- ============================================================ --}}
        <section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8" id="serviceCategoriesSection">
            <div class="mb-12 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="font-sans text-sm font-semibold uppercase tracking-widest text-saas-orange">Browse by Category</p>
                    <h2 class="mt-2 font-serif-display text-3xl font-bold tracking-tight sm:text-4xl text-saas-navy">Choose Your Service Category</h2>
                </div>
            </div>
            @if(count($categories))
                <div class="grid gap-6 sm:grid-cols-3 lg:grid-cols-6">
                @foreach($categories as $category)
                    <a href="{{ route('services.category', ['category' => $category['slug']]) }}" class="card-modern group">
                        <div class="w-14 h-14 rounded-2xl bg-saas-bg border border-saas-border flex items-center justify-center text-2xl group-hover:scale-110 transition-transform mb-4">
                            @if(preg_match('/^[a-z0-9\-]+$/', $category['icon']))
                                <i data-lucide="{{ $category['icon'] }}" class="w-6 h-6 text-saas-navy group-hover:text-saas-orange"></i>
                            @else
                                <span class="text-2xl leading-none" aria-hidden="true">{{ $category['icon'] }}</span>
                            @endif
                        </div>
                        <h3 class="font-serif-display text-base sm:text-lg font-bold text-saas-navy text-center leading-tight">{{ $category['name'] }}</h3>
                    </a>
                @endforeach
                </div>
            @else
                <div class="rounded-2xl border border-saas-border bg-white p-8 text-center">
                    <p class="font-display text-lg font-semibold text-saas-navy">Service categories are being updated.</p>
                    <p class="mt-2 text-sm text-saas-slate">You can still search the full service catalog.</p>
                    <a href="{{ route('services.catalog') }}" class="mt-4 inline-flex items-center gap-2 font-semibold text-saas-orange hover:text-saas-orange-dark">
                        Browse all available services
                        <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </section>

        {{-- ============================================================ --}}
        {{-- FEATURED PROVIDERS --}}
        {{-- ============================================================ --}}
        <section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
            <div class="grid gap-12 lg:grid-cols-[0.9fr_1.1fr]">
                <div>
                    <p class="font-sans text-sm font-semibold uppercase tracking-widest text-saas-orange">Operator Support</p>
                    <h2 class="mt-4 font-serif-display text-4xl font-bold tracking-tight text-saas-navy sm:text-5xl">Cyber Cafe Operator Help for Your Applications</h2>
                    <p class="mt-6 text-saas-slate leading-relaxed">
                        Our operators assist with form filling, document checks, submissions, and status follow-up for the services listed on Digital Cafe Online.
                    </p>
                    <ul class="mt-8 space-y-4 text-saas-slate text-sm font-sans">
                        <li class="flex items-center gap-3">
                            <i data-lucide="check-circle" class="w-5 h-5 text-saas-orange"></i>
                            <span>Guidance on required documents before submission</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-lucide="check-circle" class="w-5 h-5 text-saas-orange"></i>
                            <span>Operator-assisted form filling and portal submission</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-lucide="check-circle" class="w-5 h-5 text-saas-orange"></i>
                            <span>Tracking support after your request is submitted</span>
                        </li>
                    </ul>
                </div>
                <div class="relative min-h-[22rem] overflow-hidden rounded-2xl bg-saas-navy shadow-lg">
                    <img src="{{ config('images.hero.slides.5') }}" alt="People working together at laptops in a shared workspace" width="1440" height="960" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-saas-navy/95 via-saas-navy/45 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-6 text-white sm:p-8">
                        <p class="text-xs font-semibold uppercase tracking-widest text-saas-orange-light">Human support</p>
                        <h3 class="mt-3 font-serif-display text-2xl font-bold">A real operator, when you need one</h3>
                        <p class="mt-2 text-sm leading-6 text-white/85">Tell us what you need and get guidance on the next step.</p>
                        <button onclick="openTaskModal('Expert Consultation', 'custom')" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-saas-navy transition hover:bg-saas-orange hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            Ask for operator help
                            <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- TESTIMONIALS --}}
        {{-- ============================================================ --}}
        <section class="border-y border-saas-border/10 bg-saas-surface" id="customerReviewsSection">
            <div class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
                <div class="mb-12 max-w-2xl">
                    <p class="font-saas text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Customer testimonials</p>
                    <h2 class="mt-4 font-display text-4xl font-semibold tracking-tight sm:text-5xl">Quietly excellent service experiences.</h2>
                </div>
                <div class="rounded-2xl border-2 border-saas-border bg-white p-8 text-center">
                    <p class="font-saas text-saas-slate">Customer reviews will appear here once genuine feedback is available.</p>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- SERVICE COMMITMENTS & CITIZEN GUARANTEES --}}
        {{-- ============================================================ --}}
        <section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
            <div class="text-center">
                <p class="font-saas text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">COMMUNITY TRUST</p>
                <h2 class="mt-4 font-display text-4xl font-semibold tracking-tight sm:text-5xl">Service Commitments & Citizen Guarantees</h2>
            </div>
            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <div class="card-modern p-8">
                    <div class="text-3xl">🔒</div>
                    <h3 class="mt-4 font-display text-xl font-semibold">Private document handling</h3>
                    <p class="mt-3 leading-7 text-saas-navy-muted">Documents are handled through the platform to process your request. You can submit a deletion request through our data deletion process.</p>
                    <a href="{{ route('data.deletion') }}" class="mt-4 inline-flex text-sm font-semibold text-saas-orange hover:text-saas-orange-dark">Data deletion options <span class="sr-only">for uploaded documents</span></a>
                </div>
                <div class="card-modern p-8">
                    <div class="text-3xl">🧭</div>
                    <h3 class="mt-4 font-display text-xl font-semibold">Track your application</h3>
                    <p class="mt-3 leading-7 text-saas-navy-muted">Use the tracking code from your confirmation to check your request status online.</p>
                    <a href="{{ route('orders.track') }}" class="mt-4 inline-flex text-sm font-semibold text-saas-orange hover:text-saas-orange-dark">Track an application <span class="sr-only">with your tracking code</span></a>
                </div>
                <div class="card-modern p-8">
                    <div class="text-3xl">📋</div>
                    <h3 class="mt-4 font-display text-xl font-semibold">Operator-assisted services</h3>
                    <p class="mt-3 leading-7 text-saas-navy-muted">Get help preparing your application and documents, while the relevant authority makes the final decision.</p>
                    <a href="{{ route('services.catalog') }}" class="mt-4 inline-flex text-sm font-semibold text-saas-orange hover:text-saas-orange-dark">Explore available services</a>
                </div>
            </div>
            <p class="mt-10 text-center text-xs text-saas-slate">⚖️ Independent Service Disclaimer: {{ config('ui.brand.name') }} is an independent digital service and cyber cafe assistance platform. We are NOT an official government portal or affiliated with any government department, university, or ministry. Government application approval is decided by the relevant authority. Official application fees are paid directly to designated authorities.</p>
        </section>

        {{-- ============================================================ --}}
        {{-- STATS ROW --}}
        {{-- ============================================================ --}}

        {{-- ============================================================ --}}
        {{-- FAQ --}}
        {{-- ============================================================ --}}
        <section class="mx-auto grid max-w-7xl gap-12 px-4 pb-24 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:px-8">
            <div>
                <p class="font-saas text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">FAQ</p>
                <h2 class="mt-4 font-display text-4xl font-semibold tracking-tight sm:text-5xl">Questions before booking.</h2>
            </div>
            <x-faq-accordion :faqs="[
                ['1. How does the Digital Cafe Online service work?', 'Submit your details and documents online; a trained operator assists with form filling and submission support on the relevant portal and shares status updates.'],
                ['2. Is Digital Cafe Online an official government portal?', 'No. Digital Cafe Online is an independent digital service and cyber cafe assistance platform.'],
                ['3. Are my uploaded documents safe?', 'Yes. Documents are handled securely and are not shared publicly.'],
                ['4. Which areas does Digital Cafe Online serve?', 'Online assistance is available across India via digital submission.'],
                ['5. How will I receive updates?', 'You receive status updates and completion documents through the platform and WhatsApp.'],
                ['6. Can Digital Cafe Online guarantee approval?', 'No. Government application approval is decided by the relevant authority.'],
            ]" />
        </section>

        {{-- ============================================================ --}}
        {{-- FINAL CTA --}}
        {{-- ============================================================ --}}
        <section class="mx-auto max-w-7xl px-4 pb-24 sm:px-6 lg:px-8">
            <x-ink-card class="border-2 border-saas-border bg-saas-navy p-8 text-white sm:p-12" :bordered="false">
                <div class="max-w-3xl">
                    <p class="font-saas text-sm font-semibold uppercase tracking-[0.24em] text-white/50">Ready when you are</p>
                    <h2 class="mt-4 font-display text-4xl font-semibold tracking-tight sm:text-6xl">Ready to Book Your Next Service?</h2>
                    <div class="mt-10 flex flex-wrap gap-3">
                        <a href="{{ route('services.catalog') }}" class="bg-white px-6 py-3 text-sm font-semibold font-saas text-saas-navy transition hover:bg-saas-bg">Explore Services</a>
                        <button onclick="openTaskModal('Custom Service Request', 'custom')" class="border border-white/40 px-6 py-3 text-sm font-semibold font-saas text-white transition hover:bg-white hover:text-saas-navy">Create Request</button>
                    </div>
                </div>
            </x-ink-card>
        </section>

    </main>
@endsection

{{-- Homepage behaviour (hero slideshow, category filter/search, quick-track validation,
     task modal, staged documents) lives in resources/js/app.js. It is bundled here via
     @vite in the layout, which is the single source of truth. A duplicate inline copy
     previously sat in an @push('scripts') block; it was never rendered (no layout emits
     @stack('scripts')) and its window.handleHomepageQuickTrack would have silently
     replaced the validated handler, so it was removed. --}}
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
        'Identity & Documents'          => '🪪',
        'Identity & Address Proof'      => '🪪',
        'Government Certificates'       => '📜',
        'Government Schemes'            => '🌾',
        'Education & Exams'             => '🎓',
        'Employment & Jobs'             => '💼',
        'Employment & Recruitment'      => '💼',
        'Digital & Cyber Cafe Services' => '🖨️',
        'Travel & Ticketing'            => '🚆',
        'Utility Bills & Recharge'      => '⚡',
        'Business & Tax Assistance'     => '🏛️',
    ];

    $categories = $homepageCategories->map(fn ($cat) => [
        'name'  => $cat->name,
        'slug'  => $cat->slug,
        'icon'  => $categoryIcons[$cat->name] ?? '📌',
        'hindi' => $cat->hindi_name ?? '',
    ])->all();

    $pricingTable = [
        [
            'icon'     => '🎯',
            'title'    => 'Competitive & Exam Forms',
            'hindi'    => 'सरकारी नौकरी भर्ती फॉर्म',
            'subtitle' => 'UPSC, SSC, Railway, Banking, Police',
            'items'    => [
                ['SSC CGL / CHSL / MTS / GD',      '₹80'],
                ['Railway RRB NTPC / Group D',      '₹80'],
                ['Banking IBPS / SBI Clerk & PO',   '₹90'],
                ['Police Constable / SI / Defence', '₹70'],
                ['UPSC & State PSC Forms',          '₹80'],
            ],
        ],
        [
            'icon'     => '🎓',
            'title'    => 'Entrance Exams & Admission',
            'hindi'    => 'प्रवेश परीक्षाएं व दाखिला',
            'subtitle' => 'JEE, NEET, CUET, University, College',
            'items'    => [
                ['JEE Main & JEE Advanced',      '₹90'],
                ['NEET UG & PG Medical Form',    '₹90'],
                ['CUET UG & PG Central Univ',    '₹90'],
                ['College UG / PG Admission',    '₹80'],
                ['Counseling & Seat Locking',     '₹80'],
            ],
        ],
        [
            'icon'     => '🪪',
            'title'    => 'Identity & Address Proof',
            'hindi'    => 'पहचान एवं पता प्रमाण',
            'subtitle' => 'PAN, Aadhaar, Voter ID, DL, Passport',
            'items'    => [
                ['PAN Card (New / Correction)',    '₹150'],
                ['Aadhaar Download / PVC Order',  '₹50'],
                ['Voter ID New / Correction',     '₹70'],
                ['Passport Application',          '₹400'],
                ['Driving License (LL & DL)',     '₹350'],
            ],
        ],
        [
            'icon'     => '📜',
            'title'    => 'Govt & Caste Certificates',
            'hindi'    => 'सरकारी प्रमाण पत्र',
            'subtitle' => 'Caste, Income, Domicile, EWS, Birth',
            'items'    => [
                ['Caste Certificate SC/ST/OBC', '₹80'],
                ['Income Certificate',          '₹80'],
                ['Domicile Certificate',        '₹80'],
                ['EWS Certificate',             '₹90'],
                ['Birth / Death Certificate',   '₹80'],
            ],
        ],
        [
            'icon'     => '🌾',
            'title'    => 'Government Schemes',
            'hindi'    => 'सरकारी योजनाएं',
            'subtitle' => 'PM-Kisan, Ayushman, E-Shram, PMAY',
            'items'    => [
                ['PM-Kisan e-KYC & New Reg',     '₹50'],
                ['Ayushman Bharat Golden Card',  '₹60'],
                ['E-Shram Card Registration',    '₹50'],
                ['PMAY Housing Application',     '₹80'],
                ['Ration Card New / Add Member', '₹70'],
            ],
        ],
        [
            'icon'     => '💰',
            'title'    => 'Scholarships',
            'hindi'    => 'छात्रवृत्ति आवेदन',
            'subtitle' => 'NSP, e-Kalyan, Pre/Post Matric',
            'items'    => [
                ['National Scholarship Portal', '₹80'],
                ['State e-Kalyan Post-Matric',  '₹80'],
                ['Pre-Matric Scholarship',      '₹60'],
                ['Merit-cum-Means Grant',       '₹80'],
                ['Fee Receipt & Bonafide',      '₹40'],
            ],
        ],
    ];

    $totalServices = \App\Models\Service::whereNotNull('public_approved_at')->where('is_active', 1)->count();
@endphp

{{-- ============================================================
     WRAPPER
     ============================================================ --}}
<div id="view-customer-home" class="w-full">

{{-- ============================================================
     MOBILE HERO
     ============================================================ --}}
<section class="md:hidden bg-white" id="mobileHeroSection">
    <div class="relative h-56 overflow-hidden bg-saas-navy">
        <img src="{{ config('images.hero.slides.0') }}"
             alt="Digital Cafe Online – Ghar baithe online forms"
             width="800" height="400"
             class="h-full w-full object-cover object-center opacity-70"
             loading="eager" fetchpriority="high"
             onerror="this.onerror=null;this.src='{{ config('images.fallback') }}';">
        <div class="absolute inset-0 bg-gradient-to-t from-saas-navy via-saas-navy/70 to-transparent"></div>
        <div class="absolute bottom-0 left-0 w-full p-5">
            <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text mb-1">Ab Cyber Cafe ke chakkar lagana band! 🚫</p>
            <h1 class="text-xl font-bold leading-snug text-white">
                Phone se saare online forms,<br>
                <span class="text-saas-orange-text">IDs aur certificates</span> bhairawaein.
            </h1>
            <p class="mt-1 text-xs text-white/75">घर बैठे — error-free — WhatsApp पर receipt</p>
        </div>
    </div>

    <div class="px-4 py-4 flex gap-3">
        <a href="{{ route('services.catalog') }}"
           class="flex-1 btn-primary text-sm py-2.5 justify-center text-center">
            सेवाएं देखें →
        </a>
        <a href="{{ route('orders.track') }}"
           class="flex-1 inline-flex items-center justify-center rounded-xl border-2 border-saas-navy bg-white px-4 py-2.5 text-sm font-semibold text-saas-navy">
            Order Track
        </a>
    </div>

    <div class="px-4 pb-3">
        <form action="{{ route('services.catalog') }}" method="GET">
            <div class="flex gap-2">
                <input type="search" name="q"
                       placeholder="PAN Card, Caste Certificate, Railway Form..."
                       class="flex-1 min-w-0 rounded-xl border border-saas-border bg-white px-4 py-2.5 text-sm text-saas-navy placeholder:text-saas-slate focus:border-saas-orange focus:outline-none">
                <button type="submit" class="shrink-0 rounded-xl bg-saas-navy px-4 py-2.5 text-sm font-semibold text-white">
                    <i data-lucide="search" class="h-4 w-4"></i>
                </button>
            </div>
        </form>
    </div>

    <div class="no-scrollbar flex gap-2 overflow-x-auto px-4 pb-4">
        @foreach($categories as $cat)
            <a href="{{ route('services.category', ['category' => $cat['slug']]) }}"
               class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-saas-border bg-white px-3 py-1.5 text-xs font-semibold text-saas-navy hover:border-saas-orange hover:text-saas-orange-text transition">
                <span>{{ $cat['icon'] }}</span> {{ $cat['name'] }}
            </a>
        @endforeach
    </div>
</section>

{{-- ============================================================
     DESKTOP HERO
     ============================================================ --}}
<section class="hidden md:block relative min-h-[520px] overflow-hidden bg-saas-navy lg:min-h-[600px]"
         data-slideshow aria-label="Digital Cafe Online hero">

    @foreach($heroSlides as $i => $slide)
        <div class="absolute inset-0 transition-opacity duration-1000 {{ $i === 0 ? 'opacity-100' : 'opacity-0' }}" data-slide>
            <img src="{{ $slide['image'] }}" alt="{{ $slide['label'] }}"
                 width="1440" height="960" decoding="async"
                 class="h-full w-full object-cover object-center"
                 @if($i === 0) loading="eager" fetchpriority="high" @else loading="lazy" @endif
                 onerror="this.onerror=null;this.src='{{ config('images.fallback') }}';">
            <div class="absolute inset-0 bg-gradient-to-r from-saas-navy/90 via-saas-navy/70 to-saas-navy/30"></div>
        </div>
    @endforeach

    <div class="content-container relative z-10 flex min-h-[520px] lg:min-h-[600px] flex-col justify-center py-14">
        <div class="max-w-2xl">
            <div class="mb-5 inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-saas-orange">
                <i data-lucide="zap" class="h-3.5 w-3.5"></i>
                Ab Cyber Cafe ke chakkar lagana band! 🚫
            </div>

            <h1 class="font-display text-4xl font-bold leading-tight text-white sm:text-5xl lg:text-6xl">
                Phone se saare online forms,<br>
                <span class="text-saas-orange">IDs aur certificates</span><br>
                error-free bhairawaein.
            </h1>
            <p class="mt-5 max-w-xl text-base leading-7 text-white/85 sm:text-lg">
                घर बैठे सभी सरकारी और प्रतियोगी परीक्षाओं के फॉर्म भरवाएं।
                Certified operators handle everything — WhatsApp par official receipt paayein.
            </p>

            <div class="mt-8 flex flex-wrap gap-4">
                <a href="{{ route('services.catalog') }}" class="btn-primary">
                    सेवाएं देखें — Browse Services
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
                <a href="{{ route('orders.track') }}"
                   class="inline-flex items-center gap-2 rounded-xl border-2 border-white/70 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-saas-navy">
                    Track Application
                    <i data-lucide="search" class="h-4 w-4"></i>
                </a>
            </div>

            <form action="{{ route('services.catalog') }}" method="GET"
                  class="mt-6 flex max-w-xl gap-2 rounded-2xl bg-white/95 p-2 shadow-2xl">
                <label for="heroServiceSearch" class="sr-only">Search</label>
                <input id="heroServiceSearch" type="search" name="q"
                       placeholder="SSC Form, PAN Card, Caste Certificate, NEET..."
                       class="min-w-0 flex-1 rounded-xl border border-saas-border bg-white px-4 py-3 text-sm text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange">
                <button type="submit"
                        class="shrink-0 rounded-xl bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-saas-navy-light">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Search
                </button>
            </form>

            <div class="mt-8 flex flex-wrap gap-6 text-white/80">
                @foreach([
                    ['shield-check', 'Documents', 'Secure encrypted upload'],
                    ['message-circle', 'Delivery', 'WhatsApp receipt delivery'],
                    ['indian-rupee', 'Fees', 'Starting ₹20 — transparent'],
                ] as $badge)
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 border border-white/15 text-saas-orange">
                            <i data-lucide="{{ $badge[0] }}" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-white/55">{{ $badge[1] }}</p>
                            <p class="text-sm font-semibold text-white">{{ $badge[2] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <button type="button" data-prev aria-label="Previous slide"
            class="absolute left-4 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/30 bg-white/10 text-white hover:bg-white hover:text-saas-navy transition">
        <i data-lucide="chevron-left" class="h-5 w-5"></i>
    </button>
    <button type="button" data-next aria-label="Next slide"
            class="absolute right-4 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/30 bg-white/10 text-white hover:bg-white hover:text-saas-navy transition">
        <i data-lucide="chevron-right" class="h-5 w-5"></i>
    </button>
    <div class="absolute bottom-6 left-1/2 z-20 flex -translate-x-1/2 gap-2">
        @foreach($heroSlides as $i => $slide)
            <button type="button" data-indicator="{{ $i }}" aria-label="Slide {{ $i + 1 }}"
                    class="h-2 rounded-full bg-white/40 transition-all duration-300 hover:bg-white {{ $i === 0 ? 'w-6 bg-white' : 'w-2' }}"></button>
        @endforeach
    </div>
</section>

{{-- ============================================================
     QUICK TRACK STRIP
     ============================================================ --}}
<div class="bg-white border-b border-saas-border">
    <div class="content-container py-4">
        <div class="flex flex-col gap-4 rounded-2xl border border-saas-border bg-saas-bg p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white border border-saas-border text-saas-navy">
                    <i data-lucide="search" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-saas-navy">Already submitted a booking?</p>
                    <p class="text-xs text-saas-slate">Enter your tracking code to check status.</p>
                </div>
            </div>
            <form id="homepageQuickTrackForm" class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center" novalidate>
                <label for="homepageQuickTrackInput" class="sr-only">Booking reference</label>
                <input type="text" id="homepageQuickTrackInput" name="code" autocomplete="off" spellcheck="false"
                       placeholder="e.g. TDP-4F2K-9QXA"
                       class="w-full rounded-xl border border-saas-border bg-white px-4 py-2.5 text-sm font-mono font-semibold uppercase tracking-wide text-saas-navy placeholder:normal-case placeholder:font-sans placeholder:text-saas-slate-light focus:outline-none focus:ring-2 focus:ring-saas-orange sm:w-64"
                       aria-describedby="homepageQuickTrackHelp">
                <button id="homepageQuickTrackButton" type="submit"
                        class="flex h-10 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-saas-navy px-5 text-sm font-semibold text-white transition hover:bg-saas-navy-light sm:w-auto">
                    Track booking
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </button>
            </form>
        </div>
        <p id="homepageQuickTrackHelp" class="mt-1.5 text-xs text-saas-slate">
            Tracking code from your receipt — format: <span class="font-mono font-semibold">TDP-XXXX-XXXX</span>
        </p>
        <p id="homepageQuickTrackError" class="mt-1 hidden text-xs text-red-600" role="status" aria-live="polite"></p>
    </div>
</div>

{{-- ============================================================
     SERVICE CATEGORIES
     ============================================================ --}}
<section class="bg-white py-12 sm:py-14" id="serviceCategoriesSection">
    <div class="content-container">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">हमारी ऑनलाइन सेवाएं</p>
                <h2 class="mt-2 font-display text-2xl font-bold tracking-tight text-saas-navy sm:text-3xl">
                    Choose Your Service Category
                </h2>
                <p class="mt-1.5 max-w-xl text-sm text-saas-slate">
                    घर बैठे — फोटो भेजें — certified operator portal पर submit करेगा — WhatsApp पर receipt
                </p>
            </div>
            <a href="{{ route('services.catalog') }}"
               class="hidden shrink-0 items-center gap-1.5 text-sm font-semibold text-saas-orange-text hover:text-saas-orange-dark sm:inline-flex">
                सभी {{ $totalServices }}+ सेवाएं देखें <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
        </div>

        @if(count($categories))
            <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                @foreach($categories as $cat)
                    <a href="{{ route('services.category', ['category' => $cat['slug']]) }}"
                       class="group flex flex-col items-center gap-3 rounded-2xl border border-saas-border bg-white p-5 text-center transition hover:border-saas-orange hover:shadow-lg hover:shadow-saas-orange/10 active:scale-[0.98]">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-saas-bg border border-saas-border text-3xl group-hover:scale-110 transition-transform">
                            {{ $cat['icon'] }}
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-saas-navy leading-snug">{{ $cat['name'] }}</h3>
                            @if($cat['hindi'])
                                <p class="mt-0.5 text-[11px] text-saas-slate">{{ $cat['hindi'] }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-6 text-center sm:hidden">
            <a href="{{ route('services.catalog') }}" class="btn-primary">
                सभी सेवाएं देखें <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
        </div>
    </div>
</section>

{{-- ============================================================
     PRICING TABLE
     ============================================================ --}}
<section class="bg-saas-bg py-14 sm:py-16" id="servicesCatalog">
    <div class="content-container">
        <div class="mb-10 text-center">
            <p class="eyebrow">ONLINE SERVICES WE PROVIDE • हमारी मुख्य ऑनलाइन सेवाएं</p>
            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl">
                Services We Provide
            </h2>
            <p class="mt-1 text-lg text-saas-slate">सेवाएं जो हम प्रदान करते हैं</p>
            <p class="mt-3 mx-auto max-w-2xl text-sm leading-relaxed text-saas-slate">
                घर बैठे सभी सरकारी एवं प्रतियोगी परीक्षाओं, दाखिला, छात्रवृत्ति व सरकारी योजनाओं का ऑनलाइन फॉर्म भरवाएं।
                फोटो खींचकर भेजें, कार्य होते ही <strong>पक्की रसीद</strong> पाएं।
            </p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($pricingTable as $card)
                <div class="flex flex-col rounded-2xl border border-saas-border bg-white p-5 hover:border-saas-orange hover:shadow-lg hover:shadow-saas-orange/10 transition-all">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-50 text-2xl">
                            {{ $card['icon'] }}
                        </div>
                        <div>
                            <h3 class="font-bold text-saas-navy text-sm leading-snug">{{ $card['title'] }}</h3>
                            <p class="text-xs text-saas-slate">{{ $card['hindi'] }}</p>
                        </div>
                    </div>
                    <p class="mb-3 text-xs font-medium text-saas-slate border-b border-saas-border pb-2">{{ $card['subtitle'] }}</p>
                    <ul class="flex-1 space-y-1.5">
                        @foreach($card['items'] as $item)
                            <li class="flex items-center justify-between gap-2 rounded-lg bg-saas-bg px-3 py-2">
                                <span class="text-xs text-saas-navy font-medium">{{ $item[0] }}</span>
                                <span class="shrink-0 text-xs font-bold text-saas-orange-text">{{ $item[1] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('services.catalog') }}"
                       class="mt-4 flex w-full items-center justify-center gap-1.5 rounded-xl border border-saas-border py-2.5 text-xs font-semibold text-saas-navy hover:bg-saas-orange hover:text-white hover:border-saas-orange transition">
                        View All Services <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
            @endforeach
        </div>

        <p class="mt-8 text-center text-xs text-saas-slate">
            + Fast official portal filing &nbsp;•&nbsp; Online receipt &nbsp;•&nbsp; WhatsApp delivery &nbsp;•&nbsp;
            <a href="{{ route('services.catalog') }}" class="font-semibold text-saas-orange-text hover:underline">Browse full catalog →</a>
        </p>
    </div>
</section>

{{-- ============================================================
     HOW IT WORKS
     ============================================================ --}}
<section class="bg-white py-14 sm:py-16" id="howItWorksSection">
    <div class="content-container">
        <div class="mb-10 text-center">
            <p class="eyebrow">How It Works</p>
            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl">
                3 Simple Steps
            </h2>
            <p class="mt-3 mx-auto max-w-xl text-sm leading-7 text-saas-slate">
                Choose a service → Upload documents → Get your WhatsApp receipt.<br>
                <span class="text-saas-slate/70">Government decisions remain with the relevant authority.</span>
            </p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['emoji' => '📝', 'num' => '1', 'title' => 'Pick or Describe',           'hindi' => 'सेवा चुनें',                'desc' => 'Choose a service or describe your task in Hindi or English.'],
                ['emoji' => '📸', 'num' => '2', 'title' => 'Upload Photo / Files',       'hindi' => 'फोटो या दस्तावेज़ भेजें',   'desc' => 'Snap clear photos of Aadhaar, marksheet, photo, signature — upload securely.'],
                ['emoji' => '💻', 'num' => '3', 'title' => 'We Fill & Submit',           'hindi' => 'हम भरते और जमा करते हैं',   'desc' => 'A certified operator fills your form on the official government portal.'],
                ['emoji' => '🧾', 'num' => '4', 'title' => 'Receive Receipt on WhatsApp','hindi' => 'WhatsApp पर रसीद पाएं',     'desc' => 'Official acknowledgment delivered to your WhatsApp within hours.'],
            ] as $step)
                <div class="relative flex flex-col items-center rounded-2xl border-2 border-saas-border bg-white p-6 text-center hover:border-saas-orange transition group">
                    <div class="absolute -top-4 left-1/2 -translate-x-1/2 flex h-8 w-8 items-center justify-center rounded-full bg-saas-navy text-white text-xs font-bold shadow">
                        {{ $step['num'] }}
                    </div>
                    <div class="mt-3 text-4xl">{{ $step['emoji'] }}</div>
                    <h3 class="mt-4 text-sm font-bold text-saas-navy leading-snug">{{ $step['title'] }}</h3>
                    <p class="text-xs font-medium text-saas-orange-text mt-1">{{ $step['hindi'] }}</p>
                    <p class="mt-2 text-xs leading-relaxed text-saas-slate">{{ $step['desc'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-10 text-center">
            <a href="{{ route('services.catalog') }}" class="btn-primary">
                Browse All Services <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
        </div>
    </div>
</section>

{{-- ============================================================
     FEATURED SERVICES
     ============================================================ --}}
<section class="bg-saas-bg py-12 sm:py-14">
    <div class="content-container">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Popular Services</p>
                <h2 class="mt-2 font-display text-2xl font-bold text-saas-navy sm:text-3xl">
                    Featured Digital Services
                </h2>
            </div>
            <a href="{{ route('services.catalog') }}"
               class="hidden shrink-0 items-center gap-1.5 text-sm font-semibold text-saas-orange-text hover:text-saas-orange-dark sm:inline-flex">
                View all {{ $totalServices }}+ services <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse($featuredServices as $service)
                <div class="group flex flex-col rounded-2xl border border-saas-border bg-white overflow-hidden hover:shadow-lg hover:shadow-saas-navy/10 transition">
                    <div class="aspect-[4/3] overflow-hidden bg-saas-bg">
                        <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->coverImageAlt() }}"
                             width="900" height="675" loading="lazy" decoding="async"
                             class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="text-sm font-bold text-saas-navy leading-snug">{{ $service->hindi_name ?? $service->name }}</h3>
                        @if($service->hindi_name)
                            <p class="mt-0.5 text-xs text-saas-slate">{{ $service->name }}</p>
                        @endif
                        <p class="mt-2 flex-1 text-xs leading-relaxed text-saas-slate line-clamp-2">{{ $service->short_description }}</p>
                        @if($service->hasApprovedCafeCharge())
                            <p class="mt-3 text-base font-bold tabular-nums text-saas-orange-text">
                                ₹{{ number_format((float) $service->cafe_service_charge, 0) }}
                                <span class="text-xs font-normal text-saas-slate">service charge</span>
                            </p>
                        @endif
                        <a href="{{ route('services.show', $service) }}"
                           class="mt-3 inline-flex items-center gap-2 btn-outline text-xs py-2 px-4 rounded-lg">
                            View service <i data-lucide="arrow-right" class="h-3 w-3"></i>
                        </a>
                    </div>
                </div>
            @empty
                <p class="col-span-full rounded-2xl border border-dashed border-saas-border bg-white p-8 text-center text-sm text-saas-slate">
                    Featured services will appear here after administrator approval.
                </p>
            @endforelse
        </div>

        <div class="mt-6 text-center sm:hidden">
            <a href="{{ route('services.catalog') }}" class="btn-primary">
                View all {{ $totalServices }}+ Services <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
        </div>
    </div>
</section>

{{-- ============================================================
     OPERATOR SUPPORT SPLIT
     ============================================================ --}}
<section class="bg-white py-14 sm:py-16">
    <div class="content-container grid gap-10 lg:grid-cols-2">
        <div class="flex flex-col justify-center">
            <p class="eyebrow">Operator Support</p>
            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl">
                Cyber Cafe Operator Help for Your Applications
            </h2>
            <p class="mt-5 leading-relaxed text-saas-slate text-sm">
                Our certified operators assist with form filling, document checks, portal submissions, and status follow-up.
            </p>
            <ul class="mt-6 space-y-3">
                @foreach([
                    'Guidance on required documents before submission',
                    'Operator-assisted form filling and portal submission',
                    'Tracking support after your request is submitted',
                    'WhatsApp delivery of receipt and acknowledgment',
                ] as $point)
                    <li class="flex items-center gap-3 text-sm text-saas-slate">
                        <i data-lucide="check-circle" class="h-5 w-5 shrink-0 text-saas-orange-text"></i>
                        {{ $point }}
                    </li>
                @endforeach
            </ul>
            <div class="mt-8">
                <button onclick="openTaskModal('Custom Task Request', 'custom')"
                        class="btn-primary">
                    Ask for operator help <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </button>
            </div>
        </div>

        <div class="relative min-h-[20rem] overflow-hidden rounded-2xl bg-saas-navy shadow-xl">
            <img src="{{ config('images.hero.slides.5') }}" alt="Certified cyber cafe operator"
                 width="1440" height="960" loading="lazy" decoding="async"
                 class="absolute inset-0 h-full w-full object-cover opacity-80">
            <div class="absolute inset-0 bg-gradient-to-t from-saas-navy/95 via-saas-navy/40 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 p-6 text-white sm:p-8">
                <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Human support</p>
                <h3 class="mt-2 font-display text-xl font-bold">A real operator, when you need one</h3>
                <p class="mt-2 text-sm text-white/80">Hindi ya English mein batayein — hum kar denge.</p>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================
     CUSTOMER REVIEWS
     ============================================================ --}}
<section class="bg-saas-bg py-14 sm:py-16" id="customerReviewsSection">
    <div class="content-container">
        <div class="mb-8">
            <p class="eyebrow">Customer Testimonials</p>
            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl">
                Citizen Feedback
            </h2>
            <p class="mt-2 text-sm text-saas-slate">नागरिकों का अनुभव — Genuine reviews from real service users.</p>
        </div>
        <div class="rounded-2xl border-2 border-dashed border-saas-border bg-white p-10 text-center">
            <div class="mx-auto max-w-sm">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-saas-orange/10 text-saas-orange-text">
                    <i data-lucide="message-square" class="h-7 w-7"></i>
                </div>
                <p class="font-semibold text-saas-navy">No reviews yet</p>
                <p class="mt-2 text-sm text-saas-slate">Customer reviews will appear here once genuine feedback is available from completed service requests.</p>
            </div>
        </div>
    </div>
</section>

{{-- ============================================================
     TRUST COMMITMENTS
     ============================================================ --}}
<section class="bg-white py-14 sm:py-16">
    <div class="content-container">
        <div class="mb-10 text-center">
            <p class="eyebrow">COMMUNITY TRUST</p>
            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl">
                Service Commitments &amp; Citizen Guarantees
            </h2>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['🔒', 'Privacy Sandbox',        'Your Aadhaar, marksheets, and identity proofs are handled securely through the platform solely to process your request. Documents are not shared with third parties.', route('data.deletion'), 'Data deletion options'],
                ['📲', 'WhatsApp Delivery',       'Receive your official government receipt, application copy, and fee receipt directly on your WhatsApp — fast.', route('orders.track'), 'Track an application'],
                ['📋', 'Zero Cyber Cafe Queues',  'Apply online 24/7 from your smartphone with transparent pricing, error-free operator form filling, and real-time order tracking.', route('services.catalog'), 'Explore services'],
            ] as $card)
                <div class="card-modern">
                    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-50 text-2xl">{{ $card[0] }}</div>
                    <h3 class="font-bold text-saas-navy text-lg">{{ $card[1] }}</h3>
                    <p class="mt-3 text-sm leading-7 text-saas-slate">{{ $card[2] }}</p>
                    <a href="{{ $card[3] }}" class="mt-4 inline-flex text-sm font-semibold text-saas-orange-text hover:text-saas-orange-dark">{{ $card[4] }} →</a>
                </div>
            @endforeach
        </div>

        <p class="mt-10 text-center text-xs text-saas-slate max-w-3xl mx-auto">
            ⚖️ <strong>Independent Service Disclaimer:</strong>
            {{ config('ui.brand.name') }} is an independent digital service and cyber cafe assistance platform.
            We are NOT an official government portal or affiliated with any government department, university, or ministry.
            Our fees cover operator assistance, document formatting, and portal submission support.
            Official government fees are paid directly to designated authorities.
        </p>
    </div>
</section>

{{-- ============================================================
     FAQ
     ============================================================ --}}
<section class="bg-saas-bg py-14 sm:py-16">
    <div class="content-container grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
        <div>
            <p class="eyebrow">FAQ</p>
            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl">
                Questions before booking.
            </h2>
            <p class="mt-3 text-sm text-saas-slate">Real answers on fees, document privacy, and government disclaimers.</p>
        </div>
        <x-faq-accordion :faqs="[
            ['1. How does the service work?', 'Simply choose your service (competitive exams, college admission, passport, caste/income certificates), upload your phone photos or documents, and our certified cyber operators will accurately fill and submit your form on the designated portal. You receive your official government receipt on WhatsApp.'],
            ['2. Is this an official government portal?', 'No. ' . config('ui.brand.name') . ' is an independent private digital documentation and cyber cafe service. We charge a nominal service fee (₹20–₹400) for operator typing, scanning, photo sizing, and portal submission. Official government fees are paid directly to the respective portals.'],
            ['3. Are my Aadhaar and documents safe?', 'Yes. Documents are processed in an encrypted temporary environment solely to complete your form. Files are queued for deletion after your submission receipt is delivered. We never sell or share citizen data.'],
            ['4. Which areas are served?', 'Online assistance is available across all districts of Uttar Pradesh and pan-India via digital submission.'],
            ['5. How will I receive my receipt?', 'Once our operator submits your application, an authentic PDF acknowledgment receipt is dispatched to your WhatsApp. You can also check live status using your order tracking code.'],
            ['6. Can you guarantee approval or selection?', 'No. ' . config('ui.brand.name') . ' assists exclusively with technical form data-entry, document compression, and portal submission. Eligibility and final selections are decided by the relevant authority.'],
        ]" />
    </div>
</section>

{{-- ============================================================
     FINAL CTA
     ============================================================ --}}
<section class="bg-saas-navy py-14 sm:py-16">
    <div class="content-container">
        <div class="max-w-3xl mx-auto text-center">
            <p class="text-sm font-bold uppercase tracking-widest text-saas-orange mb-3">Ready when you are</p>
            <h2 class="font-display text-3xl font-bold text-white sm:text-5xl">
                Ready to Get Your Service Done?
            </h2>
            <p class="mt-4 text-base leading-7 text-white/75">
                घर बैठे — phone se — बिना cyber cafe गए। Start your request now.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-4">
                <a href="{{ route('services.catalog') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-saas-orange hover:bg-saas-orange-dark px-7 py-3 text-sm font-bold text-white transition shadow-lg shadow-saas-orange/30">
                    Explore Services <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
                <button onclick="openTaskModal('Custom Task Request', 'custom')"
                        class="inline-flex items-center rounded-xl border-2 border-white/40 px-7 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-saas-navy">
                    Describe Custom Task ✍️
                </button>
            </div>
        </div>
    </div>
</section>

</div>{{-- end view-customer-home --}}
@endsection

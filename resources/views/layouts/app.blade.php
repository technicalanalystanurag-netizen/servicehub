<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5.0, viewport-fit=cover">
    <meta name="theme-color" content="#FAF5EA">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Digital Cafe Online') }}</title>
    <link rel="icon" type="image/png" href="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@1.91.0/dist/umd/lucide.min.js" defer></script>
    <script src="{{ asset('js/consent.js') }}" defer></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Fonts are linked here (not @import-ed from CSS) so they are discovered
         during HTML parse instead of after the stylesheet, and so only the
         families/weights this app actually renders are downloaded. --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Patrick+Hand&family=Caveat:wght@600;700&family=Courier+Prime:wght@400;700&display=swap">
</head>
<body class="min-h-screen flex flex-col justify-between bg-parchment-100 text-ink font-sans text-base leading-relaxed antialiased [text-rendering:optimizeLegibility] selection:bg-saas-orange/25 selection:text-saas-navy">

    <!-- Skip to content link -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:px-4 focus:py-2 focus:bg-saas-navy focus:text-white focus:rounded-lg">
        Skip to main content
    </a>

@if(app()->environment('qa'))
    <div role="status" class="w-full bg-amber-400 px-4 py-1.5 text-center text-xs font-bold uppercase tracking-wide text-black">
        QA TEST MODE — synthetic data and prices only. No official submissions, real messages, or payments. Never upload real identity documents.
    </div>
@endif

@php
    // Resolve guards explicitly: the default guard changes while a provider is
    // authenticated, so auth()->user() must not be assumed to be a web user.
    $webUser = auth()->guard('web')->user();
    $isAdmin = $webUser !== null && $webUser->isAdmin();
    $isProvider = auth()->guard('provider')->check();
    $pendingRequestCount = $isAdmin ? \App\Models\Booking::where('status', 'pending')->count() : 0;
@endphp

@if($webUser === null && ! $isProvider && ! session('operator_id'))
    @include('components.consent-banner')
@endif

@if($isAdmin)
    {{-- Admin layout - keep existing but with new colors --}}
    <div class="min-h-screen bg-parchment-100 lg:pl-72">
        <div class="fixed inset-0 z-40 hidden bg-ink/40 opacity-0 transition-opacity duration-300 lg:hidden" data-admin-overlay></div>

        <aside class="fixed inset-y-0 left-0 z-50 flex h-full w-72 -translate-x-full flex-col border-r-2 border-ink bg-ink px-6 py-7 text-white transition-transform duration-300 lg:translate-x-0 lg:border-ink lg:bg-parchment-100 lg:text-ink" data-admin-sidebar>
            <div class="flex shrink-0 items-center justify-between">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-white lg:text-ink" data-menu-close>
                    <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}" alt="Digital Cafe Online" class="h-11 w-auto object-contain lg:h-12">
                    <span class="text-[1.35rem] font-bold tracking-[0.02em] leading-none font-hand">{{ config('ui.brand.name', 'Digital Cafe Online') }}</span>
                </a>
                <button type="button" class="border border-white/20 px-3 py-2 text-sm font-semibold text-white lg:hidden" data-admin-close aria-label="Close admin menu">Close</button>
            </div>

            <nav class="mt-10 flex-1 space-y-1 overflow-y-auto pr-1 [scrollbar-width:thin]" aria-label="Admin workspace">
                <p class="px-4 pb-2 font-hand text-[0.65rem] font-bold uppercase tracking-[0.22em] text-ink-muted">Workspace</p>
                <a href="{{ route('admin.dashboard') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.dashboard') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Admin Workspace Dashboard</a>
                <a href="{{ route('admin.workspace') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.workspace') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">My Workspace</a>
                <a href="{{ route('admin.history') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.history') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Work History</a>
                <a href="{{ route('admin.requests') }}" data-menu-close class="flex items-center justify-between border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.requests') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">
                    <span>Incoming Requests</span>
                    @if($pendingRequestCount > 0)
                        <span class="rounded-full bg-terracotta px-2 py-0.5 text-[0.65rem] font-bold text-white">{{ $pendingRequestCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.operators.activity') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.operators.activity') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Operator Desk</a>
                <a href="{{ route('admin.audit') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.audit') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Audit Trail</a>

                <p class="px-4 pb-2 pt-5 font-hand text-[0.65rem] font-bold uppercase tracking-[0.22em] text-ink-muted">Catalogue &amp; Records</p>
                <a href="{{ route('admin.services.index') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.services.*') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Services &amp; Rates</a>
                <a href="{{ route('admin.bookings.index') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.bookings.*') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Manage Bookings</a>
                <a href="{{ route('admin.providers.index') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.providers.*') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Providers</a>
                <a href="{{ route('admin.users.index') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.users.*') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Users</a>
                <a href="{{ route('admin.mail.settings') }}" data-menu-close class="block border-l-2 px-4 py-2.5 text-sm font-medium font-hand transition {{ request()->routeIs('admin.mail.*') ? 'border-terracotta text-terracotta' : 'border-transparent text-ink-light hover:border-terracotta/50 hover:text-terracotta' }}">Mail Settings</a>
                <a href="{{ route('dashboard') }}" data-menu-close class="block border-l-2 border-transparent px-4 py-2.5 text-sm font-medium font-hand text-ink-faint transition hover:border-terracotta/50 hover:text-terracotta">Classic Overview</a>
            </nav>

            <div class="mt-6 shrink-0 border-t border-ink/20 pt-5">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3" data-menu-close>
                    <x-avatar :user="$webUser" size="h-11 w-11" />
                    <span>
                        <span class="block text-sm font-semibold font-hand text-white lg:text-ink">{{ $webUser->name }}</span>
                        <span class="mt-1 block text-xs text-ink-muted">Administrator</span>
                    </span>
                </a>
                <div class="mt-3 flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 text-xs font-semibold text-ink-muted">
                        <span class="h-2 w-2 rounded-full bg-forest" aria-hidden="true"></span> Online
                    </span>
                    <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-ink-muted underline-offset-4 hover:text-terracotta hover:underline" data-menu-close>Profile</a>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-4">
                    @csrf
                    <button class="w-full border-2 border-white/25 bg-transparent px-4 py-2.5 text-sm font-semibold font-hand text-white transition hover:bg-white hover:text-ink lg:border-ink lg:bg-parchment-100 lg:text-ink lg:hover:bg-ink lg:hover:text-white" data-menu-close>Logout</button>
                </form>
            </div>
        </aside>

        <header class="sticky top-0 z-30 border-b-2 border-ink/10 bg-parchment-100/95 backdrop-blur">
            <div class="flex min-h-20 items-center justify-between px-5 sm:px-8">
                <div class="flex items-center gap-4">
                    <button type="button" class="border-2 border-ink px-3 py-2 text-sm font-semibold font-hand text-ink lg:hidden" data-admin-open aria-label="Open admin menu">Menu</button>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-ink lg:hidden">
                        <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}" alt="Digital Cafe Online" class="h-10 w-auto object-contain">
                        <span class="text-[1.35rem] font-bold tracking-[0.02em] leading-none font-hand">{{ config('ui.brand.name', 'Digital Cafe Online') }}</span>
                    </a>
                    <div class="hidden lg:block">
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-ink">
                            <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}" alt="Digital Cafe Online" class="h-10 w-auto object-contain">
                            <span class="text-[1.35rem] font-bold tracking-[0.02em] leading-none font-hand">{{ config('ui.brand.name', 'Digital Cafe Online') }}</span>
                        </a>
                        <p class="mt-2 text-sm font-hand text-ink-muted">Administrative workspace</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-3">
                    <span class="hidden items-center gap-2 border-2 border-ink/15 bg-white/70 px-3 py-2 text-xs font-semibold text-ink-muted sm:inline-flex">
                        <span class="h-2 w-2 rounded-full bg-forest" aria-hidden="true"></span> Online
                    </span>
                    <a href="{{ route('admin.requests') }}" class="hidden border-2 border-ink px-4 py-2.5 text-sm font-semibold font-hand text-ink transition hover:bg-ink hover:text-white sm:inline-flex">
                        Incoming Requests
                        @if($pendingRequestCount > 0)
                            <span class="ml-2 rounded-full bg-terracotta px-2 py-0.5 text-[0.65rem] font-bold text-white">{{ $pendingRequestCount }}</span>
                        @endif
                    </a>
                    <span class="border-2 border-ink bg-parchment-100 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-ink-muted">Admin</span>
                    <a href="{{ route('profile.edit') }}" class="hidden items-center gap-2 sm:flex">
                        <x-avatar :user="$webUser" size="h-10 w-10" />
                        <span class="text-sm font-semibold font-hand text-ink">{{ $webUser->name }}</span>
                    </a>
                </div>
            </div>
        </header>

        <main id="main-content" class="px-5 py-8 sm:px-8">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>

@elseif($isProvider)
    {{-- Provider layout - new ink style --}}
    <div class="min-h-screen bg-parchment-100">
        <header class="sticky top-0 z-40 border-b-2 border-ink/10 bg-parchment-100/95 backdrop-blur">
            <div class="mx-auto flex min-h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ route('provider.dashboard') }}" class="inline-flex items-center gap-3 text-ink">
                    <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}" alt="Digital Cafe Online" class="h-11 w-auto object-contain sm:h-12">
                    <span class="text-[1.35rem] font-bold tracking-[0.02em] leading-none font-hand">{{ config('ui.brand.name', 'Digital Cafe Online') }}</span>
                </a>

                <nav class="hidden items-center justify-end gap-5 md:flex">
                    <a href="{{ route('provider.dashboard') }}" class="font-hand font-bold text-sm text-ink-light hover:text-terracotta transition-colors">Dashboard</a>
                    <a href="{{ route('provider.bookings.index') }}" class="font-hand font-bold text-sm text-ink-light hover:text-terracotta transition-colors">My Bookings</a>
                    <a href="{{ route('provider.availability.edit') }}" class="font-hand font-bold text-sm text-ink-light hover:text-terracotta transition-colors">Availability</a>
                    <x-track-pill onclick="openTrackModal()" />
                    <form method="POST" action="{{ route('provider.logout') }}">
                        @csrf
                        <button class="bg-terracotta hover:bg-terracotta-dark text-white font-hand text-sm font-bold px-4 py-2 rounded-xl border-2 border-ink shadow-ink wobbly-btn">Logout</button>
                    </form>
                </nav>

                <button type="button" class="border-2 border-ink px-3 py-2 text-sm font-semibold font-hand text-ink md:hidden" data-mobile-open aria-label="Open navigation menu">Menu</button>
            </div>

            {{-- Mobile drawer --}}
            @include('partials.ink-components', ['mobileDrawer' => true])
        </header>

        <main id="main-content" class="flex-1">
            @if(session('success') || session('error'))
                <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
                    @include('partials.flash')
                </div>
            @endif
            <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                @yield('content')
            </div>
        </main>

        @include('partials.footer')
    </div>

@else
    {{-- Customer layout --}}
    <div class="min-h-screen bg-saas-bg flex flex-col">

        {{-- Top Notice Pill (Desktop Only) --}}
        <header class="hidden md:block w-full max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 xl:px-12 2xl:px-16 pt-3 pb-1">
            <x-notice-pill>Ab cyber cafe ke chakkar lagana band 🚫 — Phone se saare online forms, IDs aur certificates error-free bhara&shy;waein. Fees published per service.</x-notice-pill>
        </header>

        {{-- Customer Top Navigation Bar --}}
        <nav id="customerNavBar" class="w-full bg-white/95 border-b border-saas-border/30 backdrop-blur-md sticky top-0 z-40 shadow-sm shadow-saas-navy/10">
            <div class="max-w-screen-2xl mx-auto flex items-center justify-between gap-3 px-4 py-3 sm:gap-4 sm:px-6 sm:py-4 lg:px-8 xl:px-12 2xl:px-16">

                {{-- Brand Logo --}}
                <a href="{{ route('home') }}" class="flex min-w-0 shrink-0 items-center gap-2.5 group cursor-pointer" title="Digital Cafe Online - Your Online Service Desk">
                    <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}" alt="{{ config('ui.brand.name', 'Digital Cafe Online') }}" loading="eager" width="40" height="40" class="h-9 sm:h-10 w-auto shrink-0 object-contain transition-transform duration-200 group-hover:scale-105">
                    <span class="font-display font-bold text-base leading-none text-ink whitespace-nowrap">{{ config('ui.brand.name', 'Digital Cafe Online') }}</span>
                </a>

                {{-- Desktop Nav Links --}}
                <div class="hidden xl:flex items-center gap-0 whitespace-nowrap font-sans text-sm font-medium text-ink-light">
                    @auth
                        <a href="{{ route('dashboard') }}" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">Dashboard</a>
                        <a href="{{ route('services.catalog') }}" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">Services</a>
                        <a href="{{ route('bookings.index') }}" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">My Bookings</a>
                    @else
                        <a href="{{ route('home') }}" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">Home</a>
                        <a href="{{ route('services.catalog') }}" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">Services</a>
                    @endauth
                    <button onclick="focusHeroCustomInput()" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">Custom Tasks</button>
                    <a href="{{ route('services.catalog') }}#howItWorksSection" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">How It Works</a>
                    <a href="{{ route('services.catalog') }}#servicesCatalog" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">Services &amp; Rates</a>
                    <a href="{{ route('home') }}#customerReviewsSection" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">Reviews</a>
                    <a href="{{ route('orders.track') }}" class="nav-link whitespace-nowrap hover:text-saas-orange-text transition-colors px-1.5 2xl:px-2 py-2 rounded-lg text-sm font-medium">Track Order</a>
                </div>

                {{-- Action Buttons & Mobile Hamburger --}}
                <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
                    <span class="hidden md:inline-flex">
                        <x-track-pill onclick="openTrackModal()" />
                    </span>

                    {{-- Language Selector --}}
                    <span class="hidden md:inline-flex">
                        <x-language-selector />
                    </span>

                    @if($webUser)
                        <a href="{{ route('dashboard') }}" class="hidden sm:inline-flex btn-primary text-xs sm:text-sm px-4 py-2.5">Dashboard</a>
                        <a href="{{ route('profile.edit') }}" class="hidden sm:flex items-center gap-2 px-3 py-2 rounded-xl border border-saas-border hover:bg-saas-bg transition-all duration-200">
                            <x-avatar :user="$webUser" size="h-6 w-6" />
                            <span class="font-sans font-medium text-xs sm:text-sm text-ink whitespace-nowrap">{{ $webUser->name }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline">
                            @csrf
                            <button class="bg-parchment-200 hover:bg-parchment-300 text-ink font-sans font-medium text-sm px-4 py-2 rounded-xl border border-saas-border transition-all duration-200">Logout</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="hidden sm:inline-flex btn-outline text-xs sm:text-sm px-3 py-2.5">Login</a>
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex btn-primary text-xs sm:text-sm px-3 py-2.5">Register</a>
                    @endif

                    <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-saas-border text-ink transition-colors hover:bg-saas-bg xl:hidden" data-mobile-open aria-label="Open navigation menu" aria-controls="mobileNavDrawer" aria-expanded="false">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
        </nav>

        {{-- Mobile Navigation Drawer --}}
        @include('partials.ink-components', ['mobileDrawer' => true])

        <main id="main-content" class="w-full flex-col flex-1">
            @if(session('success') || session('error'))
                <div class="mx-auto max-w-screen-2xl px-4 py-4 sm:px-6 lg:px-8 xl:px-12 2xl:px-16">
                    @include('partials.flash')
                </div>
            @endif
            @yield('content')
        </main>

        @include('partials.footer')
    </div>
@endif

{{-- Confirm Delete Modal --}}
<div class="fixed inset-0 z-[70] hidden items-center justify-center bg-ink/40 px-4" data-confirm-modal>
    <div class="w-full max-w-md border-2 border-ink bg-white p-6 shadow-ink-lg">
        <p class="text-sm font-semibold uppercase tracking-[0.2em] font-hand text-ink-muted">Confirm delete</p>
        <h2 class="mt-3 text-2xl font-semibold font-caveat text-ink" data-confirm-title>Delete item?</h2>
        <p class="mt-3 leading-7 text-ink-light" data-confirm-message>This action cannot be undone.</p>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" class="border-2 border-ink px-4 py-2.5 text-sm font-semibold font-hand text-ink transition hover:bg-ink hover:text-white" data-confirm-cancel>Cancel</button>
            <button type="button" class="border-2 border-red-700 bg-red-700 px-4 py-2.5 text-sm font-semibold font-hand text-white transition hover:bg-white hover:text-red-700" data-confirm-submit>Confirm Delete</button>
        </div>
    </div>
</div>

{{-- Track Order Modal --}}
<div id="trackModal" role="dialog" aria-modal="true" aria-labelledby="trackModalTitle" class="fixed inset-0 z-[80] hidden items-center justify-center bg-saas-navy/60 backdrop-blur-sm px-4" onclick="if(event.target===this) closeTrackModal()">
    <div class="relative w-full max-w-md rounded-2xl border border-saas-border bg-white p-6 shadow-2xl" onclick="event.stopPropagation()">
        <button type="button" onclick="closeTrackModal()" aria-label="Close tracking dialog" class="absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-full border border-saas-border bg-saas-bg font-semibold text-saas-navy transition-colors hover:bg-saas-orange hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">✕</button>
        <div class="text-center mb-4">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-saas-orange/10 text-saas-orange-text">
                <i data-lucide="search" class="h-6 w-6" aria-hidden="true"></i>
            </div>
            <h3 id="trackModalTitle" class="mt-3 font-display text-2xl font-bold text-saas-navy">Track your order</h3>
            <p class="mt-1 text-sm text-saas-slate">Enter your tracking code to view status and documents.</p>
        </div>
        <div class="space-y-3">
            <label for="trackCodeInput" class="sr-only">Tracking code</label>
            <input type="text" id="trackCodeInput" placeholder="e.g. TDP-XXXX-XXXX" autocomplete="off" spellcheck="false"
                class="w-full rounded-xl border border-saas-border bg-saas-bg px-4 py-3 text-center font-mono font-bold uppercase tracking-wider text-saas-navy placeholder:text-saas-slate-light focus:outline-none focus:ring-2 focus:ring-saas-orange"
                onkeydown="if(event.key==='Enter') handleTrackSubmit()">
            <button type="button" onclick="handleTrackSubmit()" class="flex w-full items-center justify-center gap-2 rounded-xl bg-saas-orange px-4 py-3 text-base font-semibold text-white transition-colors hover:bg-saas-orange-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                <span>Track application</span>
                <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
            </button>
        </div>
        <p class="mt-4 text-center text-xs text-saas-slate">Don’t have a code? <a href="{{ route('services.catalog') }}" class="font-semibold text-saas-orange-text underline underline-offset-2 hover:text-saas-orange-dark">Browse services</a></p>
    </div>
</div>

{{-- Custom Task Modal --}}
<div id="taskModal" role="dialog" aria-modal="true" aria-label="Custom service request" class="fixed inset-0 z-[80] hidden items-center justify-center overflow-y-auto bg-saas-navy/60 px-4 backdrop-blur-sm" onclick="if(event.target===this) closeTaskModal()">
    <div class="relative my-8 w-full max-w-2xl rounded-3xl border border-saas-border bg-white p-6 shadow-2xl md:p-8" onclick="event.stopPropagation()">
        <button type="button" onclick="closeTaskModal()" aria-label="Close custom service request" class="absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-full border border-saas-border bg-saas-bg font-semibold text-saas-navy transition-colors hover:bg-saas-orange hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">✕</button>
        <div id="taskModalContent" class="space-y-6">
            {{-- Content injected by JS --}}
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // ===== Mobile Navigation (Drawer) =====
    const mobileNavBackdrop = document.getElementById('mobileNavBackdrop');
    const mobileNavDrawer = document.getElementById('mobileNavDrawer');
    const mobileNavToggles = [...document.querySelectorAll('[data-mobile-open]')];
    let lastFocusedElement = null;

    const setDrawerState = (open) => {
        if (!mobileNavDrawer) return;

        // Keep floating widgets clear of the drawer and its close controls.
        const waWidget = document.querySelector('.wa-icon');
        const waPanel = document.getElementById('waBox');
        if (waWidget) waWidget.style.display = open ? 'none' : 'flex';
        if (open && waPanel) waPanel.style.display = 'none';

        if (open) {
            lastFocusedElement = document.activeElement;
            mobileNavDrawer.classList.remove('hidden');
            mobileNavBackdrop?.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            requestAnimationFrame(() => {
                mobileNavBackdrop?.classList.remove('opacity-0');
                mobileNavDrawer.classList.remove('translate-x-full');
            });
            mobileNavToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
            mobileNavDrawer.querySelector('button')?.focus();
        } else {
            mobileNavBackdrop?.classList.add('opacity-0');
            mobileNavDrawer.classList.add('translate-x-full');
            document.body.classList.remove('overflow-hidden');
            mobileNavToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
            setTimeout(() => {
                mobileNavDrawer.classList.add('hidden');
                mobileNavBackdrop?.classList.add('hidden');
            }, 300);
            lastFocusedElement?.focus?.();
        }
    };

    window.toggleMobileNav = setDrawerState;

    mobileNavToggles.forEach((btn) => btn.addEventListener('click', () => setDrawerState(true)));
    mobileNavBackdrop?.addEventListener('click', () => setDrawerState(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobileNavDrawer && !mobileNavDrawer.classList.contains('hidden')) {
            setDrawerState(false);
        }
    });

    // ===== Admin Sidebar =====
    const adminSidebar = document.querySelector('[data-admin-sidebar]');
    const adminOverlay = document.querySelector('[data-admin-overlay]');
    const openAdmin = () => {
        adminOverlay?.classList.remove('hidden', 'opacity-0');
        adminSidebar?.classList.remove('hidden', '-translate-x-full');
    };
    const closeAdmin = () => {
        if (window.innerWidth < 1024) {
            adminSidebar?.classList.add('-translate-x-full');
            adminOverlay?.classList.add('opacity-0', 'hidden');
        }
    };
    document.querySelectorAll('[data-admin-open]').forEach(btn => btn.addEventListener('click', openAdmin));
    document.querySelectorAll('[data-admin-close]').forEach(btn => btn.addEventListener('click', closeAdmin));
    adminOverlay?.addEventListener('click', closeAdmin);

    // ===== Close menus on link click =====
    document.querySelectorAll('[data-menu-close]').forEach(item => {
        item.addEventListener('click', () => {
            toggleMobileNav(false);
            closeAdmin();
        });
    });

    // ===== Track Order Modal =====
    window.openTrackModal = () => {
        const modal = document.getElementById('trackModal');
        modal?.classList.remove('hidden');
        modal?.classList.add('flex');
        setTimeout(() => document.getElementById('trackCodeInput')?.focus(), 100);
    };
    window.closeTrackModal = () => {
        const modal = document.getElementById('trackModal');
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
        const _trackInput = document.getElementById('trackCodeInput'); if (_trackInput) _trackInput.value = '';
    };
    window.handleTrackSubmit = () => {
        const code = document.getElementById('trackCodeInput')?.value?.trim();
        if (code) {
            closeTrackModal();
            window.location.href = `{{ route('orders.track') }}?code=${encodeURIComponent(code)}`;
        }
    };

    // ===== Custom Task Modal =====
    window.openTaskModal = (title, type) => {
        const modal = document.getElementById('taskModal');
        const content = document.getElementById('taskModalContent');
        if (!modal || !content) return;

        if (type === 'custom') {
            content.innerHTML = `
                <div class="mb-5 text-center">
                    <h3 class="font-display text-2xl font-bold text-saas-navy">${title}</h3>
                    <p class="mt-2 text-sm text-saas-slate">Tell us what you need and an operator will guide you.</p>
                </div>
                <div class="space-y-4 rounded-2xl border border-saas-border bg-saas-bg p-4">
                    <label for="customTaskInput" class="block text-sm font-medium text-saas-navy">What do you need help with?</label>
                    <textarea id="customTaskInput" rows="4"
                        placeholder="For example, help with an SSC form or PAN card correction"
                        class="min-h-[120px] w-full resize-y rounded-xl border border-saas-border bg-white px-3 py-3 text-base text-saas-navy placeholder:text-saas-slate-light focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20"></textarea>
                    <div class="grid grid-cols-1 gap-3 pt-1 font-sans sm:grid-cols-2">
                        <div>
                            <label for="customApplicantName" class="mb-1 block text-sm font-medium text-saas-navy">Full name</label>
                            <input type="text" id="customApplicantName" placeholder="Enter your full name" autocomplete="name"
                                class="w-full rounded-xl border border-saas-border bg-white px-3 py-2.5 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
                        </div>
                        <div>
                            <label for="customApplicantPhone" class="mb-1 block text-sm font-medium text-saas-navy">WhatsApp number</label>
                            <input type="tel" id="customApplicantPhone" placeholder="10-digit mobile" maxlength="10" autocomplete="tel"
                                class="w-full rounded-xl border border-saas-border bg-white px-3 py-2.5 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
                        </div>
                    </div>
                    <button onclick="handleCustomTaskSubmit()" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-saas-orange px-4 py-3 text-base font-semibold text-white transition-colors hover:bg-saas-orange-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                        Continue with request
                        <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                    </button>
                </div>
            `;
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };
    window.closeTaskModal = () => {
        const modal = document.getElementById('taskModal');
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
    };
    window.focusHeroCustomInput = () => {
        const heroInput = document.getElementById('heroCustomTaskInput');
        if (heroInput) {
            heroInput.focus();
            heroInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            openTaskModal('Custom Cyber Chores', 'custom');
        }
    };
    window.handleCustomTaskSubmit = () => {
        const task = document.getElementById('customTaskInput')?.value?.trim();
        const name = document.getElementById('customApplicantName')?.value?.trim();
        const phone = document.getElementById('customApplicantPhone')?.value?.trim();
        if (task && name && phone) {
            alert('Custom task submitted! (Connect to backend in Phase 2)');
            closeTaskModal();
        } else {
            alert('Please fill all fields');
        }
    };

    // ===== Receipt Preview (existing) =====
    const formatBytes = (bytes) => {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const updateReceiptPreview = (input) => {
        const wrapper = input.closest('div');
        const preview = wrapper?.querySelector('[data-receipt-preview]');
        const file = input.files?.[0];
        if (!preview || !file) return;

        const submit = document.querySelector(preview.dataset.submitSelector);
        const thumb = preview.querySelector('[data-receipt-thumb]');
        const name = preview.querySelector('[data-receipt-name]');
        const meta = preview.querySelector('[data-receipt-meta]');
        const warning = preview.querySelector('[data-receipt-warning]');
        const isOversized = file.size > 1024 * 1024;
        const isImage = file.type.startsWith('image/');
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');

        preview.classList.remove('hidden');
        name.textContent = file.name;
        meta.textContent = `${formatBytes(file.size)} - ${file.type || 'Unknown file type'}`;
        warning.classList.toggle('hidden', !isOversized);
        if (submit) submit.disabled = isOversized;

        if (isImage) {
            const url = URL.createObjectURL(file);
            thumb.innerHTML = `<img src="${url}" alt="Selected receipt preview" class="h-full w-full object-contain">`;
        } else if (isPdf) {
            thumb.innerHTML = '<div class="text-center"><div class="mx-auto mb-2 flex h-12 w-10 items-center justify-center border border-ink text-xs font-bold text-ink">PDF</div><p class="text-xs font-semibold text-ink-muted">Document</p></div>';
        } else {
            thumb.innerHTML = '<span class="text-sm font-semibold text-ink-muted">File</span>';
        }
    };

    document.querySelectorAll('[data-receipt-input]').forEach(input => {
        input.addEventListener('change', () => updateReceiptPreview(input));
    });

    document.querySelectorAll('[data-receipt-remove]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.inputId);
            const preview = button.closest('[data-receipt-preview]');
            const submit = preview ? document.querySelector(preview.dataset.submitSelector) : null;
            if (input) input.value = '';
            if (preview) preview.classList.add('hidden');
            if (submit) submit.disabled = false;
        });
    });

    // ===== Doc Slot Upload Handler =====
    window.handleDocSlotUpload = (event, slotId) => {
        const file = event.target.files?.[0];
        if (!file) return;
        const container = document.getElementById(`slot-container-${slotId}`);
        if (container) {
            container.classList.add('border-forest', 'bg-forest/5');
            container.classList.remove('border-ink', 'bg-parchment-50');
            const actionBtn = container.querySelector(`#slot-action-${slotId} label`);
            if (actionBtn) {
                actionBtn.innerHTML = `✓ ${file.name}`;
                actionBtn.classList.add('bg-forest', 'text-white');
                actionBtn.classList.remove('bg-parchment-100', 'hover:bg-parchment-200', 'text-ink');
            }
        }
    };

    // ===== Confirm Delete Modal (existing) =====
    const confirmModal = document.querySelector('[data-confirm-modal]');
    const confirmTitle = document.querySelector('[data-confirm-title]');
    const confirmMessage = document.querySelector('[data-confirm-message]');
    const confirmSubmit = document.querySelector('[data-confirm-submit]');
    const confirmCancel = document.querySelector('[data-confirm-cancel]');
    let pendingDeleteForm = null;

    const ensureDeleteFormFields = (form) => {
        if (!form.querySelector('input[name="_token"]')) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (token) {
                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = token;
                form.appendChild(tokenInput);
            }
        }
        let methodInput = form.querySelector('input[name="_method"]');
        if (!methodInput) {
            methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            form.appendChild(methodInput);
        }
        methodInput.value = 'DELETE';
    };

    document.querySelectorAll('[data-confirm-delete]').forEach(form => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                ensureDeleteFormFields(form);
                delete form.dataset.confirmed;
                return;
            }
            event.preventDefault();
            pendingDeleteForm = form;
            if (confirmTitle) confirmTitle.textContent = form.dataset.confirmTitle || 'Delete item?';
            if (confirmMessage) confirmMessage.textContent = form.dataset.confirmMessage || 'This action cannot be undone.';
            confirmModal?.classList.remove('hidden');
            confirmModal?.classList.add('flex');
        });
    });

    const closeConfirm = () => {
        confirmModal?.classList.add('hidden');
        confirmModal?.classList.remove('flex');
        pendingDeleteForm = null;
    };
    confirmCancel?.addEventListener('click', closeConfirm);
    confirmModal?.addEventListener('click', (event) => { if (event.target === confirmModal) closeConfirm(); });
    confirmSubmit?.addEventListener('click', () => {
        if (pendingDeleteForm) {
            const form = pendingDeleteForm;
            pendingDeleteForm = null;
            ensureDeleteFormFields(form);
            form.dataset.confirmed = 'true';
            form.requestSubmit();
        }
    });

    // ===== WhatsApp Floating Widget =====
    const waBox = document.getElementById('waBox');
    const waIcon = document.getElementById('waIcon') || document.querySelector('.wa-icon');
    const waClose = document.getElementById('waClose');
    const openWA = () => {
        if (!waBox) return;
        waBox.style.display = 'block';
        waIcon?.setAttribute('aria-expanded', 'true');
        waClose?.focus();
    };
    const closeWA = () => {
        if (!waBox) return;
        waBox.style.display = 'none';
        waIcon?.setAttribute('aria-expanded', 'false');
    };
    if (waClose) waClose.addEventListener('click', closeWA);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && waBox?.style.display === 'block') closeWA();
    });
    const waChatBtn = document.querySelector('.wa-footer a');
    if (waChatBtn) waChatBtn.addEventListener('click', () => { closeWA(); });
    // Inline onclick on the floating button needs a global reference.
    window.openWA = openWA;
    window.closeWA = closeWA;

    // ===== Hash Navigation Handler =====
    // Handles anchor links with sticky header offset
    const scrollToHash = (hash) => {
        if (!hash) return;
        const target = document.getElementById(hash.slice(1));
        if (!target) return;
        const header = document.getElementById('customerNavBar');
        const headerHeight = header ? header.offsetHeight : 90;
        const extraOffset = 10;
        const targetPosition = target.getBoundingClientRect().top + window.pageYOffset - headerHeight - extraOffset;
        window.scrollTo({ top: Math.max(0, targetPosition), behavior: 'smooth' });
    };

    if (window.location.hash) {
        setTimeout(() => { scrollToHash(window.location.hash); }, 150);
    }
    window.addEventListener('hashchange', () => { scrollToHash(window.location.hash); });
});
</script>

@php($whatsappAdminNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number')))

@if(app()->environment('qa'))
    <a href="{{ route('contact') }}" class="fixed bottom-4 right-4 z-[60] top-auto rounded-xl bg-saas-navy px-4 py-3 text-sm font-semibold text-white shadow-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange" aria-label="Open QA support information">
        QA support info
    </a>
@elseif($whatsappAdminNumber !== '')
<div id="waBox" class="wa-box" role="dialog" aria-label="WhatsApp support chat">
    <div class="wa-header">
        <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.298.126.572.07.776-.35.198-.42.266-.967.168-1.462-.099-.487-.272-.94-.497-1.215-.223-.272-.471-.372-.695-.125l-.913.946c-.273.297-.71.74-.794.993-.098.223-.173.472-.148.646.134.31.57.882 1.164 1.149.412.186.944.07 1.43-.414.297-.297.794-1.016.967-1.392.173-.372.224-.744.148-.916-.075-.197-.273-.42-.644-.54zm0 0"/>
        </svg>
        <div>
            <strong>Digital Cafe Online Desk</strong><br>
            <small>Typically replies instantly</small>
        </div>
        <button type="button" id="waClose" class="wa-close" aria-label="Close WhatsApp chat">×</button>
    </div>
    <div class="wa-body">
        <p>👋 Hello! How can we help you?</p>
    </div>
    <div class="wa-footer">
        <a href="https://wa.me/{{ $whatsappAdminNumber }}?text=Hello%20I%20want%20service%20from%20{{ urlencode(config('ui.brand.name')) }}" target="_blank" rel="noopener noreferrer">
            Chat on WhatsApp
        </a>
    </div>
</div>

<button type="button" class="wa-icon" aria-label="Chat with us on WhatsApp" aria-controls="waBox" aria-expanded="false" onclick="openWA()">
    <svg class="w-10 h-10 text-white" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.298.126.572.07.776-.35.198-.42.266-.967.168-1.462-.099-.487-.272-.94-.497-1.215-.223-.272-.471-.372-.695-.125l-.913.946c-.273.297-.71.74-.794.993-.098.223-.173.472-.148.646.134.31.57.882 1.164 1.149.412.186.944.07 1.43-.414.297-.297.794-1.016.967-1.392.173-.372.224-.744.148-.916-.075-.197-.273-.42-.644-.54zm0 0"/>
        </svg>
    </button>
@endif

<style>
    .wa-icon {
        position: fixed;
        bottom: calc(1rem + env(safe-area-inset-bottom));
        right: calc(1rem + env(safe-area-inset-right));
        cursor: pointer;
        z-index: 60;
        width: 56px;
        height: 56px;
        border: 0;
        padding: 0;
        background: #25D366;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .wa-icon:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 20px rgba(37, 211, 102, 0.5);
    }

    .wa-icon svg {
        width: 28px;
        height: 28px;
    }

    .wa-box {
        position: fixed;
        bottom: calc(5.5rem + env(safe-area-inset-bottom));
        right: calc(1rem + env(safe-area-inset-right));
        width: min(300px, calc(100vw - 2rem));
        z-index: 60;
        background: white;
        border-radius: 16px;
        overflow: hidden;
        display: none;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        animation: slideUp 0.3s ease-out;
        border: 1px solid #e5e7eb;
    }

    .wa-header {
        background: #25D366;
        color: white;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .wa-header svg {
        width: 24px;
        height: 24px;
        flex-shrink: 0;
    }

    .wa-close {
        margin-left: auto;
        cursor: pointer;
        background: transparent;
        border: 0;
        color: inherit;
        font-size: 20px;
        line-height: 1;
        padding: 4px 6px;
        border-radius: 50%;
        transition: background 0.2s;
    }

    .wa-close:hover,
    .wa-close:focus-visible {
        background: rgba(255,255,255,0.2);
    }

    .wa-body {
        padding: 10px;
        background: #f1f1f1;
    }

    .wa-footer {
        text-align: center;
        padding: 10px;
    }

    .wa-footer a {
        background: #25D366;
        color: white;
        padding: 8px 15px;
        border-radius: 20px;
        text-decoration: none;
    }

    .wa-footer a:hover {
        background: #1ebe5d;
    }

    @keyframes slideUp {
        from { transform: translateY(50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
</style>
</body>
</html>
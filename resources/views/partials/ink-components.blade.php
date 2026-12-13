@php
/* ============================================================
   INK PARTIALS - Reusable project components
   Include with: @include('partials.ink-components', ['key' => value])
   ============================================================ */
@endphp

{{-- ============================================================
    NOTICE PILL - Top notice bar with icon (desktop only)
    Usage: @include('partials.ink-components', ['notice' => 'Passport slots active.'])
    ============================================================ --}}
@if(isset($notice))
<div class="inline-flex items-center gap-2 bg-parchment-100 border-2 border-ink rounded-xl sm:rounded-full px-4 py-1.5 sm:py-1 text-xs sm:text-sm font-hand font-bold text-ink shadow-ink-sm max-w-full">
    <span class="text-terracotta text-base leading-none flex-shrink-0">📢</span>
    <span class="leading-snug">{{ $notice }}</span>
</div>
@endif

{{-- ============================================================
    STATS ROW - Large numbers + labels in grid
    Usage: @include('partials.ink-components', ['stats' => [['10,000+', 'Bookings'], ['500+', 'Providers']]])
    ============================================================ --}}
@if(isset($stats))
<div class="grid gap-6 border-t border-ink/15 pt-8 sm:grid-cols-4">
    @foreach($stats as $stat)
        <div class="text-center">
            <p class="font-caveat text-5xl font-semibold tracking-tight text-ink">{{ $stat[0] }}</p>
            <p class="mt-3 font-hand text-sm font-semibold uppercase tracking-[0.2em] text-ink-muted">{{ $stat[1] }}</p>
        </div>
    @endforeach
</div>
@endif

{{-- ============================================================
    FAQ ACCORDION - <details> with Caveat font + rotate icon
    Usage: @include('partials.ink-components', ['faqs' => [['Question?', 'Answer.']]])
    ============================================================ --}}
@if(isset($faqs))
<div class="divide-y divide-ink/10 border-y border-ink/10">
    @foreach($faqs as $faq)
        <details class="group py-6">
            <summary class="flex cursor-pointer list-none items-center justify-between font-caveat text-xl font-bold text-ink">
                {{ $faq[0] }}
                <span class="text-ink-muted transition group-open:rotate-45">+</span>
            </summary>
            <p class="mt-4 max-w-2xl leading-7 text-ink-light">{{ $faq[1] }}</p>
        </details>
    @endforeach
</div>
@endif

{{-- ============================================================
    MOBILE DRAWER - Slide-out with category pills + CTA
    Include in layout: @include('partials.ink-components', ['mobileDrawer' => true])
    ============================================================ --}}
@if(isset($mobileDrawer) && $mobileDrawer)
<div id="mobileNavBackdrop" onclick="toggleMobileNav(false)" class="fixed inset-0 bg-ink/70 backdrop-blur-sm z-50 hidden opacity-0 transition-opacity duration-300"></div>
<div id="mobileNavDrawer" role="dialog" aria-modal="true" aria-label="Mobile navigation" class="fixed top-0 right-0 h-full w-[min(280px,85vw)] bg-parchment-100 border-l-4 border-ink z-50 shadow-ink-lg p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] flex flex-col justify-between overflow-y-auto translate-x-full transition-transform duration-300 hidden">
    <div>
        <div class="flex items-center justify-between border-b-2 border-ink pb-3 mb-4">
            <a href="{{ route('home') }}" onclick="toggleMobileNav(false);" class="flex items-center gap-2">
                <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}" alt="{{ config('ui.brand.name', 'Digital Cafe Online') }}" loading="lazy" class="h-9 w-auto object-contain">
            </a>
            <button type="button" onclick="toggleMobileNav(false)" class="w-8 h-8 rounded-full bg-parchment-50 border-2 border-ink flex items-center justify-center font-bold text-ink hover:bg-terracotta hover:text-white transition-colors cursor-pointer">✕</button>
        </div>
        <p class="font-hand text-sm text-ink-muted mb-4">Skip physical queues. Your digital paperwork fulfilled by certified cyber operators.</p>
        <div class="space-y-3 font-hand text-xl font-bold text-ink">
            <a href="{{ route('services.catalog') }}#servicesCatalog" onclick="toggleMobileNav(false)" class="block p-2 rounded-xl border-2 border-transparent hover:border-ink hover:bg-parchment-50">📋 Services & Rates</a>
            <a href="{{ route('home') }}" onclick="toggleMobileNav(false); focusHeroCustomInput();" class="block p-2 rounded-xl border-2 border-transparent hover:border-ink hover:bg-parchment-50">✍️ Custom Internet Chores</a>
            <a href="{{ route('services.catalog') }}#howItWorksSection" onclick="toggleMobileNav(false)" class="block p-2 rounded-xl border-2 border-transparent hover:border-ink hover:bg-parchment-50">⚙️ How It Works (4 Steps)</a>
            <a href="{{ route('home') }}#customerReviewsSection" onclick="toggleMobileNav(false)" class="block p-2 rounded-xl border-2 border-transparent hover:border-ink hover:bg-parchment-50">⭐ Citizen Reviews</a>
            <button onclick="toggleMobileNav(false); openTrackModal();" class="w-full text-left p-2 rounded-xl text-forest border-2 border-forest/30 bg-parchment-50">🔍 Track Active Order</button>
        </div>
    </div>
    <div class="pt-4 border-t-2 border-ink/20 space-y-2">
        <button onclick="toggleMobileNav(false); openTaskModal('Custom Cyber Chores', 'custom')" class="w-full bg-terracotta text-white font-hand text-xl font-bold py-2 rounded-2xl border-2 border-ink shadow-ink wobbly-btn">Start My Task</button>
        <div class="text-[11px] font-mono text-ink-muted text-center">Desk hours: 8:00 AM – 10:00 PM IST</div>
        <div class="flex items-center justify-center gap-3 pt-1 text-xs font-hand text-ink-muted">
            <a href="{{ route('provider.login') }}" onclick="toggleMobileNav(false)" class="hover:text-ink underline">Operator Portal</a>
            <span>•</span>
            <a href="{{ route('admin.bookings.index') }}" onclick="toggleMobileNav(false)" class="hover:text-ink underline">Admin Portal</a>
        </div>
    </div>
</div>
@endif
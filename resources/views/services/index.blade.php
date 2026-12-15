@extends('layouts.app')

@section('content')
@php
    $currentCategory = request('category', 'all');
    // Resolve guards explicitly: the default guard changes while a provider is
    // authenticated, so auth()->user() must not be assumed to be a web user.
    $webUser = auth()->guard('web')->user();
    $isAdmin = $webUser !== null && $webUser->isAdmin();
@endphp

{{-- ============================================================ --}}
{{-- SERVICES CATALOG PAGE --}}
{{-- ============================================================ --}}
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

    {{-- Header --}}
    <section class="mb-10 border-b border-ink/10 pb-10">
        <p class="font-hand text-sm font-semibold uppercase tracking-[0.24em] text-ink-muted">{{ request()->routeIs('admin.*') ? 'Service catalog' : 'Digital Services' }}</p>
        <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="max-w-3xl font-caveat text-5xl font-semibold tracking-tight text-ink">Digital services, made simple.</h1>
                <p class="mt-5 max-w-2xl leading-7 text-ink-light">{{ request()->routeIs('admin.*') ? 'Maintain the digital service catalog customers use to create bookings.' : 'Browse digital and cyber cafe services and apply for the one you need.' }}</p>
            </div>
            @if($isAdmin && request()->routeIs('admin.*'))
                <a href="{{ route('admin.services.create') }}" class="w-fit bg-terracotta hover:bg-terracotta-dark text-white font-hand text-sm font-bold px-5 py-3 rounded-xl border-2 border-ink shadow-ink wobbly-btn">Create service</a>
            @endif
        </div>
    </section>

    {{-- Category Pills (Desktop Tabs + Mobile Scroll) --}}
    <div class="mb-8">
        <div class="flex items-center gap-3 overflow-x-auto py-2 px-1 -mx-1 font-hand font-bold text-sm [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
            <a href="{{ request()->routeIs('admin.*') ? route('admin.services.index') : route('services.catalog') }}" class="category-pill {{ $currentCategory === 'all' ? 'bg-forest text-white border-ink' : 'bg-parchment-50 text-ink border-ink' }} px-4 py-2 rounded-xl shadow-ink-sm whitespace-nowrap transition-all border-2" @if($currentCategory === 'all') aria-current="page" @endif>
                [ All ]
            </a>
            @foreach($categories as $category)
                <a href="{{ route('admin.services.index', ['category' => $category->slug]) }}" class="category-pill {{ $currentCategory === $category->slug ? 'bg-forest text-white border-ink' : 'bg-parchment-50 text-ink border-ink' }} px-4 py-2 rounded-xl shadow-ink-sm whitespace-nowrap transition-all border-2" @if($currentCategory === $category->slug) aria-current="page" @endif>
                    {{ $category->emoji }} {{ $category->name }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Review queue (admin only) --}}
    <div class="mb-8 flex flex-wrap items-center gap-3 rounded-2xl border-2 border-ink bg-parchment-50 px-4 py-3">
        <span class="font-hand text-sm font-bold text-ink">Review queue</span>
        @php
            $statusBase = array_filter([
                'category' => $selectedCategory?->slug,
                'q' => $search,
            ]);
        @endphp
        <a href="{{ route('admin.services.index', $statusBase) }}" class="category-pill {{ $status === 'all' ? 'bg-forest text-white border-ink' : 'bg-white text-ink border-ink' }} px-3 py-1.5 rounded-lg border-2 font-hand text-sm font-semibold" @if($status === 'all') aria-current="page" @endif>
            All
        </a>
        <a href="{{ route('admin.services.index', $statusBase + ['status' => 'pending']) }}" class="category-pill {{ $status === 'pending' ? 'bg-forest text-white border-ink' : 'bg-white text-ink border-ink' }} px-3 py-1.5 rounded-lg border-2 font-hand text-sm font-semibold" @if($status === 'pending') aria-current="page" @endif>
            Needs review ({{ $pendingCount }})
        </a>
        <a href="{{ route('admin.services.index', $statusBase + ['status' => 'published']) }}" class="category-pill {{ $status === 'published' ? 'bg-forest text-white border-ink' : 'bg-white text-ink border-ink' }} px-3 py-1.5 rounded-lg border-2 font-hand text-sm font-semibold" @if($status === 'published') aria-current="page" @endif>
            Publicly approved ({{ $publishedCount }})
        </a>
        @if($status === 'pending' && $pendingCount > 0)
            <span class="ml-auto font-hand text-xs text-ink-muted">Open a service, set the cafe charge, and tick Approve to publish it.</span>
        @endif
    </div>

    <div class="grid gap-8 lg:grid-cols-[280px_1fr]">
        {{-- Sidebar Filters --}}
        <aside class="h-fit x-ink-card border-2 border-ink bg-white p-5 shadow-ink-sm">
            <h2 class="font-caveat text-lg font-semibold text-ink">Refine services</h2>
            <form method="GET" action="{{ request()->routeIs('admin.*') ? route('admin.services.index') : route('services.catalog') }}" class="mt-5 space-y-4">
                @if($selectedCategory)
                    <input type="hidden" name="category" value="{{ $selectedCategory->slug }}">
                @endif
                @if($status !== 'all')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <div>
                    <label for="q" class="font-hand font-bold text-sm text-ink">Search</label>
                    <x-ink-input name="q" id="q" value="{{ $search }}" placeholder="Search services..." class="mt-2" />
                </div>
                <x-ink-button type="submit" class="w-full">Apply filters</x-ink-button>
                @if($search)
                    <a href="{{ request()->routeIs('admin.*') ? route('admin.services.index', $selectedCategory ? ['category' => $selectedCategory->slug] : []) : route('services.catalog') }}" class="block w-full bg-parchment-100 hover:bg-parchment-200 text-ink font-hand text-sm font-semibold text-center px-4 py-2.5 rounded-xl border-2 border-ink shadow-ink-sm wobbly-btn">Clear</a>
                @endif
            </form>
        </aside>

        {{-- Services Grid --}}
        <section>
            @if($services->isEmpty())
                <x-ink-card class="border-dashed border-ink/40 bg-parchment-50 p-14 text-center">
                    <p class="font-caveat text-2xl font-semibold text-ink">No services found</p>
                    <p class="mt-3 font-hand text-ink-muted">Try a different search term or create a new service.</p>
                </x-ink-card>
            @else
                <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($services as $service)
                        @php
                            $image = $service->coverImageUrl();
                        @endphp
                        <x-ink-card hover class="border-2 border-ink bg-white group">
                            <a href="{{ route('services.show', $service) }}" class="block aspect-[4/3] overflow-hidden bg-parchment-100 rounded-t-xl">
                                <img src="{{ $image }}" alt="{{ $service->coverImageAlt() }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                            </a>
                            <div class="p-5">
                                <div class="flex items-start justify-between gap-4">
                                    <h2 class="font-caveat text-xl font-semibold tracking-tight text-ink">{{ $service->name }}</h2>
                                    @if($service->hasApprovedCafeCharge())
                                        <span class="font-hand text-sm font-semibold text-terracotta">₹{{ number_format((float) $service->cafe_service_charge, 2) }}</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">Cafe charge pending admin approval</span>
                                    @endif
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-full bg-parchment-100 px-2.5 py-1 font-semibold text-ink-light">{{ str($service->verification_status ?? 'requires_admin_review')->replace('_', ' ')->title() }}</span>
                                    <span class="rounded-full px-2.5 py-1 font-semibold {{ $service->isPubliclyAvailable() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $service->publicationStatusLabel() }}</span>
                                    <span class="font-hand text-sm text-ink-muted">{{ $service->duration }} minutes</span>
                                </div>
                                <p class="mt-2 text-xs text-ink-muted">
                                    Government fee:
                                    @if($service->hasVerifiedGovernmentFee())
                                        ₹{{ number_format((float) $service->government_fee, 2) }}
                                    @else
                                        {{ $service->government_fee_note ?: 'Not verified' }}
                                    @endif
                                </p>
                                @if($service->provider)
                                    <p class="mt-2 font-hand text-xs font-semibold uppercase tracking-[0.14em] text-ink-muted">{{ $service->provider->name }}</p>
                                @endif
                                <p class="mt-4 line-clamp-3 min-h-[4.5rem] leading-6 text-ink-light">{{ $service->short_description }}</p>
                                <div class="mt-6 flex flex-wrap gap-2">
                                    @if($service->isPubliclyAvailable())
                                        <a href="{{ route('services.show', $service) }}" class="bg-parchment-100 hover:bg-parchment-200 text-ink font-hand text-sm font-semibold px-4 py-2 rounded-xl border-2 border-ink shadow-ink-sm wobbly-btn">Preview</a>
                                    @endif
                                    @if($isAdmin && request()->routeIs('admin.*'))
                                        <a href="{{ route('admin.services.edit', $service) }}" class="bg-terracotta hover:bg-terracotta-dark text-white font-hand text-sm font-semibold px-4 py-2 rounded-xl border-2 border-ink shadow-ink wobbly-btn">Edit</a>
                                        <form method="POST" action="{{ route('admin.services.destroy', $service) }}" data-confirm-delete data-confirm-title="Delete service?" data-confirm-message="Delete {{ $service->name }}? Services with existing bookings are protected and will not be removed.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bg-red-50 hover:bg-red-100 text-red-700 font-hand text-sm font-semibold px-4 py-2 rounded-xl border-2 border-red-700 shadow-ink-sm wobbly-btn">Delete</button>
                                        </form>
                                    @elseif(! $isAdmin)
                                        <a href="{{ route('bookings.create', ['service_id' => $service->id]) }}" class="bg-terracotta hover:bg-terracotta-dark text-white font-hand text-sm font-semibold px-4 py-2 rounded-xl border-2 border-ink shadow-ink wobbly-btn">Book Now</a>
                                    @endif
                                </div>
                            </div>
                        </x-ink-card>
                    @endforeach
                </div>
                <div class="mt-8">{{ $services->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
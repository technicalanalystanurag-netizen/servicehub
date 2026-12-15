@extends('layouts.app')

@section('content')
<div class="content-container py-8">
    <!-- Breadcrumb -->
    <nav aria-label="Breadcrumb" class="mb-6 text-sm text-saas-slate">
        <ol class="flex flex-wrap items-center gap-2">
            <li><a href="{{ route('home') }}" class="font-medium hover:text-saas-orange-text">Home</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('services.catalog') }}" class="font-medium hover:text-saas-orange-text">Services</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="font-semibold text-saas-navy">{{ $category->name }}</li>
        </ol>
    </nav>

    <!-- Category Hero -->
    <header class="relative overflow-hidden rounded-3xl border border-saas-border bg-white shadow-sm mb-10">
        <div class="absolute inset-0 bg-gradient-to-br from-saas-navy/5 to-transparent" aria-hidden="true"></div>
        <div class="relative grid gap-8 p-6 sm:p-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:p-12">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-saas-orange-text">Service Category</p>
                <h1 class="mt-3 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl flex items-center gap-3">
                    <span class="text-4xl sm:text-5xl" aria-hidden="true">{{ $category->emoji }}</span>{{ $category->name }}
                </h1>
                @if($category->hindi_name)
                    <p class="mt-2 text-sm font-medium text-saas-slate">{{ $category->hindi_name }}</p>
                @endif
                <p class="mt-5 max-w-3xl text-base leading-7 text-saas-slate">{{ $category->description }}</p>
                <p class="mt-4 text-sm font-semibold text-saas-navy" aria-live="polite">
                    {{ $services->total() }} reviewed {{ $services->total() === 1 ? 'service' : 'services' }} available
                </p>
            </div>
            <a href="{{ route('services.catalog', ['category' => $category->slug]) }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-saas-border px-5 py-3 text-sm font-semibold text-saas-navy transition hover:bg-saas-bg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                Browse in full catalog
                <i data-lucide="arrow-up-right" class="h-4 w-4" aria-hidden="true"></i>
            </a>
        </div>
        <div class="border-t border-saas-border bg-saas-bg/70 px-6 py-4 text-sm leading-6 text-saas-slate sm:px-8 lg:px-12">
            Government fees, Digital Cafe charges and applicable taxes are reviewed separately. No combined total is shown until every applicable amount is verified.
        </div>
    </header>

    <!-- Category Services Grid -->
    <section class="mb-16" aria-labelledby="category-services-title">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-saas-slate">Explore services</p>
                <h2 id="category-services-title" class="mt-2 font-display text-2xl font-bold text-saas-navy">Available in {{ $category->name }}</h2>
            </div>
            <div class="flex items-center gap-3">
                <label for="category-sort" class="sr-only">Sort services</label>
                <select id="category-sort" class="rounded-xl border border-saas-border bg-white px-4 py-2.5 text-sm text-saas-navy focus:border-saas-orange focus:outline-none focus:ring-2 focus:ring-saas-orange/20">
                    <option value="featured" @selected($sort === 'featured')>Featured First</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>Name: A-Z</option>
                    <option value="name_desc" @selected($sort === 'name_desc')>Name: Z-A</option>
                </select>
            </div>
        </div>

        {{-- Skeleton loading state --}}
        <div id="servicesSkeleton" class="hidden" aria-hidden="true" aria-live="polite">
            @for($i = 0; $i < 12; $i++)
                @include('components.skeleton', ['type' => 'service-card'])
            @endfor
        </div>

        {{-- Actual services content --}}
        <div id="servicesContent">
            @if($services->count())
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($services as $service)
                        <x-service-card :service="$service" :show-category="false" />
                    @endforeach
                </div>
                <div class="mt-8">{{ $services->links() }}</div>
        @else
            <div class="rounded-2xl border border-dashed border-saas-border bg-white px-6 py-12 text-center">
                <div class="w-16 h-16 rounded-full bg-saas-bg mx-auto mb-4 flex items-center justify-center">
                    <i data-lucide="search" class="w-8 h-8 text-saas-slate"></i>
                </div>
                <h3 class="font-display text-xl font-bold text-saas-navy">Services are being reviewed</h3>
                <p class="mx-auto mt-3 max-w-2xl text-sm leading-6 text-saas-slate">
                    We are checking official sources, service availability and applicable charges before listing services in this category. No service request or payment is available until the review is complete.
                </p>
                <a href="{{ route('contact') }}" class="mt-5 inline-flex items-center justify-center rounded-xl bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-saas-navy-light">Contact support</a>
            </div>
        @endif
        </div>
    </section>

    <!-- Quick Stats Bar -->
    <section class="bg-white border border-saas-border rounded-2xl p-6 mb-10">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
            <div class="p-4 rounded-xl bg-saas-bg">
                <p class="font-display text-2xl font-bold text-saas-navy">{{ $services->total() }}</p>
                <p class="text-xs font-medium text-saas-slate uppercase tracking-wide">Total Services</p>
            </div>
            <div class="p-4 rounded-xl bg-saas-bg">
                <p class="font-display text-2xl font-bold text-saas-orange-text">{{ $services->where('is_featured', true)->count() }}</p>
                <p class="text-xs font-medium text-saas-slate uppercase tracking-wide">Featured</p>
            </div>
            <div class="p-4 rounded-xl bg-saas-bg">
                <p class="font-display text-2xl font-bold text-saas-navy">
                    @php
                        $avg = $services->filter(fn ($service) => $service->hasApprovedCafeCharge())->avg('cafe_service_charge');
                        echo $avg !== null ? '₹' . number_format($avg, 0) : '—';
                    @endphp
                </p>
                <p class="text-xs font-medium text-saas-slate uppercase tracking-wide">Avg. Desk Rate</p>
            </div>
            <div class="p-4 rounded-xl bg-saas-bg">
                <p class="font-display text-2xl font-bold text-saas-navy">
                    @php
                        $verified = $services->where('public_approved_at', '!=', null)->count();
                        echo $verified;
                    @endphp
                </p>
                <p class="text-xs font-medium text-saas-slate uppercase tracking-wide">Published</p>
            </div>
        </div>
    </section>

    <!-- Related Categories -->
    <section aria-labelledby="related-categories-title">
        <h2 id="related-categories-title" class="font-display text-2xl font-bold text-saas-navy mb-6">Explore other categories</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($relatedCategories as $relatedCategory)
                @if($relatedCategory->slug !== $category->slug)
                    <a href="{{ route('services.category-hub', $relatedCategory) }}" class="group overflow-hidden rounded-2xl border border-saas-border bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md hover:border-saas-orange">
                        <div class="text-4xl mb-3" aria-hidden="true">{{ $relatedCategory->emoji }}</div>
                        <h3 class="font-display text-lg font-bold text-saas-navy group-hover:text-saas-orange-text transition-colors">{{ $relatedCategory->name }}</h3>
                        @if($relatedCategory->hindi_name)
                            <p class="mt-1 text-sm text-saas-slate">{{ $relatedCategory->hindi_name }}</p>
                        @endif
                        <p class="mt-2 text-xs text-saas-slate">{{ $relatedCategory->services_count ?? 0 }} services</p>
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    <div class="mt-10 border-t border-saas-border pt-6">
        <a href="{{ route('services.catalog') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-saas-orange-text underline-offset-4 hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
            Back to all services
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    
    // Skeleton loading for service grid
    const skeleton = document.getElementById('servicesSkeleton');
    const content = document.getElementById('servicesContent');
    
    if (skeleton && content) {
        // Show skeleton initially
        skeleton.classList.remove('hidden');
        content.classList.add('hidden');
        
        // Hide skeleton after content is rendered
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                skeleton.classList.add('hidden');
                content.classList.remove('hidden');
            });
        });
    }
    
    // Sort handler
    const sortSelect = document.getElementById('category-sort');
    if (sortSelect) {
        sortSelect.addEventListener('change', (e) => {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', e.target.value);
            window.location.href = url.toString();
        });
        
        // Set current sort value
        const urlParams = new URLSearchParams(window.location.search);
        const currentSort = urlParams.get('sort') || 'featured';
        sortSelect.value = currentSort;
    }
    
    // Lucide icons for dynamically loaded content
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
</script>
@endpush
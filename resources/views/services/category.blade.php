@extends('layouts.app')

@section('content')
<div class="content-container py-8">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm text-saas-slate">
        <ol class="flex flex-wrap items-center gap-2">
            <li><a href="{{ route('home') }}" class="font-medium hover:text-saas-orange-text">Home</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('services.catalog') }}" class="font-medium hover:text-saas-orange-text">Services</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="font-semibold text-saas-navy">{{ $category->name }}</li>
        </ol>
    </nav>

    <header class="overflow-hidden rounded-3xl border border-saas-border bg-white shadow-sm">
        <div class="grid gap-8 p-6 sm:p-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:p-12">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-saas-orange-text">Service category</p>
                <h1 class="mt-3 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl">
                    <span class="mr-2" aria-hidden="true">{{ $category->emoji }}</span>{{ $category->name }}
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

    <section class="mt-10" aria-labelledby="category-services-title">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-saas-slate">Explore services</p>
                <h2 id="category-services-title" class="mt-2 font-display text-2xl font-bold text-saas-navy">Available in {{ $category->name }}</h2>
            </div>
        </div>

        @if($services->count())
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($services as $service)
                    <x-service-card :service="$service" :show-category="false" />
                @endforeach
            </div>
            <div class="mt-8">{{ $services->links() }}</div>
        @else
            <div class="rounded-2xl border border-dashed border-saas-border bg-white px-6 py-12 text-center">
                <h3 class="font-display text-xl font-bold text-saas-navy">Services are being reviewed</h3>
                <p class="mx-auto mt-3 max-w-2xl text-sm leading-6 text-saas-slate">
                    We are checking official sources, service availability and applicable charges before listing services in this category. No service request or payment is available until the review is complete.
                </p>
                <a href="{{ route('contact') }}" class="mt-5 inline-flex items-center justify-center rounded-xl bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-saas-navy-light">Contact support</a>
            </div>
        @endif
    </section>

    <div class="mt-10 border-t border-saas-border pt-6">
        <a href="{{ route('services.catalog') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-saas-orange-text underline-offset-4 hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
            Back to all services
        </a>
    </div>
</div>
@endsection

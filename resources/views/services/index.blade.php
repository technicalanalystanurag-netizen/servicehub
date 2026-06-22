@extends('layouts.app')

@section('content')
@php
    $fallbackImages = [
        'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1585421514738-01798e348b17?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=900&q=80',
    ];
@endphp

<section class="mb-10 border-b border-neutral-200 pb-10">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">{{ request()->routeIs('admin.*') ? 'Service catalog' : 'Marketplace' }}</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">Professional services, thoughtfully organized.</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">{{ request()->routeIs('admin.*') ? 'Maintain the service catalog customers use to create bookings.' : 'Browse trusted providers and book the service that fits your schedule.' }}</p>
        </div>
        @if(auth()->user()->isAdmin() && request()->routeIs('admin.*'))
            <a href="{{ route('admin.services.create') }}" class="w-fit border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Create service</a>
        @endif
    </div>
</section>

<div class="grid gap-8 lg:grid-cols-[280px_1fr]">
    <aside class="h-fit border border-neutral-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold">Refine services</h2>
        <form method="GET" action="{{ request()->routeIs('admin.*') ? route('admin.services.index') : route('services.index') }}" class="mt-5 space-y-4">
            <div>
                <label for="q" class="text-sm font-semibold text-neutral-600">Search</label>
                <input id="q" name="q" value="{{ $search }}" placeholder="Search services" class="mt-2 min-h-11 w-full border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            </div>
            <button class="w-full border border-neutral-950 bg-neutral-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Apply filters</button>
            @if($search)
                <a href="{{ request()->routeIs('admin.*') ? route('admin.services.index') : route('services.index') }}" class="block w-full border border-neutral-300 px-4 py-2.5 text-center text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Clear</a>
            @endif
        </form>
    </aside>

    <section>
        @if($services->isEmpty())
            <div class="border border-dashed border-neutral-300 bg-neutral-50 p-14 text-center">
                <p class="text-2xl font-semibold text-neutral-950">No services found</p>
                <p class="mt-3 text-neutral-500">Try a different search term or create a new service.</p>
            </div>
        @else
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                @foreach($services as $service)
                    @php
                        $image = $service->coverImageUrl($fallbackImages[$loop->index % count($fallbackImages)]);
                    @endphp
                    <article class="group border border-neutral-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                        <a href="{{ route('services.show', $service) }}" class="block aspect-[4/3] overflow-hidden bg-neutral-100">
                            <img src="{{ $image }}" alt="{{ $service->name }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        </a>
                        <div class="p-5">
                            <div class="flex items-start justify-between gap-4">
                                <h2 class="text-xl font-semibold tracking-tight text-neutral-950">{{ $service->name }}</h2>
                                <span class="text-sm font-semibold text-neutral-950">RM {{ number_format($service->price, 2) }}</span>
                            </div>
                            <p class="mt-2 text-sm text-neutral-500">{{ $service->duration }} minutes</p>
                            @if($service->provider)
                                <p class="mt-2 text-xs font-semibold uppercase tracking-[0.14em] text-neutral-500">{{ $service->provider->name }}</p>
                            @endif
                            <p class="mt-4 line-clamp-3 min-h-[4.5rem] leading-6 text-neutral-600">{{ $service->description }}</p>
                            <div class="mt-6 flex flex-wrap gap-2">
                                <a href="{{ route('services.show', $service) }}" class="border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Details</a>
                                @if(auth()->user()->isAdmin() && request()->routeIs('admin.*'))
                                    <a href="{{ route('admin.services.edit', $service) }}" class="border border-neutral-950 bg-neutral-950 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Edit</a>
                                    <form method="POST" action="{{ route('admin.services.destroy', $service) }}" data-confirm-delete data-confirm-title="Delete service?" data-confirm-message="Delete {{ $service->name }}? Services with existing bookings are protected and will not be removed.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50">Delete</button>
                                    </form>
                                @elseif(! auth()->user()->isAdmin())
                                    <a href="{{ route('bookings.create', ['service_id' => $service->id]) }}" class="border border-neutral-950 bg-neutral-950 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Book Now</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-8">{{ $services->links() }}</div>
        @endif
    </section>
</div>
@endsection

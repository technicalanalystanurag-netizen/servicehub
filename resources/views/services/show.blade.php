@extends('layouts.app')

@section('content')
@php
    $fallback = asset('images/hero/service-professionals.jpg');
    $images = $service->images->map(fn ($image) => $image->url())->values();
    if ($images->isEmpty()) {
        $images = collect([$fallback]);
    }
@endphp

<section class="grid gap-10 border-b border-neutral-200 pb-12 lg:grid-cols-[1.15fr_0.85fr] lg:items-start">
    <div>
        <div class="aspect-[16/10] overflow-hidden border border-neutral-200 bg-neutral-100">
            <img id="service-main-image" src="{{ $images->first() }}" alt="{{ $service->name }}" class="h-full w-full object-cover">
        </div>
        @if($images->count() > 1)
            <div class="mt-4 grid grid-cols-4 gap-3">
                @foreach($images as $image)
                    <button type="button" class="aspect-square overflow-hidden border border-neutral-200 transition hover:border-neutral-950" data-gallery-image="{{ $image }}">
                        <img src="{{ $image }}" alt="{{ $service->name }} image {{ $loop->iteration }}" class="h-full w-full object-cover">
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <aside class="lg:sticky lg:top-28">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Service detail</p>
        <h1 class="mt-4 text-5xl font-semibold tracking-tight text-neutral-950">{{ $service->name }}</h1>
        <p class="mt-6 text-lg leading-8 text-neutral-700">{{ $service->description }}</p>

        <dl class="mt-8 divide-y divide-neutral-200 border-y border-neutral-200">
            <div class="flex items-center justify-between py-5">
                <dt class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Price</dt>
                <dd class="text-2xl font-semibold">RM {{ number_format($service->price, 2) }}</dd>
            </div>
            <div class="flex items-center justify-between py-5">
                <dt class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Duration</dt>
                <dd class="text-2xl font-semibold">{{ $service->duration }} min</dd>
            </div>
            <div class="flex items-center justify-between py-5">
                <dt class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Provider</dt>
                <dd class="font-semibold">Verified</dd>
            </div>
        </dl>

        @if($service->provider)
            <div class="mt-8 rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
                <div class="flex gap-4">
                    <img src="{{ $service->provider->profileImageUrl() }}" alt="{{ $service->provider->name }}" class="h-20 w-20 rounded-full object-cover">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-semibold tracking-tight text-neutral-950">{{ $service->provider->name }}</h2>
                            <x-status-badge :status="$service->provider->status" />
                        </div>
                        <p class="mt-1 text-sm font-semibold text-neutral-600">{{ $service->provider->specialization }}</p>
                        <p class="mt-3 line-clamp-3 text-sm leading-6 text-neutral-600">{{ $service->provider->description ?: 'This provider is verified by ServiceHub.' }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="mt-8 border border-neutral-200 bg-neutral-50 p-5">
            <h2 class="font-semibold">Features</h2>
            <ul class="mt-4 space-y-3 text-sm text-neutral-600">
                <li>Verified provider network</li>
                <li>Transparent service pricing</li>
                <li>Manual receipt verification</li>
                <li>Booking status tracking</li>
            </ul>
        </div>

        <div class="mt-8 flex flex-wrap gap-3">
            @if(! auth()->user()->isAdmin())
                <a href="{{ route('bookings.create', ['service_id' => $service->id]) }}" class="border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Book Now</a>
            @endif
            <a href="{{ route('services.index') }}" class="border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Back to services</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.services.edit', $service) }}" class="border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Edit service</a>
            @endif
        </div>
    </aside>
</section>

<script>
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-gallery-image]');
    if (!trigger) return;

    const mainImage = document.getElementById('service-main-image');
    if (mainImage) {
        mainImage.src = trigger.dataset.galleryImage;
    }
});
</script>
@endsection

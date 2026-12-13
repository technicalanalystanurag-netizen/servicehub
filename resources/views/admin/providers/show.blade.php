@extends('layouts.app')

@section('content')
<section class="mb-8 overflow-hidden rounded-lg border border-neutral-200 bg-white shadow-sm">
    <div class="grid lg:grid-cols-[360px_1fr]">
        <img src="{{ $provider->profileImageUrl() }}" alt="{{ $provider->name }}" class="h-80 w-full object-cover lg:h-full">
        <div class="p-6 sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Provider profile</p>
                    <h1 class="mt-3 text-4xl font-semibold tracking-tight text-neutral-950 sm:text-5xl">{{ $provider->name }}</h1>
                    <p class="mt-4 text-neutral-600">{{ $provider->email }} · {{ $provider->phone }}</p>
                </div>
                <x-status-badge :status="$provider->status" />
            </div>

            <dl class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-5">
                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-neutral-400">Specialization</dt>
                    <dd class="mt-3 font-semibold text-neutral-950">{{ $provider->specialization }}</dd>
                </div>
                <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-5">
                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-neutral-400">Services</dt>
                    <dd class="mt-3 text-3xl font-semibold text-neutral-950">{{ $provider->services_count }}</dd>
                </div>
                <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-5">
                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-neutral-400">Completed Jobs</dt>
                    <dd class="mt-3 text-3xl font-semibold text-neutral-950">{{ $provider->completed_bookings_count }}</dd>
                </div>
            </dl>

            <p class="mt-8 max-w-3xl leading-7 text-neutral-600">{{ $provider->description ?: 'No provider description has been added yet.' }}</p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('admin.providers.edit', $provider) }}" class="rounded-md border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Edit provider</a>
                <a href="{{ route('admin.providers.index') }}" class="rounded-md border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Back to providers</a>
            </div>
        </div>
    </div>
</section>

<section>
    <h2 class="mb-5 text-2xl font-semibold tracking-tight text-neutral-950">Services Offered</h2>
    @if($provider->services->isEmpty())
        <div class="rounded-lg border border-dashed border-neutral-300 bg-neutral-50 p-10 text-center text-neutral-500">No services are assigned to this provider.</div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach($provider->services as $service)
                <article class="overflow-hidden rounded-lg border border-neutral-200 bg-white shadow-sm">
                    <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->name }}" class="aspect-[4/3] w-full object-cover">
                    <div class="p-5">
                        <h3 class="text-xl font-semibold tracking-tight text-neutral-950">{{ $service->name }}</h3>
                        <p class="mt-2 line-clamp-2 text-sm leading-6 text-neutral-600">{{ $service->description }}</p>
                        <p class="mt-4 text-sm font-semibold text-neutral-950">
                            {{ $service->hasApprovedCafeCharge() ? '₹'.number_format((float) $service->cafe_service_charge, 2) : 'Cafe charge pending admin approval' }}
                            · {{ $service->duration }} min
                        </p>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection

@extends('layouts.app')

@section('content')
<section class="mb-8 overflow-hidden rounded-lg border border-saas-border bg-white shadow-sm">
    <div class="grid lg:grid-cols-[360px_1fr]">
        <img src="{{ $provider->profileImageUrl() }}" alt="{{ $provider->name }}" class="h-80 w-full object-cover lg:h-full">
        <div class="p-6 sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Provider profile</p>
                    <h1 class="mt-3 text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">{{ $provider->name }}</h1>
                    <p class="mt-4 text-saas-slate">{{ $provider->email }} · {{ $provider->phone }}</p>
                </div>
                <x-status-badge :status="$provider->status" />
            </div>

            <dl class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg border border-saas-border bg-saas-bg p-5">
                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Specialization</dt>
                    <dd class="mt-3 font-semibold text-saas-navy">{{ $provider->specialization }}</dd>
                </div>
                <div class="rounded-lg border border-saas-border bg-saas-bg p-5">
                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Services</dt>
                    <dd class="mt-3 text-3xl font-semibold text-saas-navy">{{ $provider->services_count }}</dd>
                </div>
                <div class="rounded-lg border border-saas-border bg-saas-bg p-5">
                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Completed Jobs</dt>
                    <dd class="mt-3 text-3xl font-semibold text-saas-navy">{{ $provider->completed_bookings_count }}</dd>
                </div>
            </dl>

            <p class="mt-8 max-w-3xl leading-7 text-saas-slate">{{ $provider->description ?: 'No provider description has been added yet.' }}</p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('admin.providers.edit', $provider) }}" class="rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-saas-navy">Edit provider</a>
                <a href="{{ route('admin.providers.index') }}" class="rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to providers</a>
            </div>
        </div>
    </div>
</section>

<section>
    <h2 class="mb-5 text-2xl font-semibold tracking-tight text-saas-navy">Services Offered</h2>
    @if($provider->services->isEmpty())
        <div class="rounded-lg border border-saas-border bg-saas-bg p-10 text-center text-saas-navy-muted">No services are assigned to this provider.</div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach($provider->services as $service)
                <article class="overflow-hidden rounded-lg border border-saas-border bg-white shadow-sm">
                    <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->name }}" class="aspect-[4/3] w-full object-cover">
                    <div class="p-5">
                        <h3 class="text-xl font-semibold tracking-tight text-saas-navy">{{ $service->name }}</h3>
                        <p class="mt-2 line-clamp-2 text-sm leading-7 text-saas-slate">{{ $service->description }}</p>
                        <p class="mt-4 text-sm font-semibold text-saas-navy">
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
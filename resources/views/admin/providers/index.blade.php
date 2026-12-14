@extends('layouts.app')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Admin providers</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Provider Management</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Manage the workers and companies responsible for fulfilling customer bookings.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.providers.performance') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Performance</a>
            <a href="{{ route('admin.providers.create') }}" class="w-fit rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-saas-navy">Add Provider</a>
        </div>
    </div>
</section>

<form method="GET" action="{{ route('admin.providers.index') }}" class="mb-6 rounded-lg border border-saas-border bg-white p-5 shadow-sm">
    <div class="grid gap-3 lg:grid-cols-[1fr_220px_auto_auto]">
        <input name="q" value="{{ $search }}" placeholder="Search name, email, or specialization" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
        <select name="status" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
            <option value="">All statuses</option>
            @foreach($statuses as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
        <button class="rounded-md border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-saas-navy-light hover:text-white">Filter</button>
        @if($search || $status)
            <a href="{{ route('admin.providers.index') }}" class="rounded-md border border-saas-border-strong px-5 py-2.5 text-center text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Clear</a>
        @endif
    </div>
</form>

@if($providers->isEmpty())
    <section class="rounded-lg border border-saas-border bg-saas-bg p-14 text-center">
        <p class="text-2xl font-semibold text-saas-navy">No providers found</p>
        <p class="mt-3 text-saas-navy-muted">Add providers so services can be assigned to real workers or companies.</p>
        <a href="{{ route('admin.providers.create') }}" class="mt-6 inline-flex rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-saas-navy">Add Provider</a>
    </section>
@else
    <section class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach($providers as $provider)
            <article class="overflow-hidden rounded-lg border border-saas-border bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                <img src="{{ $provider->profileImageUrl() }}" alt="{{ $provider->name }}" loading="lazy" class="h-48 w-full object-cover">
                <div class="p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-semibold tracking-tight text-saas-navy">{{ $provider->name }}</h2>
                            <p class="mt-1 text-sm text-saas-navy-muted">{{ $provider->specialization }}</p>
                        </div>
                        <x-status-badge :status="$provider->status" />
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-3 border-y border-saas-border py-4 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-saas-navy-muted">Services</dt>
                            <dd class="mt-1 font-semibold text-saas-navy">{{ $provider->services_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-saas-navy-muted">Bookings</dt>
                            <dd class="mt-1 font-semibold text-saas-navy">{{ $provider->bookings_count }}</dd>
                        </div>
                    </dl>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <a href="{{ route('admin.providers.show', $provider) }}" class="rounded-md border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">View</a>
                        <a href="{{ route('admin.providers.edit', $provider) }}" class="rounded-md border border-saas-navy bg-saas-navy px-3 py-2 text-xs font-semibold text-white transition hover:bg-white hover:text-saas-navy">Edit</a>
                        <form method="POST" action="{{ route('admin.providers.destroy', $provider) }}" data-confirm-delete data-confirm-title="Delete provider?" data-confirm-message="Delete {{ $provider->name }}? Providers with services or bookings are protected.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-md border border-red-700 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    <div class="mt-8">{{ $providers->links() }}</div>
@endif
</div>
@endsection
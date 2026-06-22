@extends('layouts.app')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Provider performance</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">Most Booked Providers</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">Track provider workload by assigned services, total bookings, completed bookings, and pending bookings.</p>
        </div>
        <a href="{{ route('admin.providers.index') }}" class="w-fit rounded-md border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Back to providers</a>
    </div>
</section>

<div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="border-b border-neutral-200 bg-neutral-50 text-left text-xs font-semibold uppercase tracking-[0.16em] text-neutral-500">
                <th class="px-5 py-4">Provider</th>
                <th class="px-5 py-4">Status</th>
                <th class="px-5 py-4">Total Services</th>
                <th class="px-5 py-4">Total Bookings</th>
                <th class="px-5 py-4">Completed</th>
                <th class="px-5 py-4">Pending</th>
                <th class="px-5 py-4">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-neutral-200">
            @forelse($providers as $provider)
                <tr class="hover:bg-neutral-50">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ $provider->profileImageUrl() }}" alt="{{ $provider->name }}" class="h-10 w-10 rounded-full object-cover">
                            <div>
                                <p class="font-semibold text-neutral-950">{{ $provider->name }}</p>
                                <p class="text-xs text-neutral-500">{{ $provider->specialization }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4"><x-status-badge :status="$provider->status" /></td>
                    <td class="px-5 py-4 font-semibold">{{ $provider->services_count }}</td>
                    <td class="px-5 py-4 font-semibold">{{ $provider->bookings_count }}</td>
                    <td class="px-5 py-4 font-semibold">{{ $provider->completed_bookings_count }}</td>
                    <td class="px-5 py-4 font-semibold">{{ $provider->pending_bookings_count }}</td>
                    <td class="px-5 py-4">
                        <a href="{{ route('admin.providers.show', $provider) }}" class="rounded-md border border-neutral-300 px-3 py-2 text-xs font-semibold text-neutral-950 transition hover:border-neutral-950">View</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-5 py-12 text-center text-neutral-500">No provider performance data available.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $providers->links() }}</div>
@endsection

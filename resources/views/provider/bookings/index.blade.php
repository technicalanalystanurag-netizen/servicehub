@extends('layouts.provider')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Assigned bookings</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">Your Job Queue</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">Accept requests, reject unsuitable jobs, update progress, and complete work with proof uploads.</p>
        </div>
    </div>
</section>

<form method="GET" action="{{ route('provider.bookings.index') }}" class="mb-6 rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
    <div class="grid gap-3 sm:grid-cols-[240px_auto]">
        <select name="status" class="min-h-11 rounded-md border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            <option value="">All statuses</option>
            @foreach($statuses as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
            @endforeach
        </select>
        <div class="flex gap-3">
            <button class="rounded-md border border-neutral-950 bg-neutral-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Filter</button>
            @if($status)
                <a href="{{ route('provider.bookings.index') }}" class="rounded-md border border-neutral-300 px-5 py-2.5 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Clear</a>
            @endif
        </div>
    </div>
</form>

<div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="border-b border-neutral-200 bg-neutral-50 text-left text-xs font-semibold uppercase tracking-[0.16em] text-neutral-500">
                <th class="px-5 py-4">Customer</th>
                <th class="px-5 py-4">Service</th>
                <th class="px-5 py-4">Schedule</th>
                <th class="px-5 py-4">Status</th>
                <th class="px-5 py-4">Payment</th>
                <th class="px-5 py-4">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-neutral-200">
            @forelse($bookings as $booking)
                <tr class="hover:bg-neutral-50">
                    <td class="px-5 py-4">
                        <p class="font-semibold text-neutral-950">{{ $booking->user->name }}</p>
                        <p class="mt-1 text-xs text-neutral-500">{{ $booking->user->email }}</p>
                    </td>
                    <td class="px-5 py-4 font-semibold text-neutral-950">{{ $booking->service->name }}</td>
                    <td class="px-5 py-4 text-neutral-600">{{ $booking->booking_date->format('M d, Y') }}<br>{{ substr($booking->booking_time, 0, 5) }}</td>
                    <td class="px-5 py-4"><x-status-badge :status="$booking->status" /></td>
                    <td class="px-5 py-4"><x-status-badge :status="$booking->payment_status" /></td>
                    <td class="px-5 py-4">
                        <a href="{{ route('provider.bookings.show', $booking) }}" class="rounded-md border border-neutral-300 px-3 py-2 text-xs font-semibold text-neutral-950 transition hover:border-neutral-950">Open</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-12 text-center text-neutral-500">No assigned bookings found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $bookings->links() }}</div>
@endsection

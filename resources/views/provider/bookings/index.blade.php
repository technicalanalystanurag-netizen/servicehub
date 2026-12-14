@extends('layouts.provider')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Assigned bookings</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Your Job Queue</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Accept requests, reject unsuitable jobs, update progress, and complete work with proof uploads.</p>
        </div>
        <a href="{{ route('admin.providers.index') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to providers</a>
    </div>
</section>

<form method="GET" action="{{ route('provider.bookings.index') }}" class="mb-6 rounded-lg border border-saas-border bg-white p-5 shadow-sm">
    <div class="grid gap-3 sm:grid-cols-[240px_auto]">
        <select name="status" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
            <option value="">All statuses</option>
            @foreach($statuses as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
            @endforeach
        </select>
        <div class="flex gap-3">
            <button class="rounded-md border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Filter</button>
            @if($status)
                <a href="{{ route('provider.bookings.index') }}" class="rounded-md border border-saas-border-strong px-5 py-2.5 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Clear</a>
            @endif
        </div>
    </div>
</form>

<div class="overflow-x-auto rounded-lg border border-saas-border bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-saas-bg">
            <tr class="border-b border-saas-border text-left text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">
                <th class="px-5 py-3">Customer</th>
                <th class="px-5 py-3">Service</th>
                <th class="px-5 py-3">Date</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Payment</th>
                <th class="px-5 py-4">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-saas-border">
            @forelse($bookings as $booking)
                <tr class="align-top hover:bg-saas-bg">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ $booking->user->profileImageUrl() }}" alt="{{ $booking->user->name }}" class="h-10 w-10 rounded-full object-cover">
                            <div>
                                <p class="font-semibold text-saas-navy">{{ $booking->user->name }}</p>
                                <p class="mt-1 text-xs text-saas-navy-muted">{{ $booking->user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4 font-semibold text-saas-navy">{{ $booking->service->name }}</td>
                    <td class="px-5 py-4 text-saas-slate">{{ $booking->booking_date->format('M d, Y') }}<br>{{ substr($booking->booking_time, 0, 5) }}</td>
                    <td class="px-5 py-4"><x-status-badge :status="$booking->status" /></td>
                    <td class="px-5 py-4 font-semibold text-saas-navy">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Pending confirmation' }}</td>
                    <td class="px-5 py-4">
                        <a href="{{ route('admin.bookings.show', $booking) }}" class="rounded-md border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">View</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-5 py-12 text-center text-saas-navy-muted">No assigned bookings found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $bookings->links() }}</div>
</section>
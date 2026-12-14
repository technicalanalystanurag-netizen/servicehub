@extends('layouts.app')

@section('content')
<section class="mb-8 border-b border-saas-border pb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">User booking history</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Bookings by {{ $user->name }}</h1>
            <p class="mt-3 text-saas-slate">{{ $user->email }} · <span class="capitalize">{{ $user->role }}</span></p>
        </div>
        <a href="{{ route('admin.users.show', $user) }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to user details</a>
        <a href="{{ route('admin.users.index') }}" class="w-fit rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Back to users</a>
    </div>
</section>

<form method="GET" action="{{ route('admin.users.bookings', $user) }}" class="mt-8 border border-saas-border bg-white p-5 shadow-sm rounded-lg">
    <div class="grid gap-3 lg:grid-cols-[1fr_220px_auto_auto]">
        <input name="q" value="{{ $search }}" placeholder="Search service name" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
        <select name="status" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
            <option value="">All statuses</option>
            @foreach($statuses as $status)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
        <select name="payment_status" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
            <option value="">All payment statuses</option>
            <option value="pending_review">Pending Review</option>
            <option value="paid">Paid</option>
            <option value="failed">Failed</option>
            <option value="expired">Expired</option>
        </select>
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
        <button class="border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-saas-navy">Filter</button>
        <a href="{{ route('admin.users.bookings', $user) }}" class="mt-3 inline-flex border border-saas-border-strong px-4 py-2.5 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Clear filters</a>
    </div>
</form>

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    <section class="mb-8 border-b border-saas-border pb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">User booking history</p>
        <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Bookings by {{ $user->name }}</h1>
                <p class="mt-3 text-saas-slate">{{ $user->email }} · <span class="capitalize">{{ $user->role }}</span></p>
            </div>
            <a href="{{ route('admin.users.show', $user) }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to user details</a>
            <a href="{{ route('admin.users.index') }}" class="w-fit rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Back to users</a>
        </div>
    </section>

    @if($bookings->isEmpty())
        <section class="mt-8 border border-dashed border-saas-border bg-saas-bg p-14 text-center">
            <p class="text-2xl font-semibold text-saas-navy">This user has not made any bookings yet.</p>
            <p class="mt-3 text-saas-navy-muted">Bookings will appear here once the user starts using Digital Cafe Online.</p>
        </section>
    @else
        <section class="mt-8 border border-saas-border bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-saas-bg">
                    <tr class="border-b border-saas-border text-left text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">
                        <th class="px-5 py-4">Booking ID</th>
                        <th class="px-5 py-4">Service</th>
                        <th class="px-5 py-4">Date</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Payment</th>
                        <th class="px-5 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-saas-border">
                    @foreach($bookings as $booking)
                        <tr class="align-top hover:bg-saas-bg">
                            <td class="whitespace-nowrap px-5 py-4">
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="font-semibold text-saas-navy underline-offset-4 hover:text-saas-navy hover:underline">{{ $booking->tracking_code }}</a>
                                <p class="mt-1 text-xs text-saas-navy-muted">{{ $booking->created_at?->format('d M Y') }}</p>
                            </td>
                            <td class="px-5 py-4 text-saas-slate">{{ $booking->service?->name ?? 'Service removed' }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$booking->status" /></td>
                            <td class="px-5 py-4 font-semibold text-saas-navy">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Pending confirmation' }}</td>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="rounded-md border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
</section>
@endsection
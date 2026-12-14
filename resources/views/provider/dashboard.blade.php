@extends('layouts.provider')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Provider dashboard</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Welcome, {{ $provider->name }}.</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Review assigned bookings, respond to requests, track active jobs, and keep your availability current.</p>
        </div>
        <form method="POST" action="{{ route('provider.availability.update') }}" class="flex flex-wrap gap-3 rounded-xl border border-saas-border bg-saas-surface p-3 shadow-sm">
            @csrf
            @method('PATCH')
            <select name="status" class="min-h-11 rounded-lg border-saas-border text-sm focus:border-saas-navy focus:ring-saas-orange">
                @foreach(\App\Models\Provider::STATUSES as $status)
                    <option value="{{ $status }}" @selected($provider->status === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <button class="rounded-lg border border-saas-navy bg-saas-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-saas-surface hover:text-saas-navy">Update availability</button>
        </form>
    </div>
</section>

<section class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
    @foreach([
        ['label' => 'Total Bookings', 'value' => $totalBookings],
        ['label' => 'Pending Requests', 'value' => $pendingBookings],
        ['label' => 'Active Jobs', 'value' => $activeBookings],
        ['label' => 'Completed Jobs', 'value' => $completedBookings],
        ['label' => 'Completed Value', 'value' => 'RM '.number_format($totalEarnings, 2)],
    ] as $card)
        <article class="rounded-xl border border-saas-border bg-saas-surface p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-slate-light">{{ $card['label'] }}</p>
            <p class="mt-4 text-3xl font-semibold tracking-tight text-saas-navy">{{ $card['value'] }}</p>
        </article>
    @endforeach
</section>

<section class="mt-8 rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight">Recent Assigned Bookings</h2>
            <p class="mt-1 text-sm text-saas-slate">Latest customer requests assigned to your provider account.</p>
        </div>
        <a href="{{ route('provider.bookings.index') }}" class="w-fit rounded-lg border border-saas-border px-4 py-2.5 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">View all</a>
    </div>

    <div class="divide-y divide-saas-border">
        @forelse($recentBookings as $booking)
            <div class="grid gap-3 py-4 sm:grid-cols-[1fr_auto] sm:items-center">
                <div>
                    <p class="font-semibold text-saas-navy">{{ $booking->service->name }}</p>
                    <p class="mt-1 text-sm text-saas-slate">{{ $booking->user->name }} · {{ $booking->booking_date->format('M d, Y') }} at {{ substr($booking->booking_time, 0, 5) }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$booking->status" />
                    <a href="{{ route('provider.bookings.show', $booking) }}" class="rounded-lg border border-saas-border px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">Open</a>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-saas-border bg-saas-bg p-10 text-center text-saas-slate">No bookings assigned yet.</div>
        @endforelse
    </div>
</section>
@endsection

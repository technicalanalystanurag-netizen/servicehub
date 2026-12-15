@extends('layouts.app')

@section('content')
@php
    // Resolve guards explicitly: the default guard changes while a provider is
    // authenticated, so auth()->user() must not be assumed to be a web user.
    $webUser = auth()->guard('web')->user();
@endphp

<div class="mx-auto max-w-7xl space-y-8">
    <header class="flex flex-col gap-5 border-b-2 border-ink/10 pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="font-hand text-xs font-bold uppercase tracking-[0.24em] text-saas-navy">User detail</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">{{ $user->name }}</h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-saas-slate">{{ $user->email }} · {{ $user->phone }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.users.bookings', $user) }}" class="w-fit border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-bold text-white shadow-ink-sm transition hover:opacity-90">View Bookings</a>
            <a href="{{ route('admin.users.edit', $user) }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-bold text-saas-navy transition hover:border-saas-navy">Edit User</a>
            @if(! $user->is($webUser))
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm-delete data-confirm-title="Delete user?" data-confirm-message="Delete {{ $user->name }}? This will remove the account from Digital Cafe Online.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="border border-red-700 px-5 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">Delete user</button>
                </form>
            @endif
            <a href="{{ route('admin.users.index') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-bold text-saas-navy transition hover:border-saas-navy">Back to users</a>
        </div>
    </header>

    <section aria-label="User metrics" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="border-2 border-saas-border bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-saas-navy-muted">User ID</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-saas-navy">{{ $user->id }}</p>
            <p class="mt-2 text-xs text-saas-navy-muted">{{ $user->created_at->format('d M Y') }}</p>
        </div>
        <div class="border-2 border-saas-border bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-saas-navy-muted">Role</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-saas-navy">{{ ucfirst($user->role) }}</p>
            <p class="mt-2 text-xs text-saas-navy-muted">Account type</p>
        </div>
        <div class="border-2 border-saas-border bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-saas-navy-muted">Total Bookings</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-saas-navy">{{ $user->bookings->count() }}</p>
            <p class="mt-2 text-xs text-saas-navy-muted">Bookings placed</p>
        </div>
        <div class="border-2 border-saas-border bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-saas-navy-muted">Payment States</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-saas-navy">{{ $paymentStatusCounts->sum() }}</p>
            <p class="mt-2 text-xs text-saas-navy-muted">Payment states count</p>
        </div>
    </section>

    <section class="border-2 border-saas-border bg-white shadow-ink-sm" aria-label="Booking statuses">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-saas-border px-5 py-4">
            <div>
                <h2 class="text-lg font-bold text-saas-navy">Service Bookings</h2>
                <p class="mt-1 text-xs text-saas-navy-muted">{{ $user->bookings->count() }} bookings</p>
            </div>
        </div>

        @if($user->bookings->isEmpty())
            <p class="px-5 py-10 text-center text-saas-navy-muted">No bookings found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-saas-bg">
                        <tr class="font-hand text-xs uppercase tracking-wider text-saas-navy-muted">
                            <th scope="col" class="px-5 py-3">Service</th>
                            <th scope="col" class="px-5 py-3">Date</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-4 text-right">Payment</th>
                            <th scope="col" class="px-5 py-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-saas-border">
                        @foreach($user->bookings as $booking)
                            <tr class="align-top hover:bg-saas-bg">
                                <td class="px-5 py-4 whitespace-nowrap">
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
            @endif
        </section>
    </section>
</div>
@endsection
@extends('layouts.app')

@section('content')
<section class="mb-8 border-b border-neutral-200 pb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">User detail</p>
    <div class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <x-avatar :user="$user" size="h-24 w-24" />
            <div>
                <h1 class="text-5xl font-semibold tracking-tight">{{ $user->name }}</h1>
                <p class="mt-4 text-neutral-600">{{ $user->email }}</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.users.bookings', $user) }}" class="w-fit border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">View booking history</a>
            <a href="{{ route('admin.users.edit', $user) }}" class="w-fit border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Edit user</a>
            @if(! $user->is(auth()->user()))
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm-delete data-confirm-title="Delete user?" data-confirm-message="Delete {{ $user->name }}? This will remove the account from Digital Cafe Online.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-fit border border-red-700 px-5 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">Delete user</button>
                </form>
            @endif
            <a href="{{ route('admin.users.index') }}" class="w-fit border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Back to users</a>
        </div>
    </div>
</section>

<section class="grid gap-4 md:grid-cols-4">
    <div class="border border-neutral-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-neutral-400">Role</p>
        <p class="mt-4 text-2xl font-semibold capitalize">{{ $user->role }}</p>
    </div>
    <div class="border border-neutral-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-neutral-400">Joined</p>
        <p class="mt-4 text-2xl font-semibold">{{ $user->created_at->format('M d, Y') }}</p>
    </div>
    <div class="border border-neutral-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-neutral-400">Bookings</p>
        <p class="mt-4 text-2xl font-semibold">{{ $user->bookings->count() }}</p>
    </div>
    <div class="border border-neutral-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-neutral-400">Payment States</p>
        <p class="mt-4 text-2xl font-semibold">{{ $paymentStatusCounts->sum() }}</p>
    </div>
</section>

<section class="mt-8 grid gap-6 lg:grid-cols-2">
    <div class="border border-neutral-200 bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold">Booking statuses</h2>
        <div class="mt-5 space-y-3">
            @forelse($bookingStatusCounts as $status => $total)
                <div class="flex items-center justify-between border-b border-neutral-100 pb-3">
                    <x-status-badge :status="$status" />
                    <span class="font-semibold">{{ $total }}</span>
                </div>
            @empty
                <p class="text-sm text-neutral-500">No booking statuses yet.</p>
            @endforelse
        </div>
    </div>
    <div class="border border-neutral-200 bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold">Payment statuses</h2>
        <div class="mt-5 space-y-3">
            @forelse($paymentStatusCounts as $status => $total)
                <div class="flex items-center justify-between border-b border-neutral-100 pb-3">
                    <x-status-badge :status="$status" />
                    <span class="font-semibold">{{ $total }}</span>
                </div>
            @empty
                <p class="text-sm text-neutral-500">No payment statuses yet.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="mt-8">
    <h2 class="mb-5 text-2xl font-semibold">Recent bookings</h2>
    <div class="overflow-x-auto border border-neutral-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-neutral-200 bg-neutral-50 text-left text-xs font-semibold uppercase tracking-[0.16em] text-neutral-500">
                    <th class="px-5 py-4">Service</th>
                    <th class="px-5 py-4">Date</th>
                    <th class="px-5 py-4">Booking</th>
                    <th class="px-5 py-4">Payment</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200">
                @forelse($recentBookings as $booking)
                    <tr>
                        <td class="px-5 py-4 font-semibold">{{ $booking->service->name }}</td>
                        <td class="px-5 py-4 text-neutral-600">{{ $booking->booking_date->format('M d, Y') }}</td>
                        <td class="px-5 py-4"><x-status-badge :status="$booking->status" /></td>
                        <td class="px-5 py-4"><x-status-badge :status="$booking->payment_status" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center text-neutral-500">No bookings yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

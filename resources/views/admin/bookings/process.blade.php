@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-saas-navy">Processing Bookings</h1>
            <p class="text-saas-slate">Manage pending bookings awaiting your action.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.bookings.index') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">View All Bookings</a>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="overflow-hidden rounded-lg border border-saas-border shadow-sm mb-8">
        <table class="min-w-full divide-y divide-saas-border">
            <thead class="bg-saas-bg">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-saas-navy-muted">Tracking Code</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-saas-navy-muted">Customer</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-saas-navy-muted">Service</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-saas-navy-muted">Status</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-saas-navy-muted">Payment</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-saas-navy-muted">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-saas-border bg-white">
                @forelse($bookings as $booking)
                <tr>
                    <td class="px-6 py-4 text-saas-navy font-medium font-mono">{{ $booking->tracking_code }}</td>
                    <td class="px-6 py-4 text-saas-navy">{{ $booking->user?->name ?? ($booking->customer_name ?: 'Guest customer') }}</td>
                    <td class="px-6 py-4 text-saas-navy">{{ $booking->service->name }}</td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold
                            @switch($booking->status)
                                @case('pending') bg-saas-warning/10 text-saas-orange @break
                                @case('payment_pending') bg-saas-orange/10 text-saas-orange @break
                                @case('paid') bg-saas-success/10 text-saas-success @break
                                @case('approved') bg-saas-green/10 text-saas-emerald @break
                                @case('in_progress') bg-saas-blue/10 text-saas-blue @break
                                @case('completion_review') bg-saas-violet/10 text-saas-violet @break
                                @case('rejected') bg-saas-red/10 text-saas-rose @break
                                @case('cancelled') bg-saas-gray/10 text-saas-gray @break
                                @default bg-saas-gray/100 text-white @break
                            @endswitch
                        ">
                            {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center gap-2
                            @if($booking->payment_status === 'paid') bg-saas-green/10 text-saas-emerald
                            @elseif($booking->payment_status === 'pending_review') bg-saas-orange/10 text-saas-orange
                            @elseif($booking->payment_status === 'failed') bg-saas-red/10 text-saas-rose
                            @else bg-saas-gray/10 text-saas-gray
                            @endif
                        ">
                            {{ ucfirst(str_replace('_', ' ', $booking->payment_status ?? 'N/A')) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <a href="{{ route('admin.bookings.process.show', $booking) }}" class="text-saas-orange hover:text-saas-orange-dark text-sm font-semibold">Process</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-saas-navy-muted">No pending bookings found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        {{ $bookings->links() }}
    </div>
</div>

@endsection
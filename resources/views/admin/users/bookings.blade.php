@extends('layouts.app')

@section('content')
<section class="mb-8 border-b border-neutral-200 pb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">User booking history</p>
    <div class="mt-4 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <x-avatar :user="$user" size="h-24 w-24" />
            <div>
                <h1 class="text-4xl font-semibold tracking-tight text-neutral-950 sm:text-5xl">Bookings by {{ $user->name }}</h1>
                <p class="mt-3 text-neutral-600">{{ $user->email }} · <span class="capitalize">{{ $user->role }}</span></p>
            </div>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.users.show', $user) }}" class="border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Back to user details</a>
            <a href="{{ route('admin.users.index') }}" class="border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Back to users</a>
        </div>
    </div>
</section>

<section class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
    @foreach([
        ['label' => 'Total Bookings', 'value' => $totalBookings],
        ['label' => 'Approved', 'value' => $approvedBookings],
        ['label' => 'Pending', 'value' => $pendingBookings],
        ['label' => 'Rejected', 'value' => $rejectedBookings],
        ['label' => 'Total Value', 'value' => 'RM '.number_format($totalSpending, 2)],
    ] as $card)
        <article class="border border-neutral-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-neutral-400">{{ $card['label'] }}</p>
            <p class="mt-4 text-3xl font-semibold tracking-tight text-neutral-950">{{ $card['value'] }}</p>
        </article>
    @endforeach
</section>

<form method="GET" action="{{ route('admin.users.bookings', $user) }}" class="mt-8 border border-neutral-200 bg-white p-5 shadow-sm">
    <div class="grid gap-3 xl:grid-cols-[1fr_180px_200px_160px_160px_auto]">
        <input name="q" value="{{ $search }}" placeholder="Search service name" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
        <select name="status" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            <option value="">All booking statuses</option>
            @foreach(['pending', 'approved', 'in_progress', 'completion_review', 'rejected', 'completed', 'cancelled'] as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
            @endforeach
        </select>
        <select name="payment_status" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            <option value="">All payment statuses</option>
            <option value="pending_review" @selected($paymentStatus === 'pending_review')>Pending Review</option>
            <option value="approved" @selected($paymentStatus === 'approved')>Approved</option>
            <option value="rejected" @selected($paymentStatus === 'rejected')>Rejected</option>
        </select>
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
        <button class="border border-neutral-950 bg-neutral-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Filter</button>
    </div>
    @if($search || $status || $paymentStatus || $dateFrom || $dateTo)
        <a href="{{ route('admin.users.bookings', $user) }}" class="mt-3 inline-flex border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Clear filters</a>
    @endif
</form>

@if($bookings->isEmpty())
    <section class="mt-8 border border-dashed border-neutral-300 bg-neutral-50 p-14 text-center">
        <p class="text-2xl font-semibold text-neutral-950">This user has not made any bookings yet.</p>
        <p class="mt-3 text-neutral-500">Bookings will appear here once the user starts using Digital Cafe Online.</p>
    </section>
@else
    <section class="mt-8 grid gap-6 xl:grid-cols-3">
        @foreach($bookings as $booking)
            @php
                $service = $booking->service;
                $cover = $service?->images?->first();
                $receiptUrl = $booking->receipt_path ? asset('storage/'.$booking->receipt_path) : null;
                $receiptExtension = $booking->receipt_path ? strtolower(pathinfo($booking->receipt_path, PATHINFO_EXTENSION)) : null;
                $isReceiptImage = in_array($receiptExtension, ['jpg', 'jpeg', 'png'], true);
            @endphp
            <article class="border border-neutral-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                <div class="aspect-[4/3] overflow-hidden bg-neutral-100">
                    @if($cover)
                        <img src="{{ $cover->url() }}" alt="{{ $service->name }}" loading="lazy" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-neutral-100 px-6 text-center">
                            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-neutral-400">Digital Cafe Online</span>
                        </div>
                    @endif
                </div>
                <div class="p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-2xl font-semibold tracking-tight text-neutral-950">{{ $service?->name ?? 'Deleted service' }}</h2>
                            <p class="mt-2 line-clamp-2 text-sm leading-6 text-neutral-600">{{ $service?->description ?? 'Service details are unavailable.' }}</p>
                        </div>
                        <p class="shrink-0 text-sm font-semibold text-neutral-950">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Charge pending confirmation' }}</p>
                    </div>

                    <dl class="mt-6 grid gap-3 border-y border-neutral-200 py-5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold uppercase tracking-[0.14em] text-neutral-400">Duration</dt>
                            <dd class="mt-1 text-neutral-700">{{ $service?->duration ?? 0 }} min</dd>
                        </div>
                        <div>
                            <dt class="font-semibold uppercase tracking-[0.14em] text-neutral-400">Created</dt>
                            <dd class="mt-1 text-neutral-700">{{ $booking->created_at->format('M d, Y') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold uppercase tracking-[0.14em] text-neutral-400">Date</dt>
                            <dd class="mt-1 text-neutral-700">{{ $booking->booking_date->format('M d, Y') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold uppercase tracking-[0.14em] text-neutral-400">Time</dt>
                            <dd class="mt-1 text-neutral-700">{{ substr($booking->booking_time, 0, 5) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <x-status-badge :status="$booking->status" />
                        <x-status-badge :status="$booking->payment_status" />
                    </div>

                    <div class="mt-5 border border-neutral-200 bg-neutral-50 p-4">
                        @if($receiptUrl)
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-neutral-950">{{ $isReceiptImage ? 'Image receipt' : 'PDF receipt' }}</p>
                                    <p class="mt-1 text-xs text-neutral-500">Receipt uploaded</p>
                                </div>
                                <a href="{{ $receiptUrl }}" target="_blank" class="border border-neutral-300 bg-white px-3 py-2 text-xs font-semibold text-neutral-950 transition hover:border-neutral-950">Open Receipt</a>
                            </div>
                        @else
                            <p class="text-sm text-neutral-500">No receipt uploaded</p>
                        @endif
                    </div>

                    @if($booking->payment_review_note)
                        <div class="mt-4 border border-red-200 bg-red-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-red-700">Admin review note</p>
                            <p class="mt-2 text-sm leading-6 text-red-800">{{ $booking->payment_review_note }}</p>
                        </div>
                    @endif

                    <a href="{{ route('admin.bookings.show', $booking) }}" class="mt-6 inline-flex border border-neutral-950 bg-neutral-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Open booking details</a>
                </div>
            </article>
        @endforeach
    </section>

    <div class="mt-8">{{ $bookings->links() }}</div>
@endif
@endsection

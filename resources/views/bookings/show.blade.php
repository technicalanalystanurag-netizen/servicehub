@extends('layouts.app')

@section('content')
@php
    $receiptUrl = $booking->receipt_path ? asset('storage/'.$booking->receipt_path) : null;
    $receiptExtension = $booking->receipt_path ? strtolower(pathinfo($booking->receipt_path, PATHINFO_EXTENSION)) : null;
    $isReceiptImage = in_array($receiptExtension, ['jpg', 'jpeg', 'png'], true);
@endphp

<section class="mx-auto max-w-5xl">
    <div class="border-b border-neutral-200 pb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Booking detail</p>
        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-5xl font-semibold tracking-tight">{{ $booking->service->name }}</h1>
                <p class="mt-4 text-neutral-600">Booked by {{ $booking->user->name }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-status-badge :status="$booking->status" />
                <x-status-badge :status="$booking->payment_status" />
                @if($booking->proof_status)
                    <x-status-badge :status="$booking->proof_status" />
                @endif
            </div>
        </div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_360px]">
        <div>
            <dl class="grid gap-4 md:grid-cols-2">
                <div class="border border-neutral-200 bg-white p-6">
                    <dt class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Date</dt>
                    <dd class="mt-3 text-2xl font-semibold">{{ $booking->booking_date->format('M d, Y') }}</dd>
                </div>
                <div class="border border-neutral-200 bg-white p-6">
                    <dt class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Time</dt>
                    <dd class="mt-3 text-2xl font-semibold">{{ substr($booking->booking_time, 0, 5) }}</dd>
                </div>
                <div class="border border-neutral-200 bg-white p-6">
                    <dt class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Service charge</dt>
                    <dd class="mt-3 text-2xl font-semibold">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Awaiting confirmation' }}</dd>
                </div>
                <div class="border border-neutral-200 bg-white p-6">
                    <dt class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Duration</dt>
                    <dd class="mt-3 text-2xl font-semibold">{{ $booking->service->duration }} minutes</dd>
                </div>
            </dl>

            <div class="mt-6 border border-neutral-200 bg-white p-6">
                <h2 class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Notes</h2>
                <p class="mt-3 leading-7 text-neutral-700">{{ $booking->notes ?: 'No notes provided.' }}</p>
            </div>

            @if($booking->provider)
                <div class="mt-6 rounded-lg border border-neutral-200 bg-white p-6 shadow-sm">
                    <div class="flex gap-4">
                        <img src="{{ $booking->provider->profileImageUrl() }}" alt="{{ $booking->provider->name }}" class="h-16 w-16 rounded-full object-cover">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-semibold tracking-tight text-neutral-950">{{ $booking->provider->name }}</h2>
                                <x-status-badge :status="$booking->provider->status" />
                            </div>
                            <p class="mt-1 text-sm font-semibold text-neutral-600">{{ $booking->provider->specialization }}</p>
                            <p class="mt-1 text-sm text-neutral-500">{{ $booking->provider->email }} · {{ $booking->provider->phone }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @if($booking->provider_note || $booking->proof_image)
                <div class="mt-6 rounded-lg border border-neutral-200 bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Provider update</h2>
                    @if($booking->proof_status)
                        <div class="mt-3"><x-status-badge :status="$booking->proof_status" /></div>
                    @endif
                    @if($booking->provider_note)
                        <p class="mt-3 leading-7 text-neutral-700">{{ $booking->provider_note }}</p>
                    @endif
                    @if($booking->proof_image)
                        <img src="{{ $booking->proofImageUrl() }}" alt="Proof of completed work" class="mt-5 max-h-96 w-full rounded-lg border border-neutral-200 object-contain">
                    @endif
                    @if($booking->proof_review_note)
                        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4">
                            <p class="text-sm font-semibold text-red-800">Proof review note</p>
                            <p class="mt-2 text-sm leading-6 text-red-800">{{ $booking->proof_review_note }}</p>
                        </div>
                    @endif
                </div>
            @endif

            @if($booking->payment_review_note)
                <div class="mt-6 border border-red-200 bg-red-50 p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-[0.18em] text-red-700">Payment review note</h2>
                    <p class="mt-3 leading-7 text-red-800">{{ $booking->payment_review_note }}</p>
                </div>
            @endif

            @if(! auth()->user()->isAdmin() && $booking->payment_status === 'rejected')
                <form method="POST" action="{{ route('bookings.receipt.update', $booking) }}" enctype="multipart/form-data" class="mt-6 border border-neutral-200 bg-white p-6">
                    @csrf
                    @method('PATCH')
                    <h2 class="text-xl font-semibold">Re-upload payment receipt</h2>
                    <p class="mt-2 text-sm leading-6 text-neutral-500">Your previous receipt was rejected. Upload a new JPG, JPEG, PNG, or PDF receipt under 1 MB to send it back for review.</p>
                    <input id="receipt-reupload" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required data-receipt-input class="mt-5 w-full border border-dashed border-neutral-300 bg-neutral-50 px-4 py-5 text-sm file:mr-4 file:border-0 file:bg-neutral-950 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
                    @include('partials.receipt-upload-preview', ['inputId' => 'receipt-reupload', 'submitSelector' => '[data-receipt-reupload-submit]'])
                    @error('receipt')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                    <button data-receipt-reupload-submit class="mt-5 border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950 disabled:cursor-not-allowed disabled:border-neutral-300 disabled:bg-neutral-200 disabled:text-neutral-500">Submit new receipt</button>
                </form>
            @endif
        </div>

        <aside class="h-fit border border-neutral-200 bg-white p-6">
            <h2 class="text-xl font-semibold">Payment receipt</h2>
            <p class="mt-2 text-sm text-neutral-500">Stored securely in public storage for review.</p>

            <div class="mt-5">
                @if($receiptUrl && $isReceiptImage)
                    <p class="mb-3 text-sm font-semibold text-neutral-700">Image receipt</p>
                    <img src="{{ $receiptUrl }}" alt="Payment receipt" class="max-h-96 w-full border border-neutral-200 object-contain">
                    <a href="{{ $receiptUrl }}" target="_blank" class="mt-4 inline-flex border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Open image</a>
                @elseif($receiptUrl)
                    <div class="border border-neutral-200 bg-neutral-50 p-6 text-center">
                        <p class="text-sm font-semibold text-neutral-700">PDF receipt</p>
                        <p class="mt-2 font-semibold">PDF receipt uploaded</p>
                        <a href="{{ $receiptUrl }}" target="_blank" class="mt-4 inline-flex border border-neutral-950 bg-neutral-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Open / Download PDF</a>
                    </div>
                @else
                    <div class="border border-dashed border-neutral-300 bg-neutral-50 p-6 text-center text-sm text-neutral-500">No receipt uploaded.</div>
                @endif
            </div>

            @if(auth()->user()->isAdmin())
                <div class="mt-6 space-y-4 border-t border-neutral-200 pt-6">
                    @if($booking->status === 'completion_review' && $booking->proof_status === 'pending')
                        <div class="rounded-lg border border-violet-200 bg-violet-50 p-4">
                            <p class="text-sm font-semibold text-violet-900">Completion proof is waiting for review.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.bookings.review-proof', $booking) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="approved">
                            <button class="w-full border border-emerald-700 bg-emerald-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-emerald-700">Approve proof and complete job</button>
                        </form>
                        <form method="POST" action="{{ route('admin.bookings.review-proof', $booking) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="rejected">
                            <textarea name="proof_review_note" rows="3" required placeholder="Tell provider what proof needs to be fixed" class="w-full border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">{{ old('proof_review_note') }}</textarea>
                            @error('proof_review_note')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                            <button class="w-full border border-red-700 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">Send proof back</button>
                        </form>
                    @endif

                    @if($booking->payment_status === 'pending_review')
                        <form method="POST" action="{{ route('admin.bookings.review-payment', $booking) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="approved">
                            <button class="w-full border border-neutral-950 bg-neutral-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Approve payment</button>
                        </form>
                        <form method="POST" action="{{ route('admin.bookings.review-payment', $booking) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="rejected">
                            <textarea name="payment_review_note" rows="3" required placeholder="Rejection note required" class="w-full border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">{{ old('payment_review_note') }}</textarea>
                            @error('payment_review_note')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                            <button class="w-full border border-red-700 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">Reject payment</button>
                        </form>
                    @else
                        <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-4">
                            <p class="text-sm font-semibold text-neutral-800">Payment review is complete.</p>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" data-confirm-delete data-confirm-title="Delete booking?" data-confirm-message="Delete this booking? This action cannot be undone.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full border border-red-700 bg-red-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-red-700">Delete booking</button>
                    </form>
                </div>
            @endif
        </aside>
    </div>

    <div class="mt-8">
        <a href="{{ auth()->user()->isAdmin() ? route('admin.bookings.index') : route('bookings.index') }}" class="border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Back</a>
    </div>
</section>
@endsection

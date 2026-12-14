@extends('layouts.provider')

@section('content')
@php
    $paymentApproved = $booking->payment_status === 'approved';
    $awaitingProviderResponse = $paymentApproved && $booking->status === 'approved' && ! $booking->provider_responded_at;
    $canUpdateJob = $paymentApproved && $booking->provider_responded_at && in_array($booking->status, ['approved', 'in_progress'], true);
@endphp

<section class="mx-auto max-w-6xl">
    <div class="mb-8 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Booking detail</p>
            <h1 class="mt-3 text-5xl font-semibold tracking-tight text-saas-navy">{{ $booking->service->name }}</h1>
            <p class="mt-4 text-saas-slate">Booked by {{ $booking->user->name }} for {{ $booking->booking_date->format('M d, Y') }} at {{ substr($booking->booking_time, 0, 5) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-status-badge :status="$booking->status" />
            <x-status-badge :status="$booking->payment_status" />
            @if($booking->proof_status)
                <x-status-badge :status="$booking->proof_status" />
            @endif
        </div>
    </div>

    <div class="grid gap-8 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <section class="rounded-lg border border-saas-border bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-saas-navy mb-6 flex items-center gap-2">
                    <i data-lucide="user" class="w-5 h-5 text-saas-navy"></i>
                    Customer and Service
                </h2>
                <dl class="mt-5 grid gap-4 md:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Customer</dt>
                        <dd class="mt-1 font-semibold text-saas-navy">{{ $booking->user->name }}</dd>
                        <dd class="mt-1 text-sm text-saas-navy-muted">{{ $booking->user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Service charge</dt>
                        <dd class="mt-1 font-semibold text-saas-navy">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Awaiting confirmation' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Duration</dt>
                        <dd class="mt-1 text-saas-navy-muted">{{ $booking->service->duration }} minutes</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Submitted</dt>
                        <dd class="mt-1 text-saas-navy-muted">{{ $booking->created_at->format('M d, Y') }}</dd>
                    </div>
                </dl>
                <div class="mt-6 border-t border-saas-border pt-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Customer notes</p>
                    <p class="mt-2 leading-7 text-saas-navy-muted">{{ $booking->notes ?: 'No notes provided.' }}</p>
                </div>
            </section>

            @if($booking->proof_image)
                <section class="rounded-lg border border-saas-border bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-saas-navy mb-4">Proof of Work</h2>
                    @if($booking->proof_status)
                        <div class="mt-3"><x-status-badge :status="$booking->proof_status" /></div>
                    @endif
                    <img src="{{ $booking->proofImageUrl() }}" alt="Proof of completed work" class="mt-5 max-h-[420px] w-full rounded-lg border border-saas-border object-contain">
                    @if($booking->proof_review_note)
                        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4">
                            <p class="text-sm font-semibold text-red-800">Admin sent this proof back</p>
                            <p class="mt-2 text-sm leading-6 text-red-800">{{ $booking->proof_review_note }}</p>
                        </div>
                    @endif
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            @if(! $paymentApproved && $booking->status === 'pending')
                <section class="rounded-lg border border-amber-200 bg-amber-50 p-6 shadow-sm">
                    <h2 class="text-xl font-bold text-saas-orange">Waiting for Admin Payment Approval</h2>
                    <p class="mt-3 leading-7 text-saas-orange-dark">You can view this booking now, but actions are locked until the admin approves the payment receipt.</p>
                </section>
            @elseif($awaitingProviderResponse)
                <section class="rounded-lg border border-saas-border bg-white p-6 shadow-sm">
                    <h2 class="text-xl font-bold text-saas-navy">Respond to Approved Job</h2>
                    <form method="POST" action="{{ route('provider.bookings.accept', $booking) }}" class="mt-5">
                        @csrf
                        @method('PATCH')
                        <textarea name="provider_note" rows="3" placeholder="Optional note for this job" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy focus:border-saas-navy focus:ring-saas-navy"></textarea>
                        <button class="mt-3 w-full rounded-md border border-saas-navy bg-saas-navy px-4 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Accept Job</button>
                    </form>
                    <form method="POST" action="{{ route('provider.bookings.reject', $booking) }}" class="mt-5 border-t border-saas-border pt-5">
                        @csrf
                        @method('PATCH')
                        <textarea name="provider_note" rows="3" required placeholder="Reason for rejection" class="w-full rounded-md border border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy focus:border-saas-navy focus:ring-saas-navy">{{ old('provider_note') }}</textarea>
                        @error('provider_note')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                        <button class="mt-3 w-full rounded-md border border-red-700 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">Reject Job</button>
                    </form>
                </section>
            @elseif($canUpdateJob)
                <section class="rounded-lg border border-saas-border bg-white p-6 shadow-sm">
                    <h2 class="text-xl font-bold text-saas-navy tracking-tight">Update Job</h2>
                    <form method="POST" action="{{ route('provider.bookings.status.update', $booking) }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="status" class="block text-sm font-medium text-saas-navy-muted">Job status</label>
                            <select id="status" name="status" class="mt-2 min-h-11 w-full rounded-md border-saas-border-strong bg-white px-4 py-2.5 text-saas-navy focus:border-saas-navy focus:ring-saas-navy">
                                <option value="approved" @selected($booking->status === 'approved')>Approved</option>
                                <option value="in_progress" @selected($booking->status === 'in_progress')>In Progress</option>
                                <option value="completed">Submit Completion Proof</option>
                            </select>
                        </div>
                        <div>
                            <label for="proof_image" class="block text-sm font-medium text-saas-navy-muted">Proof image</label>
                            <input id="proof_image" name="proof_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="mt-2 w-full rounded-md border border-dashed border-saas-border bg-saas-bg px-4 py-4 text-sm file:mr-4 file:border-0 file:bg-saas-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
                            <p class="mt-2 text-xs text-saas-navy-muted">Required when submitting completion proof or resubmitting rejected proof.</p>
                            @error('proof_image')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="provider_note" class="block text-sm font-medium text-saas-navy-muted">Provider note</label>
                            <textarea id="provider_note" name="provider_note" rows="3" class="mt-2 w-full rounded-md border border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">{{ old('provider_note', $booking->provider_note) }}</textarea>
                        </div>
                        <button class="w-full rounded-md border border-saas-navy bg-saas-navy px-4 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Save Update</button>
                    </form>
                </section>
            @elseif($booking->status === 'completion_review')
                <section class="rounded-lg border border-violet-200 bg-violet-50 p-6 shadow-sm">
                    <h2 class="text-xl font-bold text-saas-navy">Waiting for Admin Proof Review</h2>
                    <p class="mt-3 leading-7 text-saas-navy-muted">Your proof has been submitted. Admin will approve completion or send it back with a note.</p>
                </section>
            @endif

            <section class="rounded-lg border border-saas-border bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-saas-navy mb-4">Provider Notes</h2>
                <p class="mt-3 leading-7 text-saas-navy-muted">{{ $booking->provider_note ?: 'No provider note yet.' }}</p>
                @if($booking->provider_responded_at)
                    <p class="mt-3 text-xs text-saas-navy-muted">Responded {{ $booking->provider_responded_at->diffForHumans() }}</p>
                @endif
                @if($booking->completed_at)
                    <p class="mt-1 text-xs text-saas-navy-muted">Completed {{ $booking->completed_at->diffForHumans() }}</p>
                @endif
                @if($booking->proof_submitted_at)
                    <p class="mt-1 text-xs text-saas-navy-muted">Proof submitted {{ $booking->proof_submitted_at->diffForHumans() }}</p>
                @endif
                @if($booking->proof_reviewed_at)
                    <p class="mt-1 text-xs text-saas-navy-muted">Proof reviewed {{ $booking->proof_reviewed_at->diffForHumans() }}</p>
                @endif
            </section>

            <a href="{{ route('provider.bookings.index') }}" class="inline-flex rounded-md border border-saas-border-strong px-5 py-2.5 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to bookings</a>
        </aside>
    </div>
</section>
@endsection
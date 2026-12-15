@extends('layouts.app')

@section('content')
@php
    // Resolve guards explicitly: the default guard changes while a provider is
    // authenticated, so auth()->user() must not be assumed to be a web user.
    $webUser = auth()->guard('web')->user();
    $isAdmin = $webUser !== null && $webUser->isAdmin();
    $customerName = $booking->user?->name ?? ($booking->customer_name ?: 'Guest customer');
@endphp

<section class="mx-auto max-w-5xl">
    <div class="border-b border-saas-border pb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Booking detail</p>
        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-5xl font-semibold tracking-tight text-saas-navy">{{ $booking->service->name }}</h1>
                <p class="mt-4 text-saas-navy-muted">Booked by {{ $customerName }}</p>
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

    <!-- Payment information -->
    @if($booking->payment_status !== 'paid')
        <section class="rounded-lg border border-saas-border p-6 shadow-sm bg-saas-bg">
            <h2 class="text-lg font-bold text-saas-navy mb-4">Payment</p>
            <div class="flex flex-col items-center justify-center py-8">
                <div class="w-full bg-white rounded-lg border border-saas-border p-6 shadow-sm">
                    <p class="text-center text-sm font-semibold text-saas-navy">Use the secure payment link to complete payment. Do not share your tracking code with third parties.</p>
                </div>
                <p class="mt-4 text-saas-navy font-semibold">Amount due: ₹{{ $booking->total_amount }}</p>
            </div>
        </section>
        @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_360px]">
        <div>
            <dl class="grid gap-4 md:grid-cols-2">
                <div class="border border-saas-border rounded-lg p-6 bg-white">
                    <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Date</dt>
                    <dd class="mt-3 text-2xl font-semibold">{{ $booking->booking_date->format('M d, Y') }}</dd>
                </div>
                <div class="border border-saas-border rounded-lg p-6 bg-white">
                    <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Time</dt>
                    <dd class="mt-3 text-2xl font-semibold">{{ substr($booking->booking_time, 0, 5) }}</dd>
                </div>
                <div class="border border-saas-border rounded-lg p-6 bg-white">
                    <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Service charge</dt>
                    <dd class="mt-3 text-2xl font-semibold">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Awaiting confirmation' }}</dd>
                </div>
                <div class="border border-saas-border rounded-lg p-6 bg-white">
                    <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Duration</dt>
                    <dd class="mt-3 text-2xl font-semibold">{{ $booking->service->duration }} minutes</dd>
                </div>
            </dl>

            <div class="mt-6 border border-saas-border rounded-lg p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Notes</h2>
                <p class="mt-3 leading-7 text-saas-navy-muted">{{ $booking->notes ?: 'No notes provided.' }}</p>
            </div>

            {{-- Customer submission: everything the applicant filled in and uploaded --}}
            @if($isAdmin)
                <div class="mt-6 border border-saas-border rounded-lg p-6 shadow-sm" data-testid="customer-submission">
                    <h2 class="text-sm font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Customer Submission</h2>

                    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-saas-navy-muted">Describe Specific Work</dt>
                            <dd class="mt-1 leading-7 text-saas-navy">{{ $booking->work_description ?: 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-saas-navy-muted">Other Work</dt>
                            <dd class="mt-1 leading-7 text-saas-navy">{{ $booking->other_work ?: 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-saas-navy-muted">Customer Notes</dt>
                            <dd class="mt-1 leading-7 text-saas-navy">{{ $booking->customer_notes ?: 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-saas-navy-muted">WhatsApp Number</dt>
                            <dd class="mt-1 text-saas-navy">{{ $booking->whatsapp_number ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-saas-navy-muted">WhatsApp Updates</dt>
                            <dd class="mt-1 text-saas-navy">{{ $booking->notification_opt_in ? 'Opted in' : 'Not opted in' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-saas-navy-muted">Submitted to Desk</dt>
                            <dd class="mt-1 text-saas-navy">{{ $booking->customer_submitted_at ? $booking->customer_submitted_at->format('d M Y, H:i') : 'Waiting for customer' }}</dd>
                        </div>
                    </dl>

                    <h3 class="mt-6 text-sm font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Uploaded Documents</h3>
                    @if($booking->documents->isNotEmpty())
                        <ul class="mt-3 space-y-2">
                            @foreach($booking->documents as $document)
                                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-saas-border bg-saas-bg px-3 py-2 text-sm">
                                    <span class="font-medium text-saas-navy">{{ $document->document_label }}</span>
                                    <span class="text-xs text-saas-navy-muted">{{ $document->original_name }}</span>
                                    @if($document->url())
                                        <a href="{{ $document->url() }}" target="_blank" class="text-xs font-semibold text-saas-orange-text underline-offset-2 hover:underline">Open</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-sm text-saas-navy-muted">No documents uploaded.</p>
                    @endif

                    @if($booking->payment_screenshot_path)
                        <h3 class="mt-6 text-sm font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Payment Screenshot</h3>
                        <p class="mt-2 text-sm text-saas-navy-muted">Submitted: {{ optional($booking->payment_screenshot_submitted_at)->format('d M Y, H:i') ?? '—' }}</p>
                        <a href="{{ $booking->paymentScreenshotUrl() }}" target="_blank" class="mt-2 inline-flex items-center rounded-md border border-saas-navy px-4 py-2 text-sm font-bold text-saas-navy hover:bg-saas-navy hover:text-white">Open Payment Screenshot</a>
                    @endif
                </div>
            @endif

            @if($booking->provider)
                <div class="mt-6 rounded-lg border border-saas-border bg-white p-6 shadow-sm">
                    <div class="flex gap-4">
                        <img src="{{ $booking->provider->profileImageUrl() }}" alt="{{ $booking->provider->name }}" class="h-16 w-16 rounded-full object-cover">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-semibold tracking-tight text-saas-navy">{{ $booking->provider->name }}</h2>
                                <x-status-badge :status="$booking->provider->status" />
                            </div>
                            <p class="mt-1 text-sm text-saas-navy-muted">{{ $booking->provider->specialization }}</p>
                            <p class="mt-1 text-xs text-saas-navy-muted">{{ $booking->provider->email }} · {{ $booking->provider->phone }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @if($booking->provider_note || $booking->proof_image)
                <div class="mt-6 rounded-lg border border-saas-border bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-semibold uppercase tracking-[0.18em] text-saas-navy-muted">Provider update</h2>
                    @if($booking->proof_status)
                        <div class="mt-3"><x-status-badge :status="$booking->proof_status" /></div>
                    @endif
                    @if($booking->provider_note)
                        <p class="mt-3 leading-7 text-saas-navy-muted">{{ $booking->provider_note }}</p>
                    @endif
                    @if($booking->proof_image)
                        <img src="{{ $booking->proofImageUrl() }}" alt="Proof of completed work" class="mt-5 max-h-96 w-full rounded-lg border border-saas-border object-contain">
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

            @if(! $isAdmin && $booking->payment_status === 'rejected')
                <form method="POST" action="{{ route('bookings.receipt.update', $booking) }}" enctype="multipart/form-data" class="mt-6 border border-saas-border bg-white p-6">
                    @csrf
                    @method('PATCH')
                    <h2 class="text-xl font-semibold">Re-upload payment receipt</h2>
                    <p class="mt-2 text-sm leading-6 text-saas-navy-muted">Your previous receipt was rejected. Upload a new JPG, JPEG, PNG, or PDF receipt under 1 MB to send it back for review.</p>
                    <input id="receipt-reupload" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required data-receipt-input class="mt-5 w-full border border-dashed border-saas-border bg-saas-bg px-4 py-4 text-sm file:mr-4 file:border-0 file:bg-saas-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
                    @include('partials.receipt-upload-preview', ['inputId' => 'receipt-reupload', 'submitSelector' => '[data-receipt-reupload-submit]'])
                    @error('receipt')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                    <button data-receipt-reupload-submit class="mt-5 border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Submit new receipt</button>
                </form>
            @endif
        </div>

        <aside class="h-fit border border-saas-border bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold text-saas-navy">Payment receipt</h2>
            <p class="mt-2 text-sm text-saas-navy-muted">Uploaded receipt for this booking.</p>

            <div class="mt-5">
                @if($receiptUrl && $isReceiptImage)
                    <p class="mb-3 text-sm font-semibold text-saas-navy-muted">Image receipt</p>
                    <img src="{{ $receiptUrl }}" alt="Payment receipt" class="max-h-96 w-full border border-saas-border object-contain">
                    <a href="{{ $receiptUrl }}" target="_blank" class="mt-4 inline-flex border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">Open image</a>
                @elseif($receiptUrl)
                    <div class="border border-saas-border rounded-lg bg-saas-bg p-6 text-center">
                        <p class="text-sm font-semibold text-saas-navy-muted">PDF receipt</p>
                        <p class="mt-2 font-semibold text-saas-navy">PDF receipt uploaded</p>
                        <a href="{{ $receiptUrl }}" target="_blank" class="mt-4 inline-flex border border-saas-navy px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-white hover:text-saas-navy">Open / Download PDF</a>
                    </div>
                @else
                    <div class="border border-dashed border-saas-border-strong bg-saas-bg p-6 text-center text-saas-navy-muted">No receipt uploaded.</div>
                @endif
            </div>

            @if($isAdmin)
                <div class="mt-6 border-t border-saas-border pt-4 text-xs text-saas-navy-muted space-y-1">
                    <p><span class="font-semibold">Configured:</span> {{ $setting && $setting->activeyn ? 'Yes (active setting found)' : 'No active setting saved' }}</p>
                    <p class="mt-1"><span class="font-semibold">Mailer:</span> dynamic_smtp (falls back to default mailer when not configured)</p>
                    <p class="mt-1"><span class="font-semibold">Current default mailer (.env):</span> {{ config('mail.default') }}</p>
                </div>
                <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" data-confirm-delete data-confirm-title="Delete booking?" data-confirm-message="Delete this booking? This action cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full border border-red-700 bg-red-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-red-50">Delete booking</button>
                </form>
            @endif
        </aside>
    </div>

    <div class="mt-8">
        <a href="{{ $isAdmin ? route('admin.bookings.index') : route('bookings.index') }}" class="border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back</a>
    </div>
</section>
@endsection
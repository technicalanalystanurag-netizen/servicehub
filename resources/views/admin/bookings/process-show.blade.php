@extends('layouts.app')

@section('content')
@php
    // Fixed-price bookings get an auto-accepted quotation (v1) via
    // BookingObserver, so $booking->quotation can point at an older accepted
    // version while a newer draft/sent revision exists. The management link
    // must always open the latest version.
    $latestQuotation = $booking->quotations()->latest('version')->first() ?? $booking->quotation;

    // Guest bookings have no linked account, so the customer card falls back
    // to the values captured on the booking itself and only renders an email
    // line when an email is actually available.
    $customerDisplayName = $booking->user?->name ?? $booking->customer_name;
    $customerDisplayEmail = $booking->user?->email ?? $booking->customer_email;
@endphp
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-saas-navy">Booking Processing</h1>
            <p class="text-saas-slate">Track ID: <span class="font-mono font-bold text-saas-orange">{{ $booking->tracking_code }}</span></p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.bookings.process') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to List</a>
        </div>
    </div>
</section>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Booking Info Cards -->
    <div class="grid gap-4 md:grid-cols-4 mb-8">
        <div class="border border-saas-border rounded-lg p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">Tracking Code</p>
            <p class="text-xl font-mono font-bold text-saas-navy mt-1" data-testid="booking-tracking-code">{{ $booking->tracking_code }}</p>
        </div>
        <div class="border border-saas-border rounded-lg p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">Customer</p>
            <p class="text-xl font-semibold text-saas-navy mt-1" data-testid="booking-customer-name">{{ $customerDisplayName }}</p>
            @if($customerDisplayEmail)
                <p class="text-sm text-saas-slate" data-testid="booking-customer-email">{{ $customerDisplayEmail }}</p>
            @endif
        </div>
        <div class="border border-saas-border rounded-lg p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">Service</p>
            <p class="text-xl font-semibold text-saas-navy mt-1">{{ $booking->service->name }}</p>
            <p class="text-sm text-saas-slate mt-1">{{ $booking->booking_date }} at {{ $booking->booking_time }}</p>
        </div>
        <div class="border border-saas-border rounded-lg p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">Service Charge</p>
            <p class="text-xl font-semibold text-saas-navy mt-1">₹{{ number_format((float) $booking->total_amount, 2) }}</p>
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3 mb-8">
        <!-- Payment Status -->
        <div class="rounded-lg border border-saas-border p-6 shadow-sm">
            <h3 class="text-lg font-bold text-saas-navy mb-4">Payment Status</h3>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold
                    @if($booking->payment_status === 'paid') bg-saas-green/10 text-saas-emerald border border-saas-emerald/20
                    @elseif($booking->payment_status === 'pending_review') bg-saas-orange/10 text-saas-orange
                    @elseif($booking->payment_status === 'failed') bg-saas-red/10 text-saas-rose
                    @else bg-saas-gray/10 text-saas-gray @endif
                ">
                    {{ ucfirst(str_replace('_', ' ', $booking->payment_status ?? 'Pending')) }}
                </span>
            </div>
            <p class="mt-3 text-saas-slate">
                @if($booking->payment_status === 'paid')
                    Payment has been confirmed. Awaiting admin action.
                @elseif($booking->payment_status === 'payment_pending')
                    Waiting for payment verification.
                @else
                    Payment not yet initiated.
                @endif
            </p>
        </div>

        <!-- Workflow Status -->
        <div class="rounded-lg border border-saas-border p-6 shadow-sm">
            <h3 class="text-lg font-bold text-saas-navy mb-4">Workflow Status</h3>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold
                    @if($booking->status === 'completed') bg-saas-green/10 text-saas-emerald border border-saas-emerald/20
                    @elseif($booking->status === 'in_progress') bg-saas-blue/10 text-saas-blue
                    @elseif($booking->status === 'completion_review') bg-saas-violet/10 text-saas-violet
                    @elseif($booking->status === 'rejected') bg-saas-red/10 text-saas-rose
                    @else bg-saas-gray/100 text-white @endif
                    " data-testid="booking-workflow-status">
                    {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                </span>
            </div>
        </div>

        <!-- Estimated Completion -->
        <div class="rounded-lg border border-saas-border p-6 shadow-sm">
            <h3 class="text-lg font-bold text-saas-navy mb-4">Estimated Completion</h3>
            <form method="POST" action="{{ route('admin.bookings.process.update', $booking) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <div class="flex items-center gap-3">
                    <label for="estimated_completion_at" class="sr-only">Estimated Completion</label>
                    <input id="estimated_completion_at" type="datetime-local" name="estimated_completion_at"
                        value="{{ old('estimated_completion_at', optional($booking->estimated_completion_at)->format('Y-m-d\H:i')) }}"
                        class="flex-1 border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">
                    <button class="rounded-md border border-saas-navy bg-saas-navy px-4 py-2 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Update</button>
                </div>
                @if($booking->estimated_completion_at)
                <p class="text-xs text-saas-slate">Scheduled: {{ $booking->estimated_completion_at->format('d M Y, H:i') }}</p>
                @endif
            </form>
        </div>

        <!-- Admin Notes (read-only audit trail; completion notes are appended on completion) -->
        <div class="rounded-lg border border-saas-border p-6 shadow-sm">
            <h3 class="text-lg font-bold text-saas-navy mb-4">Admin Notes</h3>
            <label for="admin_notes" class="sr-only">Admin Notes</label>
            <textarea id="admin_notes" rows="4" readonly class="w-full border-saas-border rounded-md px-4 py-2 text-sm text-saas-navy bg-saas-bg">{{ $booking->admin_notes ?: '' }}</textarea>
        </div>
    </div>

    <!-- Quotation -->
    <div class="rounded-lg border border-saas-border p-6 shadow-sm mb-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-5">
            <div>
                <h2 class="text-lg font-bold text-saas-navy">Quotation</h2>
                <p class="text-sm text-saas-slate">Government fees are ledgered separately and never become Digital Cafe revenue.</p>
            </div>
            @if($latestQuotation)
                <div class="flex items-center gap-3">
                    <span class="text-sm text-saas-slate">Current: <span class="font-mono font-semibold text-saas-navy">{{ $latestQuotation->reference_number }}</span></span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-saas-orange/10 text-saas-orange border border-saas-orange/20">{{ ucfirst(str_replace('_', ' ', $latestQuotation->status)) }}</span>
                    <a href="{{ route('admin.quotations.show', $latestQuotation) }}" class="rounded-md border border-saas-navy bg-saas-navy px-4 py-2 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Manage Quotation</a>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.quotations.store', $booking) }}">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="service_description" class="block text-sm font-medium text-saas-navy mb-1">Service Description</label>
                    <textarea id="service_description" name="service_description" rows="3" required class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">{{ old('service_description', $booking->service->name) }}</textarea>
                    @error('service_description') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="government_fee" class="block text-sm font-medium text-saas-navy mb-1">Government Fee (₹)</label>
                    <input id="government_fee" type="number" step="0.01" min="0" name="government_fee" value="{{ old('government_fee', '0.00') }}" required class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">
                    @error('government_fee') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cafe_service_charge" class="block text-sm font-medium text-saas-navy mb-1">Digital Cafe Service Charge (₹)</label>
                    <input id="cafe_service_charge" type="number" step="0.01" min="0" name="cafe_service_charge" value="{{ old('cafe_service_charge', number_format((float) $booking->total_amount, 2, '.', '')) }}" required class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">
                    @error('cafe_service_charge') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="additional_charges" class="block text-sm font-medium text-saas-navy mb-1">Additional Charges (₹)</label>
                    <input id="additional_charges" type="number" step="0.01" min="0" name="additional_charges" value="{{ old('additional_charges', '0.00') }}" class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">
                    @error('additional_charges') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tax_amount" class="block text-sm font-medium text-saas-navy mb-1">Tax Amount (₹)</label>
                    <input id="tax_amount" type="number" step="0.01" min="0" name="tax_amount" value="{{ old('tax_amount', '0.00') }}" class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">
                    @error('tax_amount') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="discount_amount" class="block text-sm font-medium text-saas-navy mb-1">Discount (₹)</label>
                    <input id="discount_amount" type="number" step="0.01" min="0" name="discount_amount" value="{{ old('discount_amount', '0.00') }}" class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">
                    @error('discount_amount') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="valid_until" class="block text-sm font-medium text-saas-navy mb-1">Valid Until</label>
                    <input id="valid_until" type="date" name="valid_until" value="{{ old('valid_until', now()->addDays(7)->toDateString()) }}" required class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">
                    @error('valid_until') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="processing_notes" class="block text-sm font-medium text-saas-navy mb-1">Processing Notes</label>
                    <textarea id="processing_notes" name="processing_notes" rows="2" class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">{{ old('processing_notes') }}</textarea>
                    @error('processing_notes') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="terms" class="block text-sm font-medium text-saas-navy mb-1">Customer Terms</label>
                    <textarea id="terms" name="terms" rows="2" class="w-full border-saas-border rounded-md px-4 py-2.5 text-sm text-saas-navy focus:border-saas-navy focus:ring-saas-navy">{{ old('terms') }}</textarea>
                    @error('terms') <p class="text-xs text-saas-rose mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-5 flex items-center gap-3">
                <button type="submit" class="rounded-md border border-saas-navy bg-saas-navy px-6 py-2.5 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Create Quotation</button>
                <p class="text-xs text-saas-slate">Creates a new draft version. The current quotation is left unchanged.</p>
            </div>
        </form>
    </div>

    <!-- Payment Screenshot / Ticket Details -->
    <div class="rounded-lg border border-saas-border p-6 shadow-sm mb-8">
        <h2 class="text-lg font-bold text-saas-navy mb-4">Customer Payment Screenshot</h2>
        @if($booking->payment_screenshot_path)
            <p class="text-sm text-saas-slate mb-3">Submitted: {{ optional($booking->payment_screenshot_submitted_at)->format('d M Y, H:i') ?? '—' }}</p>
            @if($booking->paymentScreenshotUrl())
                <a href="{{ $booking->paymentScreenshotUrl() }}" target="_blank" class="inline-flex items-center rounded-md border border-saas-navy px-4 py-2 text-sm font-bold text-saas-navy hover:bg-saas-navy hover:text-white">Open Payment Screenshot</a>
            @else
                <p class="text-sm text-saas-rose">The encrypted evidence record is unavailable for this booking.</p>
            @endif
        @else
            <p class="text-sm text-saas-slate">No payment screenshot uploaded by customer yet.</p>
        @endif
    </div>

    <!-- Customer Submission: everything the applicant filled in and uploaded -->
    <div class="rounded-lg border border-saas-border p-6 shadow-sm mb-8">
        <h2 class="text-lg font-bold text-saas-navy mb-4">Customer Submission</h2>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">Describe Specific Work</p>
                <p class="mt-1 text-sm text-saas-navy">{{ $booking->work_description ?: 'Not provided' }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">Other Work</p>
                <p class="mt-1 text-sm text-saas-navy">{{ $booking->other_work ?: 'Not provided' }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">Additional Notes</p>
                <p class="mt-1 text-sm text-saas-navy">{{ $booking->customer_notes ?: 'Not provided' }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">WhatsApp Number</p>
                <p class="mt-1 text-sm text-saas-navy">{{ $booking->whatsapp_number ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">WhatsApp Updates</p>
                <p class="mt-1 text-sm text-saas-navy">{{ $booking->notification_opt_in ? 'Opted in' : 'Not opted in' }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-saas-navy-muted">Submitted to Desk</p>
                <p class="mt-1 text-sm text-saas-navy">{{ $booking->customer_submitted_at ? $booking->customer_submitted_at->format('d M Y, H:i') : 'Waiting for customer' }}</p>
            </div>
        </div>

        <h3 class="mt-6 text-sm font-bold uppercase tracking-widest text-saas-navy-muted">Uploaded Documents</h3>
        @if($booking->documents->isNotEmpty())
            <ul class="mt-3 space-y-2">
                @foreach($booking->documents as $document)
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-saas-border bg-saas-bg px-3 py-2 text-sm">
                        <span class="font-medium text-saas-navy">{{ $document->document_label }}</span>
                        <span class="text-xs text-saas-slate">{{ $document->original_name }}</span>
                        @if($document->url())
                            <a href="{{ $document->url() }}" target="_blank" class="text-xs font-bold text-saas-orange-text underline-offset-2 hover:underline">Open</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-3 text-sm text-saas-slate">No documents uploaded.</p>
        @endif
    </div>

    <!-- Action Buttons -->
    <div class="flex flex-wrap gap-3 mb-8 items-start">
        @if(in_array($booking->status, ['approved', 'in_progress']))
        <form method="POST" action="{{ route('admin.requests.progress', $booking) }}" class="rounded-lg border border-saas-border p-4 bg-saas-bg">
            @csrf
            @method('PATCH')
            <p class="text-sm font-semibold text-saas-navy mb-2">Start / Update Work</p>
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="start_estimated_completion_at" class="block text-xs text-saas-slate mb-1">Estimated completion</label>
                    <input id="start_estimated_completion_at" type="datetime-local" name="estimated_completion_at" value="{{ old('estimated_completion_at', optional($booking->estimated_completion_at ?: now()->addHours(24))->format('Y-m-d\TH:i')) }}" class="border-saas-border rounded-md px-3 py-2 text-sm text-saas-navy">
                </div>
                <div>
                    <label for="start_note" class="block text-xs text-saas-slate mb-1">Note to log (optional)</label>
                    <input id="start_note" name="note" type="text" class="w-72 border-saas-border rounded-md px-3 py-2 text-sm text-saas-navy" placeholder="Work started / ETA note">
                </div>
                <button type="submit" class="border border-saas-blue bg-saas-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white hover:text-saas-blue">{{ $booking->status === 'in_progress' ? 'Update ETA / Notify' : 'Start Work & Notify User' }}</button>
            </div>
            @if($booking->work_started_at)
                <p class="mt-2 text-xs text-saas-slate">Work started: {{ $booking->work_started_at->format('d M Y, H:i') }}</p>
            @endif
        </form>
        @endif

        @if($booking->status !== 'completed')
        <form method="POST" action="{{ route('admin.bookings.process.complete', $booking) }}" class="inline">
            @csrf
            @method('PATCH')
            <div class="flex items-center gap-3">
                <label for="completion_notes" class="sr-only">Completion Notes (Optional)</label>
                <textarea id="completion_notes" name="completion_notes" rows="3" class="w-96 border-saas-border rounded-md px-4 py-2.5 text-sm focus:border-saas-navy focus:ring-saas-navy" placeholder="Add completion notes (optional)"></textarea>
                <button type="submit" class="border border-saas-green bg-saas-green px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-green">Mark Complete</button>
            </div>
        </form>
        @else
        <button class="border border-saas-green bg-saas-green px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-green" disabled>
            Completed
        </button>
        @endif
    </div>

</div>

@endsection

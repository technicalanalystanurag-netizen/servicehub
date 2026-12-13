@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Service request</p>
            <h1 class="mt-2 max-w-3xl font-display text-4xl font-semibold tracking-tight text-saas-navy">Request {{ $service->hindi_name ?? $service->name }}</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Send a request to Digital Cafe for operator review. This does not file an application with a government portal.</p>
        </div>
        <a href="{{ route('services.catalog') }}" class="inline-flex items-center justify-center bg-white border border-saas-border text-saas-navy font-semibold rounded-xl hover:bg-saas-bg transition px-5 py-2.5">
            Browse All Services
        </a>
    </div>
</section>

<form method="POST" action="{{ route('services.apply.store', $service) }}" enctype="multipart/form-data">
    @csrf

    <div class="mx-auto max-w-6xl">
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-saas-danger/30 bg-saas-danger/5 p-4 text-sm text-saas-danger" role="alert" aria-live="assertive">
                <p class="font-semibold">Please review the following before submitting:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="mb-6 rounded-xl border border-saas-warning/30 bg-saas-warning/10 p-4 text-sm leading-6 text-saas-navy" role="note">
            Your request is not an official application. The operator will confirm applicant-specific documents and any official-portal steps; you review and authorize information before it is submitted.
        </div>

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
            <div class="space-y-8">
        <!-- Customer Details -->
        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6 md:p-8">
            <h2 class="font-display text-lg font-semibold text-saas-navy mb-1">Applicant Details</h2>
            <p class="text-sm text-saas-slate mb-4">Enter your personal information</p>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="customer-name" class="block text-sm font-medium text-saas-navy mb-1">Full Name <span class="text-saas-danger">*</span></label>
                    <input id="customer-name" type="text" name="customer_name" value="{{ old('customer_name') }}" autocomplete="name" required
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </div>
                <div>
                    <label for="whatsapp-number" class="block text-sm font-medium text-saas-navy mb-1">WhatsApp Number <span class="text-saas-danger">*</span></label>
                    <input id="whatsapp-number" type="tel" name="whatsapp_number" value="{{ old('whatsapp_number') }}" autocomplete="tel" inputmode="tel" placeholder="Enter your number" required
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </div>
                <div>
                    <label for="customer-email" class="block text-sm font-medium text-saas-navy mb-1">Email Address</label>
                    <input id="customer-email" type="email" name="customer_email" value="{{ old('customer_email') }}" autocomplete="email"
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    <p class="mt-1 text-xs text-saas-slate">Optional: For email confirmation & receipt</p>
                </div>
            </div>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label for="booking-date" class="block text-sm font-medium text-saas-navy mb-1">Booking Date <span class="text-saas-danger">*</span></label>
                    <input id="booking-date" type="date" name="booking_date" value="{{ old('booking_date') ?? now()->format('Y-m-d') }}" required
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </div>
                <div>
                    <label for="booking-time" class="block text-sm font-medium text-saas-navy mb-1">Booking Time <span class="text-saas-danger">*</span></label>
                    <input id="booking-time" type="time" name="booking_time" value="{{ old('booking_time') ?? '10:00' }}" required
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </div>
            </div>

            <div class="mt-4">
                <label for="customer-notes" class="block text-sm font-medium text-saas-navy mb-1">Additional Notes (Optional)</label>
                <textarea id="customer-notes" name="customer_notes" rows="3"
                    class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">{{ old('customer_notes') }}</textarea>
                <p class="mt-1 text-xs text-saas-slate">Any special instructions for the operator?</p>
            </div>
        </div>

        <!-- Document Uploads -->
        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6 md:p-8">
            <h2 class="font-display text-lg font-semibold text-saas-navy mb-1">Supporting documents (optional)</h2>
            <p class="text-sm text-saas-slate mb-4">Only upload documents requested for your service after reviewing the privacy notice. Photos or PDFs, max 25MB each.</p>

            @php
            $docTypes = [
                'aadhaar' => 'Aadhaar Card / ID Proof',
                'photo' => 'Passport Size Photo',
                'signature' => 'Candidate Signature',
                'marksheet' => 'Marksheet / Certificate',
                'other' => 'Other Document / PDF',
            ];
            @endphp

            <div class="space-y-4">
                @foreach($docTypes as $key => $label)
                    <div class="border border-saas-border rounded-xl p-4 hover:border-saas-border-strong transition">
                        <div class="flex justify-between items-start mb-2">
                            <label for="document-{{ $key }}" class="font-medium text-saas-navy">{{ $label }}</label>
                            <span class="text-xs text-saas-slate">Photo or PDF</span>
                        </div>
                        <input id="document-{{ $key }}" type="file" name="documents[{{ $key }}]" accept="image/*,.pdf"
                            class="block w-full text-sm text-saas-slate file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-saas-bg file:text-saas-navy hover:file:bg-saas-border cursor-pointer">
                    </div>
                @endforeach
            </div>

            <p class="mt-3 text-xs text-saas-slate">
                Tip: Take clear photos in good lighting. Make sure all text is readable.
            </p>
        </div>

        <!-- Submit -->
        <div class="bg-saas-navy p-6 rounded-2xl">
            <button type="submit"
                class="w-full bg-saas-orange hover:bg-saas-orange-dark text-white py-3 px-6 text-lg font-semibold rounded-xl transition flex justify-center items-center gap-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                <i data-lucide="send" class="w-5 h-5"></i> Send service request
            </button>
            <p class="mt-3 text-xs text-saas-slate-light text-center">
                You will receive a tracking code after the service request is recorded.
            </p>
        </div>
            </div>

            <aside class="space-y-5 lg:sticky lg:top-28">
                <section class="rounded-2xl border border-saas-border bg-white p-6 shadow-sm" aria-labelledby="application-summary-title">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-saas-orange">Your service</p>
                    <h2 id="application-summary-title" class="mt-2 font-display text-xl font-semibold text-saas-navy">{{ $service->hindi_name ?? $service->name }}</h2>
                    @if($service->description)
                        <p class="mt-3 text-sm leading-6 text-saas-slate">{{ $service->description }}</p>
                    @endif
                    <div class="mt-5 border-t border-saas-border pt-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-saas-slate">Digital Cafe service charge</span>
                            <span class="font-display text-lg font-bold text-saas-navy">₹{{ number_format((float) $service->cafe_service_charge, 2) }}</span>
                        </div>
                        <p class="mt-2 text-xs leading-5 text-saas-slate">
                            Official government fee:
                            @if($service->hasVerifiedGovernmentFee())
                                ₹{{ number_format((float) $service->government_fee, 2) }} (paid separately to the official portal)
                            @else
                                {{ $service->government_fee_note ?: 'Varies; check the official portal.' }}
                            @endif
                        </p>
                        <p class="mt-2 text-xs leading-5 text-saas-slate">
                            Applicable tax:
                            @if($service->hasVerifiedTaxAmount())
                                ₹{{ number_format((float) $service->tax_amount, 2) }}
                            @else
                                Pending verification
                            @endif
                        </p>
                        <p class="mt-2 text-xs leading-5 text-saas-slate">{{ $service->tax_treatment_note ?: 'Tax treatment has not been verified.' }}</p>
                        <p class="mt-2 text-xs font-semibold leading-5 text-saas-navy">
                            Total payable:
                            @if($service->totalPayable() !== null)
                                ₹{{ number_format($service->totalPayable(), 2) }} (official fees may be paid separately)
                            @else
                                Pending verification
                            @endif
                        </p>
                    </div>
                </section>

                <section class="rounded-2xl border border-saas-border bg-saas-bg p-6" aria-labelledby="application-steps-title">
                    <h2 id="application-steps-title" class="font-display text-base font-semibold text-saas-navy">What happens next?</h2>
                    <ol class="mt-4 space-y-4 text-sm text-saas-slate">
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-saas-navy text-xs font-bold text-white">1</span><span>Share your details and required documents.</span></li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-saas-navy text-xs font-bold text-white">2</span><span>An operator reviews your request and follows up if needed.</span></li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-saas-navy text-xs font-bold text-white">3</span><span>Use your tracking code to check the application status.</span></li>
                    </ol>
                    <a href="{{ route('orders.track') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-saas-orange hover:text-saas-orange-dark">
                        Track an existing request
                        <i data-lucide="arrow-up-right" class="h-4 w-4" aria-hidden="true"></i>
                    </a>
                </section>
            </aside>
        </div>
    </div>
</form>
@endsection
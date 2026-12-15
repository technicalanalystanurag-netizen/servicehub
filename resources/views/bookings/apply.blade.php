@extends('layouts.app')

@php
    /** Map a validation key to the id of the field that must receive focus. */
    $fieldTargets = [
        'customer_name' => 'customer-name',
        'whatsapp_number' => 'whatsapp-number',
        'customer_email' => 'customer-email',
        'booking_date' => 'booking-date',
        'booking_time' => 'booking-time',
        'customer_notes' => 'customer-notes',
        'work_description' => 'work-description',
        'other_work' => 'other-work',
        'notification_opt_in' => 'notification-opt-in',
    ];

    $focusTargetFor = static function (string $key) use ($fieldTargets): string {
        if (isset($fieldTargets[$key])) {
            return $fieldTargets[$key];
        }

        if (str_starts_with($key, 'documents.')) {
            return 'document-checklist-' . str_replace('.', '-', substr($key, strlen('documents.')));
        }

        if (str_starts_with($key, 'additional_documents.')) {
            return 'additional-documents';
        }

        return 'application-form';
    };

    $errorIdFor = static fn (string $field): string => 'error-' . str_replace(['.', '_'], '-', $field);
@endphp

@section('content')
<div class="content-container py-8 sm:py-10">

{{-- Page Header --}}
<section class="mb-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="max-w-3xl">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-saas-slate">Apply Now</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-saas-navy sm:text-4xl">
                @if($service->hindi_name)<span lang="hi">{{ $service->hindi_name }}</span>@else{{ $service->name }}@endif
            </h1>
            @if($service->hindi_name)
                <p class="mt-1 text-sm font-medium text-saas-slate" lang="en">{{ $service->name }}</p>
            @endif
            <p class="mt-3 max-w-2xl leading-7 text-saas-slate">Send a request to Digital Cafe for operator review. This does not file an application with a government portal.</p>
        </div>
        <div class="flex shrink-0 flex-col items-start gap-3 sm:items-end">
            <span class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-saas-navy px-4 py-2 text-sm font-bold tabular-nums text-white">
                <span class="font-medium text-white/80">Desk fee</span>
                <span class="sr-only">Digital Cafe service charge</span>
                ₹{{ number_format((float) $service->cafe_service_charge, 0) }}
            </span>
            <a href="{{ route('services.catalog') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-saas-border bg-white px-5 py-2.5 text-sm font-semibold text-saas-navy transition hover:bg-saas-bg">
                <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i> Browse All Services
            </a>
        </div>
    </div>
</section>

<form id="application-form" method="POST" action="{{ route('services.apply.store', $service) }}" enctype="multipart/form-data">
    @csrf

    @if($errors->any())
        <div id="form-error-summary" tabindex="-1" role="alert" aria-labelledby="form-error-summary-title"
             class="mb-6 rounded-xl border border-saas-danger/30 bg-saas-danger/5 p-4 text-sm text-saas-navy focus:outline-none focus-visible:ring-2 focus-visible:ring-saas-danger">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0 text-saas-danger-text" aria-hidden="true"></i>
                <div>
                    <p id="form-error-summary-title" class="font-semibold text-saas-navy">Please review the following before submitting:</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach($errors->keys() as $errorKey)
                            @foreach($errors->get($errorKey) as $errorMessage)
                                <li>
                                    <a href="#{{ $focusTargetFor($errorKey) }}" class="font-medium text-saas-danger-text underline underline-offset-2 hover:text-saas-navy">
                                        {{ $errorMessage }}
                                    </a>
                                </li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <div class="mb-6 rounded-xl border border-saas-warning/30 bg-saas-warning/10 p-4 text-sm leading-6 text-saas-navy-muted" role="note">
        <div class="flex items-start gap-3">
            <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-saas-warning" aria-hidden="true"></i>
            <div>
                <strong class="text-saas-navy">Not an official application</strong><br>
                <span class="text-saas-navy-muted">The operator will confirm applicant-specific documents and any official-portal steps; you review and authorize information before it is submitted.</span>
            </div>
        </div>
    </div>

    <p class="mb-6 text-sm text-saas-slate">
        Fields marked <span class="required-mark" aria-hidden="true">*</span> are required.
    </p>

    {{-- Main layout: form + sidebar --}}
    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <div class="space-y-8">
            {{-- Section 1: Describe the work --}}
            <div class="rounded-2xl border border-saas-border bg-saas-surface p-6 shadow-sm md:p-8">
                <div class="mb-6 flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-saas-navy/10 text-saas-navy">
                        <i data-lucide="notebook-pen" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="font-display text-lg font-bold text-saas-navy">Describe Specific Work</h2>
                        <p class="text-xs text-saas-slate">Tell the desk exactly what you need done</p>
                    </div>
                </div>

                <div>
                    <label for="work-description" class="form-label">Describe Specific Work</label>
                    <textarea id="work-description" name="work_description" rows="4"
                        placeholder="Example: I need a caste certificate for my father, name as per Aadhaar, for a scholarship form."
                        @class(['form-input', 'form-input-error' => $errors->has('work_description')])
                        aria-invalid="{{ $errors->has('work_description') ? 'true' : 'false' }}"
                        aria-describedby="{{ $errorIdFor('work_description') }} work-description-hint">{{ old('work_description') }}</textarea>
                    @error('work_description')
                        <p id="{{ $errorIdFor('work_description') }}" class="form-error">{{ $message }}</p>
                    @enderror
                    <p id="work-description-hint" class="form-hint">Name, father's name, date of birth, category, and any number the application needs.</p>
                </div>

                <div class="mt-5">
                    <label for="other-work" class="form-label">Other Work</label>
                    <input id="other-work" type="text" name="other_work" value="{{ old('other_work') }}" maxlength="500"
                        placeholder="Anything else we should know (optional)"
                        @class(['form-input', 'form-input-error' => $errors->has('other_work')])
                        aria-invalid="{{ $errors->has('other_work') ? 'true' : 'false' }}"
                        @if($errors->has('other_work')) aria-describedby="{{ $errorIdFor('other_work') }}" @endif>
                    @error('other_work')
                        <p id="{{ $errorIdFor('other_work') }}" class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Section 2: Required documents --}}
            <div class="rounded-2xl border border-saas-border bg-saas-surface p-6 shadow-sm md:p-8">
                <div class="mb-6 flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-saas-navy/10 text-saas-navy">
                        <i data-lucide="paperclip" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="font-display text-lg font-bold text-saas-navy">Required Documents</h2>
                        <p class="text-xs text-saas-slate">Upload each document listed below. Photos or PDFs, max 25 MB each.</p>
                    </div>
                </div>

                <fieldset>
                    <legend class="sr-only">Documents required for {{ $service->name }}</legend>
                    <div class="divide-y divide-saas-border">
                        @foreach($checklist as $item)
                            @php $docField = 'documents.' . $item['key']; @endphp
                            <div class="py-4 first:pt-0 last:pb-0 focus-within:bg-saas-bg/60">
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <label for="document-checklist-{{ $item['key'] }}" class="text-sm font-medium text-saas-navy">{{ $item['label'] }}</label>
                                    <span class="text-xs text-saas-slate">Upload Photo/PDF</span>
                                </div>
                                <input id="document-checklist-{{ $item['key'] }}" type="file" name="documents[{{ $item['key'] }}]" accept="image/*,.pdf"
                                    @class(['block w-full cursor-pointer text-sm text-saas-slate file:mr-4 file:rounded-full file:border-0 file:bg-saas-bg file:px-4 file:py-2 file:text-sm file:font-semibold file:text-saas-navy hover:file:bg-saas-border rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-saas-orange', 'form-input-error' => $errors->has($docField)])
                                    aria-invalid="{{ $errors->has($docField) ? 'true' : 'false' }}"
                                    @if($errors->has($docField)) aria-describedby="{{ $errorIdFor($docField) }}" @endif>
                                @error($docField)
                                    <p id="{{ $errorIdFor($docField) }}" class="form-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <div class="mt-6">
                    <p class="form-label" id="additional-documents-label">Click or Drag & Drop Documents Here</p>
                    <label for="additional-documents" class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-saas-border bg-saas-bg px-4 py-8 text-center transition hover:border-saas-orange hover:bg-saas-orange/5">
                        <i data-lucide="upload-cloud" class="h-8 w-8 text-saas-slate" aria-hidden="true"></i>
                        <span class="mt-3 text-sm font-semibold text-saas-navy">Drop JPG, PNG or PDF files here</span>
                        <span class="mt-1 text-xs text-saas-slate">or click to browse — max 25 MB each</span>
                        <input id="additional-documents" type="file" name="additional_documents[]" accept="image/*,.pdf" multiple
                            class="sr-only"
                            @class(['form-input-error' => $errors->has('additional_documents.0')])
                            aria-describedby="additional-documents-hint">
                    </label>
                    <p id="additional-documents-hint" class="mt-2 text-xs text-saas-slate" data-dropzone-files>No additional files selected.</p>
                    @error('additional_documents.0')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <p class="mt-4 text-xs text-saas-slate">
                    <i data-lucide="info" class="mr-1.5 inline h-3 w-3" aria-hidden="true"></i>
                    Take clear photos in good lighting. Make sure all text is readable.
                </p>
            </div>

            {{-- Section 3: Applicant details --}}
            <div class="rounded-2xl border border-saas-border bg-saas-surface p-6 shadow-sm md:p-8">
                <div class="mb-6 flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-saas-navy/10 text-saas-navy">
                        <i data-lucide="user" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="font-display text-lg font-bold text-saas-navy">Your Details</h2>
                        <p class="text-xs text-saas-slate">We use these to reach you about your request</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="customer-name" class="form-label">Full Legal Name <span class="required-mark" aria-hidden="true">*</span></label>
                        <input id="customer-name" type="text" name="customer_name" value="{{ old('customer_name') }}" autocomplete="name" required aria-required="true"
                            @class(['form-input', 'form-input-error' => $errors->has('customer_name')])
                            aria-invalid="{{ $errors->has('customer_name') ? 'true' : 'false' }}"
                            @if($errors->has('customer_name')) aria-describedby="{{ $errorIdFor('customer_name') }}" @endif>
                        @error('customer_name')
                            <p id="{{ $errorIdFor('customer_name') }}" class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="whatsapp-number" class="form-label">WhatsApp Number <span class="required-mark" aria-hidden="true">*</span></label>
                        <input id="whatsapp-number" type="tel" name="whatsapp_number" value="{{ old('whatsapp_number') }}" autocomplete="tel" inputmode="tel" placeholder="e.g. 9876543210" required aria-required="true"
                            @class(['form-input', 'form-input-error' => $errors->has('whatsapp_number')])
                            aria-invalid="{{ $errors->has('whatsapp_number') ? 'true' : 'false' }}"
                            @if($errors->has('whatsapp_number')) aria-describedby="{{ $errorIdFor('whatsapp_number') }}" @endif>
                        @error('whatsapp_number')
                            <p id="{{ $errorIdFor('whatsapp_number') }}" class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="customer-email" class="form-label">Email Address</label>
                        <input id="customer-email" type="email" name="customer_email" value="{{ old('customer_email', auth()->user()?->email) }}" autocomplete="email" placeholder="name@example.com"
                            @class(['form-input', 'form-input-error' => $errors->has('customer_email')])
                            aria-invalid="{{ $errors->has('customer_email') ? 'true' : 'false' }}"
                            aria-describedby="{{ $errors->has('customer_email') ? $errorIdFor('customer_email') . ' customer-email-hint' : 'customer-email-hint' }}">
                        @error('customer_email')
                            <p id="{{ $errorIdFor('customer_email') }}" class="form-error">{{ $message }}</p>
                        @enderror
                        <p id="customer-email-hint" class="form-hint">Pre-filled from your account — change it if you want the updates somewhere else.</p>
                    </div>
                </div>

                <div class="mt-5 rounded-xl border border-saas-border bg-saas-bg p-4">
                    <label for="notification-opt-in" class="flex items-start gap-3 text-sm text-saas-navy">
                        <input id="notification-opt-in" type="checkbox" name="notification_opt_in" value="1"
                            @checked(old('notification_opt_in', true))
                            class="mt-0.5 h-4 w-4 rounded border-saas-border text-saas-orange focus:ring-saas-orange">
                        <span>
                            <span class="font-semibold">Notify me on WhatsApp</span>
                            <span class="mt-1 block text-xs text-saas-slate">Send status updates on WhatsApp while your request is processed.</span>
                        </span>
                    </label>
                    @error('notification_opt_in')
                        <p id="{{ $errorIdFor('notification_opt_in') }}" class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="booking-date" class="form-label">Booking Date <span class="required-mark" aria-hidden="true">*</span></label>
                        <input id="booking-date" type="date" name="booking_date" value="{{ old('booking_date') ?? now()->format('Y-m-d') }}" min="{{ now()->format('Y-m-d') }}" required aria-required="true"
                            @class(['form-input', 'form-input-error' => $errors->has('booking_date')])
                            aria-invalid="{{ $errors->has('booking_date') ? 'true' : 'false' }}"
                            @if($errors->has('booking_date')) aria-describedby="{{ $errorIdFor('booking_date') }}" @endif>
                        @error('booking_date')
                            <p id="{{ $errorIdFor('booking_date') }}" class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="booking-time" class="form-label">Booking Time <span class="required-mark" aria-hidden="true">*</span></label>
                        <input id="booking-time" type="time" name="booking_time" value="{{ old('booking_time') ?? '10:00' }}" required aria-required="true"
                            @class(['form-input', 'form-input-error' => $errors->has('booking_time')])
                            aria-invalid="{{ $errors->has('booking_time') ? 'true' : 'false' }}"
                            @if($errors->has('booking_time')) aria-describedby="{{ $errorIdFor('booking_time') }}" @endif>
                        @error('booking_time')
                            <p id="{{ $errorIdFor('booking_time') }}" class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-5">
                    <label for="customer-notes" class="form-label">Additional Notes (Optional)</label>
                    <textarea id="customer-notes" name="customer_notes" rows="3"
                        @class(['form-input', 'form-input-error' => $errors->has('customer_notes')])
                        aria-invalid="{{ $errors->has('customer_notes') ? 'true' : 'false' }}"
                        aria-describedby="{{ $errors->has('customer_notes') ? $errorIdFor('customer_notes') . ' customer-notes-hint' : 'customer-notes-hint' }}">{{ old('customer_notes') }}</textarea>
                    @error('customer_notes')
                        <p id="{{ $errorIdFor('customer_notes') }}" class="form-error">{{ $message }}</p>
                    @enderror
                    <p id="customer-notes-hint" class="form-hint">Any special instructions for the operator?</p>
                </div>
            </div>

            {{-- Section 4: Submit --}}
            <div class="rounded-2xl bg-saas-navy p-7 shadow-lg shadow-saas-navy/20">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-saas-orange-light">Review & Submit</p>
                        <p class="text-sm font-medium text-white">Your service request</p>
                    </div>
                    <span class="inline-flex min-h-9 items-center justify-center gap-1 rounded-xl bg-saas-orange px-2.5 py-1 text-sm font-bold tabular-nums text-saas-navy">
                        <span class="sr-only">Digital Cafe service charge</span>
                        ₹{{ number_format((float) $service->cafe_service_charge, 0) }}
                    </span>
                </div>
                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-saas-orange px-6 py-4 text-base font-bold text-saas-navy transition-all hover:bg-saas-orange-dark active:scale-[0.98] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange-light">
                    <i data-lucide="send" class="h-5 w-5" aria-hidden="true"></i>
                    Send service request
                </button>
                <p class="mt-4 text-center text-xs text-white/80">You will receive a tracking code after the service request is recorded. Pay the desk fee and submit from the tracking page.</p>
            </div>
        </div>

        {{-- Right sidebar --}}
        <aside class="space-y-5 lg:sticky lg:top-24">
            {{-- Service Summary --}}
            <section class="rounded-2xl border border-saas-border bg-white p-6 shadow-sm" aria-labelledby="application-summary-title">
                <p class="eyebrow">Your service</p>
                <h2 id="application-summary-title" class="mt-2 font-display text-xl font-bold leading-snug text-saas-navy">
                    @if($service->hindi_name)<span lang="hi">{{ $service->hindi_name }}</span>@else{{ $service->name }}@endif
                </h2>
                @if($service->hindi_name)
                    <p class="mt-1 text-xs font-medium text-saas-slate" lang="en">{{ $service->name }}</p>
                @endif
                @if($service->description)
                    <p class="mt-3 line-clamp-3 text-sm leading-6 text-saas-slate">{{ $service->description }}</p>
                @endif
                <div class="mt-5 space-y-2.5 border-t border-saas-border pt-4">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-sm text-saas-slate">Digital Cafe service charge</span>
                        <span class="font-display text-lg font-bold text-saas-navy">₹{{ number_format((float) $service->cafe_service_charge, 2) }}</span>
                    </div>
                    <div class="flex items-baseline justify-between gap-3 text-xs text-saas-slate">
                        <span>Official government fee</span>
                        <span class="text-right font-medium text-saas-navy">
                            @if($service->hasVerifiedGovernmentFee())
                                ₹{{ number_format((float) $service->government_fee, 2) }}
                            @else
                                Pending verification
                            @endif
                        </span>
                    </div>
                    <div class="flex items-baseline justify-between gap-3 text-xs text-saas-slate">
                        <span>Applicable tax</span>
                        <span class="font-medium text-saas-navy">
                            @if($service->hasVerifiedTaxAmount())
                                ₹{{ number_format((float) $service->tax_amount, 2) }}
                            @else
                                Pending verification
                            @endif
                        </span>
                    </div>
                    @if($service->totalPayable() !== null)
                    <div class="flex items-baseline justify-between gap-3 border-t border-saas-border pt-2.5 text-sm font-bold text-saas-navy">
                        <span>Total payable</span>
                        <span>₹{{ number_format($service->totalPayable(), 2) }}</span>
                    </div>
                    @endif
                    <p class="pt-1 text-xs leading-4 text-saas-slate">{{ config('ui.disclosure.government_fee_inline') }}</p>
                </div>
            </section>

            {{-- Process Steps --}}
            <section class="rounded-2xl border border-saas-border bg-saas-bg p-6" aria-labelledby="application-steps-title">
                <h2 id="application-steps-title" class="font-display text-base font-bold text-saas-navy">How it works</h2>
                <ol class="mt-4 space-y-3 text-sm text-saas-slate">
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-saas-navy text-xs font-bold text-white" aria-hidden="true">1</span>
                        <span>Fill the form and upload the documents listed for this service.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-saas-navy text-xs font-bold text-white" aria-hidden="true">2</span>
                        <span>Pay the Digital Cafe desk fee using the QR or share your payment screenshot on WhatsApp.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-saas-navy text-xs font-bold text-white" aria-hidden="true">3</span>
                        <span>Submit the request to the desk — the admin sees your full ticket immediately.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-saas-navy text-xs font-bold text-white" aria-hidden="true">4</span>
                        <span>Track your request and get an email with the estimated completion time once work starts.</span>
                    </li>
                </ol>
                <a href="{{ route('orders.track') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-saas-orange-text underline-offset-2 transition-colors hover:text-saas-navy hover:underline">
                    Track an existing request
                    <i data-lucide="arrow-up-right" class="h-4 w-4" aria-hidden="true"></i>
                </a>
            </section>
        </aside>
    </div>
</form>

</div>{{-- end content-container --}}
@endsection

<script>
    (function () {
        var input = document.getElementById('additional-documents');
        var output = document.querySelector('[data-dropzone-files]');

        if (!input || !output) {
            return;
        }

        function render() {
            var files = input.files;
            if (!files || files.length === 0) {
                output.textContent = 'No additional files selected.';
                return;
            }

            output.textContent = Array.prototype.map.call(files, function (file) {
                return file.name;
            }).join(', ');
        }

        input.addEventListener('change', render);

        var zone = input.closest('label');
        if (!zone) {
            return;
        }

        ['dragenter', 'dragover'].forEach(function (eventName) {
            zone.addEventListener(eventName, function (event) {
                event.preventDefault();
                zone.classList.add('border-saas-orange');
            });
        });

        ['dragleave', 'drop'].forEach(function (eventName) {
            zone.addEventListener(eventName, function (event) {
                event.preventDefault();
                zone.classList.remove('border-saas-orange');
            });
        });

        zone.addEventListener('drop', function (event) {
            if (!event.dataTransfer || !event.dataTransfer.files.length) {
                return;
            }

            input.files = event.dataTransfer.files;
            render();
        });
    })();
</script>

@if($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var summary = document.getElementById('form-error-summary');
        if (!summary) {
            return;
        }

        // Move focus to the error summary so screen readers announce it.
        summary.focus();

        // Summary links jump to (and focus) the offending field.
        summary.querySelectorAll('a[href^="#"]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                var target = document.querySelector(link.getAttribute('href'));
                if (target) {
                    event.preventDefault();
                    target.focus();
                }
            });
        });
    });
</script>
@endif

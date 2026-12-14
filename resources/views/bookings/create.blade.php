@extends('layouts.app')

@section('content')
<div class="mx-auto grid max-w-6xl gap-10 lg:grid-cols-[0.9fr_1.1fr]">
    {{-- Sidebar: Payment QR --}}
    <aside class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Payment verification</p>
        <h1 class="mt-4 font-display text-4xl font-semibold tracking-tight text-saas-navy">Confirm your booking with receipt upload.</h1>
        <p class="mt-6 leading-7 text-saas-slate">Scan the QR code to complete payment, then upload your payment receipt before submitting your booking.</p>

        <div class="mt-8 border border-saas-border bg-saas-bg rounded-xl p-6 text-center">
            <img src="{{ asset('images/testbank_qr_code.png') }}" alt="Test Bank QR code" class="mx-auto h-64 w-64 object-contain">
            <p class="mt-5 text-sm font-semibold text-saas-navy">Test Bank QR Payment</p>
            <p class="mt-2 text-sm leading-6 text-saas-slate">Accepted receipt: JPG, JPEG, PNG, or PDF. Maximum file size: 1 MB.</p>
        </div>
    </aside>

    {{-- Booking Form --}}
    <form method="POST" action="{{ route('bookings.store') }}" enctype="multipart/form-data" class="space-y-6 bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6 sm:p-8">
        @csrf

        @if($selectedServiceModel)
            <div class="border border-saas-border bg-saas-bg rounded-2xl p-5">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-saas-slate">Selected service</p>
                <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="font-display text-2xl font-semibold text-saas-navy">{{ $selectedServiceModel->name }}</p>
                        <p class="mt-1 text-sm text-saas-slate">{{ $selectedServiceModel->duration }} minutes</p>
                        @if($selectedServiceModel->provider)
                            <p class="mt-1 text-sm font-semibold text-saas-slate">Provider: {{ $selectedServiceModel->provider->name }}</p>
                        @endif
                    </div>
                    <p class="font-display text-2xl font-semibold text-saas-orange-text">₹{{ number_format((float) $selectedServiceModel->cafe_service_charge, 2) }}</p>
                </div>
            </div>
        @endif

        <div>
            <label for="service_id" class="text-sm font-medium text-saas-navy">Service</label>
            <x-ink-select name="service_id" id="service_id" :options="$services->map(fn($s) => ['value' => $s->id, 'label' => $s->name . ' - ₹' . number_format((float) $s->cafe_service_charge, 2) . ' / ' . $s->duration . ' min'])->toArray()" placeholder="Select a service" required />
            @error('service_id')
                <p class="mt-2 text-sm font-medium text-saas-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="booking_date" class="text-sm font-medium text-saas-navy">Booking date</label>
                <x-ink-input name="booking_date" id="booking_date" type="date" value="{{ old('booking_date') }}" placeholder="Select date" required />
                @error('booking_date')
                    <p class="mt-2 text-sm font-medium text-saas-danger">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="booking_time" class="text-sm font-medium text-saas-navy">Booking time</label>
                <x-ink-input name="booking_time" id="booking_time" type="time" value="{{ old('booking_time') }}" placeholder="Select time" required />
                @error('booking_time')
                    <p class="mt-2 text-sm font-medium text-saas-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Payment Receipt Upload (Doc Slot Style) --}}
        <div>
            <label class="text-sm font-medium text-saas-navy">Payment Receipt <span class="text-saas-orange-text">*</span></label>

            <x-doc-slot id="receipt" icon="🧾" label="Payment Receipt" hindi="भुगतान रसीद (JPG/PNG/PDF)" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" dashed required />

            <p class="mt-2 text-sm text-saas-slate">Required. JPG, JPEG, PNG, or PDF only. Max 1 MB.</p>
            @include('partials.receipt-upload-preview', ['inputId' => 'receipt', 'submitSelector' => '[data-receipt-submit]'])
            @error('receipt')
                <p class="mt-2 text-sm font-medium text-saas-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="notes" class="text-sm font-medium text-saas-navy">Notes</label>
            <textarea id="notes" name="notes" rows="5" class="mt-2 w-full min-h-[120px] bg-saas-surface border border-saas-border rounded-xl px-4 py-3 font-sans text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition" placeholder="Access details, preferred timing notes, or special instructions.">{{ old('notes') }}</textarea>
            @error('notes')
                <p class="mt-2 text-sm font-medium text-saas-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-saas-border pt-6">
            <a href="{{ route('bookings.index') }}" class="bg-white border border-saas-border text-saas-navy font-semibold rounded-xl hover:bg-saas-bg transition px-5 py-2.5">Cancel</a>
            <button data-receipt-submit class="bg-saas-navy hover:opacity-90 text-white font-semibold rounded-xl transition px-5 py-2.5 disabled:cursor-not-allowed disabled:opacity-50">Submit booking for review</button>
        </div>
    </form>
</div>
@endsection
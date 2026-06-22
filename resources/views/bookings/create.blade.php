@extends('layouts.app')

@section('content')
<div class="mx-auto grid max-w-6xl gap-10 lg:grid-cols-[0.9fr_1.1fr]">
    <aside class="border border-neutral-200 bg-neutral-50 p-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Payment verification</p>
        <h1 class="mt-4 text-5xl font-semibold tracking-tight text-neutral-950">Confirm your booking with receipt upload.</h1>
        <p class="mt-6 leading-7 text-neutral-600">Scan the QR code to complete payment, then upload your payment receipt before submitting your booking.</p>

        <div class="mt-8 border border-neutral-200 bg-white p-6 text-center">
            <img src="{{ asset('images/testbank_qr_code.png') }}" alt="Test Bank QR code" class="mx-auto h-64 w-64 object-contain">
            <p class="mt-5 text-sm font-semibold text-neutral-950">Test Bank QR Payment</p>
            <p class="mt-2 text-sm leading-6 text-neutral-500">Accepted receipt: JPG, JPEG, PNG, or PDF. Maximum file size: 1 MB.</p>
        </div>
    </aside>

    <form method="POST" action="{{ route('bookings.store') }}" enctype="multipart/form-data" class="space-y-6 border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
        @csrf

        @if($selectedServiceModel)
            <div class="border border-neutral-200 bg-neutral-50 p-5">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-neutral-500">Selected service</p>
                <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-2xl font-semibold">{{ $selectedServiceModel->name }}</p>
                        <p class="mt-1 text-sm text-neutral-500">{{ $selectedServiceModel->duration }} minutes</p>
                        @if($selectedServiceModel->provider)
                            <p class="mt-1 text-sm font-semibold text-neutral-700">Provider: {{ $selectedServiceModel->provider->name }}</p>
                        @endif
                    </div>
                    <p class="text-2xl font-semibold">RM {{ number_format($selectedServiceModel->price, 2) }}</p>
                </div>
            </div>
        @endif

        <div>
            <label for="service_id" class="block text-sm font-semibold text-neutral-700">Service</label>
            <select id="service_id" name="service_id" required class="mt-2 min-h-12 w-full border-neutral-300 bg-white px-4 focus:border-neutral-950 focus:ring-neutral-950">
                <option value="">Select a service</option>
                @foreach($services as $service)
                    <option value="{{ $service->id }}" @selected(old('service_id', $selectedService) == $service->id)>
                        {{ $service->name }} - {{ $service->provider?->name ?? 'Provider pending' }} - RM {{ number_format($service->price, 2) }} / {{ $service->duration }} min
                    </option>
                @endforeach
            </select>
            @error('service_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="booking_date" class="block text-sm font-semibold text-neutral-700">Booking date</label>
                <input id="booking_date" name="booking_date" type="date" value="{{ old('booking_date') }}" required class="mt-2 min-h-12 w-full border-neutral-300 bg-white px-4 focus:border-neutral-950 focus:ring-neutral-950">
                @error('booking_date')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="booking_time" class="block text-sm font-semibold text-neutral-700">Booking time</label>
                <input id="booking_time" name="booking_time" type="time" value="{{ old('booking_time') }}" required class="mt-2 min-h-12 w-full border-neutral-300 bg-white px-4 focus:border-neutral-950 focus:ring-neutral-950">
                @error('booking_time')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="receipt" class="block text-sm font-semibold text-neutral-700">Payment receipt</label>
            <input id="receipt" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required data-receipt-input class="mt-2 w-full border border-dashed border-neutral-300 bg-neutral-50 px-4 py-5 text-sm file:mr-4 file:border-0 file:bg-neutral-950 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
            <p class="mt-2 text-sm text-neutral-500">Required. JPG, JPEG, PNG, or PDF only. Max 1 MB.</p>
            @include('partials.receipt-upload-preview', ['inputId' => 'receipt', 'submitSelector' => '[data-receipt-submit]'])
            @error('receipt')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="notes" class="block text-sm font-semibold text-neutral-700">Notes</label>
            <textarea id="notes" name="notes" rows="5" class="mt-2 w-full border-neutral-300 bg-white px-4 py-3 focus:border-neutral-950 focus:ring-neutral-950" placeholder="Access details, preferred timing notes, or special instructions.">{{ old('notes') }}</textarea>
            @error('notes')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex flex-wrap justify-end gap-3 border-t border-neutral-200 pt-6">
            <a href="{{ route('bookings.index') }}" class="border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Cancel</a>
            <button data-receipt-submit class="border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950 disabled:cursor-not-allowed disabled:border-neutral-300 disabled:bg-neutral-200 disabled:text-neutral-500">Submit booking for review</button>
        </div>
    </form>
</div>
@endsection

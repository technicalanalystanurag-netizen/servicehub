@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Form Filling Service</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Government form filling service for various applications.</p>
        </div>
        <a href="{{ route('services.catalog') }}" class="w-fit rounded-md border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Browse All Services</a>
    </div>
</section>

<form method="POST" action="{{ route('services.online-form') }}" enctype="multipart/form-data">
    @csrf

    <div class="max-w-3xl mx-auto">
        <div class="bg-white p-6 rounded-lg shadow border border-saas-border mb-8">
            <h2 class="text-lg font-bold text-saas-navy mb-1">Applicant Details</h2>
            <p class="text-sm text-saas-navy-muted mb-4">Enter your personal information</p>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-saas-navy-muted mb-1">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        class="w-full px-3 py-2 border border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                    @error('name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-saas-navy-muted mb-1">WhatsApp Number <span class="text-red-500">*</span></label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required
                        class="w-full px-3 py-2 border border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                    @error('phone')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-saas-navy-muted mb-1">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                        class="w-full px-3 py-2 border border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                    <p class="mt-1 text-xs text-saas-navy-muted">Optional: For email confirmation & receipt</p>
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-saas-navy-muted mb-1">Form Name <span class="text-red-500">*</span></label>
                <input type="text" name="form_name" value="Form Filling" readonly
                    class="w-full px-3 py-2 border border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            </div>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-saas-navy-muted mb-1">Preferred Date <span class="text-red-500">*</span></label>
                    <input type="date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                        class="w-full px-3 py-2 border border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                </div>
                <div>
                    <label class="block text-sm font-medium text-saas-navy-muted mb-1">Preferred Time <span class="text-red-500">*</span></label>
                    <input type="time" name="booking_time" value="{{ old('booking_time', now()->format('H:i')) }}" required
                        class="w-full px-3 py-2 border border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-saas-navy-muted mb-1">Additional Notes (Optional)</label>
                <textarea name="details" rows="3"
                    class="w-full px-3 py-2 border border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">{{ old('details') }}</textarea>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow border border-saas-border mb-8">
            <h2 class="text-lg font-bold text-saas-navy mb-1">Upload Documents</h2>
            <p class="text-sm text-saas-navy-muted mb-4">Upload clear photos or PDFs of your documents (max 25MB each).</p>

            <div class="space-y-4">
                <div class="border border-saas-border rounded-lg p-4 hover:border-saas-border-strong transition">
                    <div class="flex justify-between items-start mb-2">
                        <label class="font-medium text-saas-navy mb-1">Document / ID Proof <span class="text-red-500">*</span></label>
                        <span class="text-xs text-saas-navy-muted">Photo or PDF</span>
                    </div>
                    <input type="file" name="document" accept="image/*,.pdf" required
                        class="block w-full text-sm text-saas-navy-muted file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-saas-bg file:text-saas-navy-muted hover:file:bg-saas-border cursor-pointer">
                </div>

                <div class="border border-saas-border rounded-lg p-4 hover:border-saas-border-strong transition">
                    <div class="flex justify-between items-start mb-2">
                        <label class="font-medium text-saas-navy mb-1">Payment Screenshot <span class="text-red-500">*</span></label>
                        <span class="text-xs text-saas-navy-muted">Payment proof</span>
                    </div>
                    <input type="file" name="payment_ss" accept="image/*,.pdf" required
                        class="block w-full text-sm text-saas-navy-muted file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-saas-bg file:text-saas-navy-muted hover:file:bg-saas-border cursor-pointer">
                </div>
            </div>
        </div>

        <div class="bg-saas-navy p-6 rounded-lg">
            <button type="submit"
                class="w-full bg-saas-surface hover:bg-saas-bg text-saas-navy py-3 px-6 text-lg font-bold rounded-xl transition flex justify-center items-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> Submit Application
            </button>
        </div>
    </div>
</form>
@endsection
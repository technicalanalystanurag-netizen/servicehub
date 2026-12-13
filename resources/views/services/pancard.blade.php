@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">PAN Card Service</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">New PAN card application, PAN correction, and e-PAN download.</p>
        </div>
        <a href="{{ route('services.catalog') }}" class="bg-neutral-950 hover:bg-neutral-800 text-white px-6 py-2 text-sm font-medium rounded-md transition">
            Browse All Services
        </a>
    </div>
</section>

<form method="POST" action="{{ route('services.online-form') }}" enctype="multipart/form-data">
    @csrf

    <div class="max-w-3xl mx-auto">
        <!-- Applicant Details -->
        <div class="bg-white p-6 rounded-lg shadow border border-neutral-200 mb-8">
            <h2 class="text-lg font-bold text-neutral-950 mb-1">Applicant Details</h2>
            <p class="text-sm text-neutral-500 mb-4">Enter your personal information</p>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-neutral-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700 mb-1">WhatsApp Number <span class="text-red-500">*</span></label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required
                        class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700 mb-1">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                        class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none">
                    <p class="mt-1 text-xs text-neutral-500">Optional: For email confirmation & receipt</p>
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-neutral-700 mb-1">Form Name <span class="text-red-500">*</span></label>
                <input type="text" name="form_name" value="PAN Card" readonly
                    class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none bg-neutral-50">
            </div>


            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-neutral-700 mb-1">Preferred Date <span class="text-red-500">*</span></label>
                    <input type="date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                        class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700 mb-1">Preferred Time <span class="text-red-500">*</span></label>
                    <input type="time" name="booking_time" value="{{ old('booking_time', now()->format('H:i')) }}" required
                        class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none">
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-neutral-700 mb-1">Additional Notes (Optional)</label>
                <textarea name="details" rows="3"
                    class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none">{{ old('details') }}</textarea>
                <p class="mt-1 text-xs text-neutral-400">Any special instructions for the operator?</p>
            </div>
        </div>

        <!-- Document Uploads -->
        <div class="bg-white p-6 rounded-lg shadow border border-neutral-200 mb-8">
            <h2 class="text-lg font-bold text-neutral-950 mb-1">Upload Documents</h2>
            <p class="text-sm text-neutral-500 mb-4">Upload clear photos or PDFs of your documents (max 25MB each).</p>

            <div class="space-y-4">
                <div class="border border-neutral-200 rounded-lg p-4 hover:border-neutral-300 transition">
                    <div class="flex justify-between items-start mb-2">
                        <label class="font-medium text-neutral-900">Aadhaar Card / ID Proof <span class="text-red-500">*</span></label>
                        <span class="text-xs text-neutral-400">Photo or PDF</span>
                    </div>
                    <input type="file" name="document" accept="image/*,.pdf" required
                        class="block w-full text-sm text-neutral-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-neutral-100 file:text-neutral-700 hover:file:bg-neutral-200 cursor-pointer">
                </div>

                <div class="border border-neutral-200 rounded-lg p-4 hover:border-neutral-300 transition">
                    <div class="flex justify-between items-start mb-2">
                        <label class="font-medium text-neutral-900">Payment Screenshot <span class="text-red-500">*</span></label>
                        <span class="text-xs text-neutral-400">Payment proof</span>
                    </div>
                    <input type="file" name="payment_ss" accept="image/*,.pdf" required
                        class="block w-full text-sm text-neutral-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-neutral-100 file:text-neutral-700 hover:file:bg-neutral-200 cursor-pointer">
                </div>
            </div>

            <p class="mt-3 text-xs text-neutral-400">
                Tip: Take clear photos in good lighting. Make sure all text is readable.
            </p>
        </div>

        <!-- Submit -->
        <div class="bg-neutral-950 p-6 rounded-lg">
            <button type="submit"
                class="w-full bg-white hover:bg-neutral-100 text-neutral-950 py-3 px-6 text-lg font-medium rounded-md transition flex justify-center items-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> Submit Application
            </button>
            <p class="mt-3 text-xs text-neutral-400 text-center">
                You'll receive a tracking code and WhatsApp confirmation after submission.
            </p>
        </div>
    </div>
</form>
@endsection

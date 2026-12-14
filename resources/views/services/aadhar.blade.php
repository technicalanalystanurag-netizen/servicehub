@extends('layouts.app')

@section('content')

    <!-- Skip to content link -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:px-4 focus:py-2 focus:bg-saas-navy focus:text-white focus:rounded-lg">
        Skip to main content
    </a>

    <main id="main-content" aria-label="Aadhaar Card Service Application" class="mb-8">
        <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Aadhaar Card Service</h1>
                <p class="mt-5 max-w-2xl leading-7 text-saas-slate">New Aadhaar enrolment, demographic/biometric updates, and Aadhaar PVC card order.</p>
            </div>
            <a href="{{ route('services.catalog') }}" class="bg-saas-navy hover:bg-saas-navy-light text-white px-6 py-2 text-sm font-medium rounded-xl transition shadow-sm">
                Browse All Services
            </a>
        </div>
    </main>

    <form method="POST" action="{{ route('services.online-form') }}" enctype="multipart/form-data" aria-label="Aadhaar Card Application Form">
        @csrf

        <!-- Required fields notice -->
        <div class="max-w-3xl mx-auto mb-6">
            <p class="text-sm text-saas-navy-muted flex items-center gap-2">
                <span class="text-saas-danger font-bold">*</span>
                <span>Fields marked with * are required / चिह्नित क्षेत्र अनिवार्य हैं</span>
            </p>
        </div>

        <div class="max-w-3xl mx-auto">

            <!-- Applicant Details -->
            <section aria-label="Applicant Details" class="bg-saas-surface p-6 rounded-xl shadow border border-saas-border mb-8">
                <h2 class="text-lg font-bold text-saas-navy mb-1">Applicant Details</h2>
                <p class="text-sm text-saas-slate mb-4">Enter your personal information</p>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="applicant-name" class="block text-sm font-medium text-saas-navy-muted mb-1">
                            Full Name <span class="text-saas-danger">*</span>
                        </label>
                        <input type="text" id="applicant-name" name="name" value="{{ old('name') }}" required aria-required="true"
                            class="w-full px-4 py-3 border border-saas-border-strong rounded-xl focus:ring-2 focus:ring-saas-navy focus:border-saas-navy">
                    </div>
                    <div>
                        <label for="applicant-phone" class="block text-sm font-medium text-saas-navy-muted mb-1">
                            WhatsApp Number <span class="text-saas-danger">*</span>
                        </label>
                        <input type="tel" id="applicant-phone" name="phone" value="{{ old('phone') }}" required aria-required="true" inputmode="tel"
                            class="w-full px-4 py-3 border border-saas-border-strong rounded-xl focus:ring-2 focus:ring-saas-navy focus:border-saas-navy">
                    </div>
                    <div>
                        <label for="applicant-email" class="block text-sm font-medium text-saas-navy-muted mb-1">
                            Email Address
                        </label>
                        <input type="email" id="applicant-email" name="email" value="{{ old('email') }}" inputmode="email"
                            class="w-full px-4 py-3 border border-saas-border-strong rounded-xl focus:ring-2 focus:ring-saas-navy focus:border-saas-navy">
                        <p class="mt-1 text-xs text-saas-navy-muted">Optional: For email confirmation &amp; receipt</p>
                    </div>
                </div>

                <div class="mt-4">
                    <label for="form-name" class="block text-sm font-medium text-saas-navy-muted mb-1">
                        Form Name <span class="text-saas-danger">*</span>
                    </label>
                    <input type="text" id="form-name" name="form_name" value="Aadhaar Card" readonly
                        class="w-full px-4 py-3 border border-saas-border-strong rounded-xl focus:ring-2 focus:ring-saas-navy focus:border-saas-navy bg-saas-bg">
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="preferred-date" class="block text-sm font-medium text-saas-navy-muted mb-1">
                            Preferred Date <span class="text-saas-danger">*</span>
                        </label>
                        <input type="date" id="preferred-date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required aria-required="true"
                            class="w-full px-4 py-3 border border-saas-border-strong rounded-xl focus:ring-2 focus:ring-saas-navy focus:border-saas-navy">
                    </div>
                    <div>
                        <label for="preferred-time" class="block text-sm font-medium text-saas-navy-muted mb-1">
                            Preferred Time <span class="text-saas-danger">*</span>
                        </label>
                        <input type="time" id="preferred-time" name="booking_time" value="{{ old('booking_time', now()->format('H:i')) }}" required aria-required="true"
                            class="w-full px-4 py-3 border border-saas-border-strong rounded-xl focus:ring-2 focus:ring-saas-navy focus:border-saas-navy">
                    </div>
                </div>
                <div class="mt-4">
                    <label for="additional-notes" class="block text-sm font-medium text-saas-navy-muted mb-1">
                        Additional Notes (Optional)
                    </label>
                    <textarea id="additional-notes" name="details" rows="3"
                        class="w-full px-4 py-3 border border-saas-border-strong rounded-xl focus:ring-2 focus:ring-saas-navy focus:border-saas-navy">{{ old('details') }}</textarea>
                    <p class="mt-1 text-xs text-saas-navy-muted">Any special instructions for the operator?</p>
                </div>
            </section>

            <!-- Document Uploads -->
            <section aria-label="Document Uploads" class="bg-saas-surface p-6 rounded-xl shadow border border-saas-border mb-8">
                <h2 class="text-lg font-bold text-saas-navy mb-1">Upload Documents</h2>
                <p class="text-sm text-saas-slate mb-4">Upload clear photos or PDFs of your documents (max 25MB each).</p>

                <div class="space-y-4">
                    <div class="border border-saas-border rounded-xl p-4 hover:border-saas-border-strong transition">
                        <div class="flex justify-between items-start mb-2">
                            <label for="document-upload" class="font-medium text-saas-navy">
                                Aadhaar Card / ID Proof <span class="text-saas-danger">*</span>
                            </label>
                            <span class="text-xs text-saas-navy-muted">Photo or PDF</span>
                        </div>
                        <input type="file" id="document-upload" name="document" accept="image/*,.pdf" required aria-required="true"
                            class="block w-full text-sm text-saas-slate file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-saas-bg file:text-saas-navy-muted hover:file:bg-saas-border cursor-pointer">
                    </div>

                    <div class="border border-saas-border rounded-xl p-4 hover:border-saas-border-strong transition">
                        <div class="flex justify-between items-start mb-2">
                            <label for="payment-screenshot" class="font-medium text-saas-navy">
                                Payment Screenshot <span class="text-saas-danger">*</span>
                            </label>
                            <span class="text-xs text-saas-navy-muted">Payment proof</span>
                        </div>
                        <input type="file" id="payment-screenshot" name="payment_ss" accept="image/*,.pdf" required aria-required="true"
                            class="block w-full text-sm text-saas-slate file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-saas-bg file:text-saas-navy-muted hover:file:bg-saas-border cursor-pointer">
                    </div>
                </div>

                <p class="mt-3 text-xs text-saas-navy-muted">
                    Tip: Take clear photos in good lighting. Make sure all text is readable.
                </p>
            </section>

            <!-- Submit -->
            <section aria-label="Submit Application" class="bg-saas-navy p-6 rounded-xl">
                <button type="submit"
                    class="w-full bg-saas-surface hover:bg-saas-bg text-saas-navy py-3 px-6 text-lg font-medium rounded-xl transition flex justify-center items-center gap-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-saas-navy focus:ring-offset-2">
                    <i class="fa-solid fa-paper-plane"></i> Submit Application
                </button>
                <p class="mt-3 text-xs text-saas-slate-light text-center">
                    You'll receive a tracking code and WhatsApp confirmation after submission.
                </p>
            </section>

        </div>
    </form>

@endsection

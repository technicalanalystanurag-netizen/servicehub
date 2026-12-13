@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Manual quote request</p>
            <h1 class="mt-2 max-w-3xl font-display text-4xl font-semibold tracking-tight text-saas-navy">{{ $service->name }}</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Describe the digital paperwork task. An operator will review the request and confirm scope and price before any work begins.</p>
        </div>
        <a href="{{ route('services.catalog') }}" class="inline-flex items-center justify-center bg-saas-orange hover:bg-saas-orange-dark text-white px-6 py-2.5 text-sm font-semibold rounded-xl transition">
            Browse All Services
        </a>
    </div>
</section>

<form method="POST" action="{{ route('services.custom-task.store') }}" enctype="multipart/form-data">
    @csrf

    <div class="max-w-3xl mx-auto space-y-8">
        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6 md:p-8">
            <h2 class="font-display text-lg font-semibold text-saas-navy mb-1">Applicant Details</h2>
            <p class="text-sm text-saas-slate mb-4">Enter your personal information</p>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-saas-navy mb-1">Full Name <span class="text-saas-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-saas-navy mb-1">WhatsApp Number <span class="text-saas-danger">*</span></label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-saas-navy mb-1">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    <p class="mt-1 text-xs text-saas-slate">Optional: For email confirmation & receipt</p>
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-saas-navy mb-1">Describe the task <span class="text-saas-danger">*</span></label>
                <textarea name="task_description" rows="5" required
                    class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">{{ old('task_description') }}</textarea>
                <p class="mt-1 text-xs text-saas-slate">This is a quote request only. No official form is filed and no fee is charged by submitting this request.</p>
            </div>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-saas-navy mb-1">Preferred Date <span class="text-saas-danger">*</span></label>
                    <input type="date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-saas-navy mb-1">Preferred Time <span class="text-saas-danger">*</span></label>
                    <input type="time" name="booking_time" value="{{ old('booking_time', now()->format('H:i')) }}" required
                        class="w-full bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                </div>
            </div>
        </div>

        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6 md:p-8">
            <h2 class="font-display text-lg font-semibold text-saas-navy mb-1">Upload Documents (Optional)</h2>
            <p class="text-sm text-saas-slate mb-4">Upload any documents needed for your task (max 25MB each).</p>

            <div class="space-y-4">
                @foreach(range(1,3) as $i)
                    <div class="border border-saas-border rounded-xl p-4 hover:border-saas-border-strong transition">
                        <div class="flex justify-between items-start mb-2">
                            <label class="font-medium text-saas-navy">Document {{ $i }}</label>
                            <span class="text-xs text-saas-slate">Photo or PDF</span>
                        </div>
                        <input type="file" name="documents[]" accept="image/*,.pdf"
                            class="block w-full text-sm text-saas-slate file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-saas-bg file:text-saas-navy hover:file:bg-saas-border cursor-pointer">
                    </div>
                @endforeach
            </div>

            <p class="mt-3 text-xs text-saas-slate">
                Tip: Take clear photos in good lighting. Make sure all text is readable.
            </p>
        </div>

        <div class="bg-saas-navy p-6 rounded-2xl">
            <button type="submit"
                class="w-full bg-saas-orange hover:bg-saas-orange-dark text-white py-3 px-6 text-lg font-semibold rounded-xl transition flex justify-center items-center gap-2">
                <i data-lucide="send" class="w-5 h-5"></i> Request a quote
            </button>
            <p class="mt-3 text-xs text-saas-slate-light text-center">
                You will receive a tracking code after the request is recorded. An operator will confirm availability and price.
            </p>
        </div>
    </div>
</form>
@endsection
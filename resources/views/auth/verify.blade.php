@extends('layouts.app')

@section('content')
<section class="mx-auto grid min-h-[720px] max-w-7xl border-y border-neutral-200 lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-neutral-950 lg:block">
        <img src="https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=1200&q=85" alt="Digital service workspace" class="h-full w-full object-cover grayscale" loading="lazy">
        <div class="absolute inset-0 bg-black/45"></div>
        <div class="absolute inset-x-0 bottom-0 p-12 text-white">
            <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 text-white">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="Digital Cafe Online" class="h-14 w-auto object-contain brightness-0 invert">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">Digital Cafe Online</span>
            </a>
            <p class="max-w-md text-4xl font-semibold tracking-tight">Verify your email to begin.</p>
        </div>
    </div>
    <div class="flex items-center justify-center px-4 py-16 sm:px-8">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 text-neutral-950 lg:hidden">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="Digital Cafe Online" class="h-14 w-auto object-contain">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">Digital Cafe Online</span>
            </a>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Verify Your Email Address</p>
            <h1 class="mt-4 text-5xl font-semibold tracking-tight text-neutral-950">Verify Your Email</h1>
            <p class="mt-4 leading-7 text-neutral-600">
                We have sent a verification link to your registered email address.
                Please verify your email to activate your Digital Cafe Online account.
            </p>

            <div class="mt-8 p-6 bg-saas-surface border border-saas-border rounded-2xl">
                <div class="flex items-start gap-3 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-blue-100 border border-blue-200 flex items-center justify-center text-blue-600">
                        ✉️
                    </div>
                    <div>
                        <p class="text-sm font-medium text-saas-navy">Email: <span class="font-semibold">{{ $email }}</span></p>
                        <p class="text-xs text-saas-navy-muted mt-1">
                            If you don't see the email, check your spam folder.
                        </p>
                    </div>
                </div>
            </div>

            @if(session('success'))
                <div class="mt-6 p-3 bg-green-50 border border-green-100 rounded-xl text-green-800 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->has('email'))
                <div class="mt-4 p-3 bg-red-50 border border-red-100 rounded-xl text-red-800 text-sm font-medium">
                    {{ $errors->first('email') }}
                </div>
            @endif

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
                <form method="POST" action="{{ route('verification.resend') }}" class="inline">
                    @csrf
                    <button type="submit" class="border border-neutral-950 bg-neutral-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">
                        Resend Verification Email
                    </button>
                </form>
                <a href="{{ route('login') }}" class="text-sm font-semibold text-neutral-600 hover:text-neutral-950">Already verified? Log in</a>
            </div>

            @if(session('resend_limited'))
                <div class="mt-4 p-3 bg-orange-50 border border-orange-100 rounded-xl text-orange-800 text-sm font-medium">
                    Too many verification email requests. Please try again later.
                </div>
            @endif

            @if(session('resend.success'))
                <div class="mt-4 p-3 bg-green-50 border border-green-100 rounded-xl text-green-800 text-sm font-medium">
                    {{ session('resend.success') }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

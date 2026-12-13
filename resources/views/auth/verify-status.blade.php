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
            <p class="max-w-md text-4xl font-semibold tracking-tight">Account verification status.</p>
        </div>
    </div>
    <div class="flex items-center justify-center px-4 py-16 sm:px-8">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 text-neutral-950 lg:hidden">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="Digital Cafe Online" class="h-14 w-auto object-contain">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">Digital Cafe Online</span>
            </a>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Verification Status</p>
            <h1 class="mt-4 text-5xl font-semibold tracking-tight text-neutral-950">Your Email Status</h1>
            <p class="mt-4 leading-7 text-neutral-600">
                Check whether your Digital Cafe Online account email is verified.
            </p>

            <div class="mt-8 p-6 bg-saas-surface border border-saas-border rounded-2xl">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xl {{ $user->hasVerifiedEmail() ? 'bg-green-100 border-green-200 text-green-600' : 'bg-blue-100 border-blue-200 text-blue-600' }}">
                        {{ $user->hasVerifiedEmail() ? '✓' : '📧' }}
                    </div>
                    <div>
                        <p class="text-sm font-medium text-saas-navy">Email: <span class="font-semibold">{{ $user->email }}</span></p>
                        <p class="text-xs text-saas-navy-muted mt-1">
                            Status: <span class="font-semibold {{ $user->hasVerifiedEmail() ? 'text-green-600' : 'text-orange-600' }}">
                                {{ $user->hasVerifiedEmail() ? 'Verified' : 'Pending Verification' }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            @if($user->hasVerifiedEmail())
                <div class="mt-6 p-3 bg-green-50 border border-green-100 rounded-xl text-green-800 text-sm font-medium">
                    Your email address is verified. You can now access all Digital Cafe Online services.
                </div>
                <div class="mt-4">
                    <a href="{{ route('dashboard') }}" class="border border-neutral-950 bg-neutral-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950 w-full text-center">
                        Go to Dashboard
                    </a>
                </div>
            @else
                <div class="mt-6 p-3 bg-orange-50 border border-orange-100 rounded-xl text-orange-800 text-sm font-medium">
                    Your email is not yet verified. Please verify your email to activate your account and submit service applications.
                </div>
                <form method="POST" action="{{ route('verification.resend') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="border border-neutral-950 bg-neutral-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950 w-full text-center">
                        Resend Verification Email
                    </button>
                </form>
                <p class="mt-4 text-sm text-neutral-500 text-center">
                    Already verified? <a href="{{ route('login') }}" class="text-neutral-600 hover:text-neutral-950 font-semibold">Log in</a>
                </p>
            @endif
        </div>
    </div>
</section>
@endsection

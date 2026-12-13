@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-parchment-100 flex items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">

        {{-- Form Card --}}
        <div class="bg-white border-2 border-ink rounded-2xl shadow-ink-lg p-6 sm:p-8">
            <div class="text-center mb-8">
                <h1 class="font-caveat text-3xl font-bold text-ink">Create account</h1>
                <p class="mt-2 font-hand text-sm text-ink-muted">Join Digital Cafe Online to book services instantly</p>
            </div>

            <form method="POST" action="{{ route('register') }}" class="space-y-5" onsubmit="const b=this.querySelector('button[type=submit]'); if(b){ b.disabled=true; b.dataset.originalText=b.textContent; b.textContent='Creating account…'; }">
                @csrf

                {{-- Name --}}
                <div>
                    <x-ink-input
                        name="name"
                        label="Full Name"
                        placeholder="Enter your full name"
                        required
                        autocomplete="name"
                        :error="$errors->first('name')" />
                </div>

                {{-- Email --}}
                <div>
                    <x-ink-input
                        name="email"
                        label="Email Address"
                        type="email"
                        placeholder="you@example.com"
                        required
                        autocomplete="email"
                        :error="$errors->first('email')" />
                </div>

                {{-- Password --}}
                <div>
                    <x-ink-input
                        name="password"
                        label="Password"
                        type="password"
                        placeholder="Create a strong password"
                        required
                        autocomplete="new-password"
                        :error="$errors->first('password')" />
                </div>

                {{-- Confirm Password --}}
                <div>
                    <x-ink-input
                        name="password_confirmation"
                        label="Confirm Password"
                        type="password"
                        placeholder="Confirm your password"
                        required
                        autocomplete="new-password"
                        :error="$errors->first('password_confirmation')" />
                </div>

                {{-- Submit --}}
                <button type="submit" class="w-full bg-terracotta hover:bg-terracotta-dark text-white font-hand text-base font-bold py-3.5 rounded-xl border-2 border-ink shadow-ink wobbly-btn transition-colors">
                    Create Account
                </button>
            </form>

            {{-- Footer Links --}}
            <div class="mt-8 text-center">
                <p class="font-hand text-sm text-ink-muted">
                    Already have an account?
                    <a href="{{ route('login') }}" class="text-terracotta hover:underline font-bold ml-1">Sign in</a>
                </p>
            </div>

            {{-- Terms --}}
            <div class="mt-6 text-center">
                <p class="text-xs font-hand text-ink-muted">
                    By creating an account, you agree to our
                    <a href="{{ route('terms') }}" class="text-terracotta hover:underline">Terms of Service</a>
                    and
                    <a href="{{ route('privacy') }}" class="text-terracotta hover:underline">Privacy Policy</a>.
                </p>
            </div>
        </div>

        {{-- Email verification guidance --}}
        <div class="mt-6 rounded-xl border-2 border-ink/10 bg-parchment-50 p-4 text-center">
            <p class="font-hand text-sm text-ink-muted">After registering, check your email for a verification link before signing in. Didn't receive it? You can request a new one from the login page.</p>
        </div>

        {{-- Trust Badges --}}
        <div class="mt-8 text-center">
            <p class="text-xs font-hand text-ink-muted uppercase tracking-wider mb-3">Why choose Digital Cafe Online?</p>
            <div class="flex items-center justify-center gap-4 text-ink-muted/50 flex-wrap">
                <span class="text-sm">🔒 100% Secure</span>
                <span class="text-sm">⚡ Fast Processing</span>
                <span class="text-sm">📱 WhatsApp Updates</span>
                <span class="text-sm">📋 Email Verification</span>
            </div>
        </div>
    </div>
</div>
@endsection
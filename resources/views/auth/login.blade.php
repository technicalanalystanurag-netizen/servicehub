@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-parchment-100 flex items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">

        {{-- Form Card --}}
        <div class="bg-white border-2 border-ink rounded-2xl shadow-ink-lg p-6 sm:p-8">
            <div class="text-center mb-8">
                <h1 class="font-caveat text-3xl font-bold text-ink">Welcome back</h1>
                <p class="mt-2 font-hand text-sm text-ink-muted">Log in to your Digital Cafe Online account</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-5" onsubmit="const b=this.querySelector('button[type=submit]'); if(b){ b.disabled=true; b.textContent='Signing in…'; }">
                @csrf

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
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                        :error="$errors->first('password')" />
                </div>

                {{-- Remember & Forgot Password --}}
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 border-2 border-ink rounded text-forest focus:ring-2 focus:ring-forest">
                        <span class="font-hand text-sm text-ink">Remember me</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="font-hand text-sm text-terracotta hover:underline">Forgot password?</a>
                </div>

                {{-- Submit --}}
                <button type="submit" class="w-full bg-terracotta hover:bg-terracotta-dark text-white font-hand text-base font-bold py-3.5 rounded-xl border-2 border-ink shadow-ink wobbly-btn transition-colors">
                    Log in
                </button>
            </form>

            {{-- Footer Links --}}
            <div class="mt-8 space-y-3 text-center">
                <p class="font-hand text-sm text-ink-muted">
                    Don't have an account?
                    <a href="{{ route('register') }}" class="text-terracotta hover:underline font-bold ml-1">Create one</a>
                </p>
                <p class="font-hand text-sm text-ink-muted">
                    Are you a provider?
                    <a href="{{ route('provider.login') }}" class="text-terracotta hover:underline font-bold ml-1">Provider login</a>
                </p>
            </div>
        </div>

        {{-- Trust Badges --}}
        <div class="mt-8 text-center">
            <p class="text-xs font-hand text-ink-muted uppercase tracking-wider mb-3">Trusted by citizens across India</p>
            <div class="flex items-center justify-center gap-4 text-ink-muted/50">
                <span class="text-sm">🔒 100% Secure</span>
                <span class="text-sm">⚡ Fast Processing</span>
                <span class="text-sm">📱 WhatsApp Updates</span>
            </div>
        </div>
    </div>
</div>
@endsection
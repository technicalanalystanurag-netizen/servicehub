@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-parchment-100 flex items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        {{-- Logo --}}
        <div class="flex items-center justify-center mb-10">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-ink" aria-label="Digital Cafe Online - Home">
                <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}" alt="Digital Cafe Online" class="h-12 w-auto object-contain">
                <span class="text-xl font-bold tracking-tight font-hand">{{ config('ui.brand.name', 'Digital Cafe Online') }}</span>
            </a>
        </div>

        {{-- Form Card --}}
        <div class="bg-white border-2 border-ink rounded-2xl shadow-ink-lg p-6 sm:p-8">
            <div class="text-center mb-8">
                <h1 class="font-caveat text-3xl font-bold text-ink">Set New Password</h1>
                <p class="mt-2 font-hand text-sm text-ink-muted">Your new password must be different from previous passwords</p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                {{-- Email --}}
                <div>
                    <x-ink-input
                        name="email"
                        label="Email Address"
                        type="email"
                        :value="$email ?? old('email')"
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
                    Reset Password
                </button>
            </form>

            {{-- Footer Links --}}
            <div class="mt-8 text-center">
                <p class="font-hand text-sm text-ink-muted">
                    <a href="{{ route('login') }}" class="text-terracotta hover:underline font-bold">Back to login</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
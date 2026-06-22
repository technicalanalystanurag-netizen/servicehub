@extends('layouts.app')

@section('content')
<section class="mx-auto grid min-h-[720px] max-w-7xl border-y border-neutral-200 lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-neutral-950 lg:block">
        <img src="https://images.unsplash.com/photo-1556745757-8d76bdb6984b?auto=format&fit=crop&w=1200&q=85" alt="Professional service experience" class="h-full w-full object-cover grayscale">
        <div class="absolute inset-0 bg-black/45"></div>
        <div class="absolute inset-x-0 bottom-0 p-12 text-white">
            <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 text-white">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-14 w-auto object-contain brightness-0 invert">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">ServiceHub</span>
            </a>
            <p class="max-w-md text-4xl font-semibold tracking-tight">A refined workspace for every booking.</p>
        </div>
    </div>
    <div class="flex items-center justify-center px-4 py-16 sm:px-8">
        <form method="POST" action="{{ route('login') }}" class="w-full max-w-md">
            @csrf
            <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 text-neutral-950 lg:hidden">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-14 w-auto object-contain">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">ServiceHub</span>
            </a>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Welcome back</p>
            <h1 class="mt-4 text-5xl font-semibold tracking-tight text-neutral-950">Log in.</h1>
            <p class="mt-4 leading-7 text-neutral-600">Access your ServiceHub workspace with your admin or user account.</p>

            <div class="mt-10 space-y-5">
                <div>
                    <label for="email" class="block text-sm font-semibold text-neutral-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-2 min-h-12 w-full border-neutral-300 px-4 focus:border-neutral-950 focus:ring-neutral-950">
                    @error('email')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-semibold text-neutral-700">Password</label>
                    <input id="password" name="password" type="password" required class="mt-2 min-h-12 w-full border-neutral-300 px-4 focus:border-neutral-950 focus:ring-neutral-950">
                    @error('password')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-neutral-700">
                    <input name="remember" type="checkbox" class="border-neutral-300 text-neutral-950 focus:ring-neutral-950">
                    Remember me
                </label>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap gap-4">
                    <a href="{{ route('register') }}" class="text-sm font-semibold text-neutral-600 hover:text-neutral-950">Create account</a>
                    <a href="{{ route('provider.login') }}" class="text-sm font-semibold text-neutral-600 hover:text-neutral-950">Provider login</a>
                </div>
                <button class="border border-neutral-950 bg-neutral-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Log in</button>
            </div>
        </form>
    </div>
</section>
@endsection

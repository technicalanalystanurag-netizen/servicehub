@extends('layouts.app')

@section('content')
<section class="mx-auto grid min-h-[720px] max-w-7xl border-y border-saas-border lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-saas-navy lg:block">
        <img src="https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=1200&q=85" alt="Provider workspace" class="h-full w-full object-cover grayscale" loading="lazy">
        <div class="absolute inset-0 bg-black/45"></div>
        <div class="absolute inset-x-0 bottom-0 p-12 text-white">
            <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 text-white">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="Digital Cafe Online" class="h-14 w-auto object-contain brightness-0 invert">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">Digital Cafe Online</span>
            </a>
            <p class="max-w-md text-4xl font-semibold tracking-tight">Manage assigned jobs from a focused provider portal.</p>
        </div>
    </div>
    <div class="flex items-center justify-center px-4 py-16 sm:px-8">
        <form method="POST" action="{{ route('provider.login.store') }}" class="w-full max-w-md">
            @csrf
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Provider portal</p>
            <h1 class="mt-4 text-5xl font-semibold tracking-tight text-saas-navy">Log in.</h1>
            <p class="mt-4 leading-7 text-saas-slate">Access assigned bookings, update progress, upload proof of work, and manage availability.</p>

            <div class="mt-10 space-y-5">
                <div>
                    <label for="email" class="block text-sm font-medium text-saas-navy-muted">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                    @error('email')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-saas-navy-muted">Password</label>
                    <input id="password" name="password" type="password" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                    @error('password')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-saas-navy-muted">
                    <input name="remember" type="checkbox" class="w-4 h-4 text-saas-navy border-saas-border-strong focus:ring-saas-navy">
                    Remember me
                </label>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('login') }}" class="text-sm font-semibold text-saas-navy-muted hover:text-saas-navy">Admin/User login</a>
                <button class="rounded-md border border-saas-navy bg-saas-navy px-6 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Log in</button>
            </div>
        </form>
    </div>
</section>
@endsection
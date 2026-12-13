<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Provider Portal · {{ config('app.name', 'Digital Cafe Online') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/service_hub_logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-saas-bg text-saas-navy antialiased">
@php
    $provider = auth('provider')->user();
    $navLink = 'block border-l-2 px-4 py-3 text-sm font-medium transition';
    $active = 'border-saas-navy text-saas-navy';
    $inactive = 'border-transparent text-saas-slate hover:border-saas-border hover:text-saas-navy';
@endphp

<div class="min-h-screen lg:pl-72">
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-72 border-r border-saas-border bg-saas-surface px-6 py-7 lg:block">
        <a href="{{ route('provider.dashboard') }}" class="inline-flex items-center gap-3 text-saas-navy">
            <img src="{{ asset('images/service_hub_logo.png') }}" alt="Digital Cafe Online" class="h-11 w-auto object-contain">
            <span class="text-[1.35rem] font-bold tracking-[0.02em]">Digital Cafe Online</span>
        </a>
        <p class="mt-2 text-sm text-saas-slate">Provider workspace</p>

        <nav class="mt-12 space-y-2">
            <a href="{{ route('provider.dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('provider.dashboard') ? $active : $inactive }}">Dashboard</a>
            <a href="{{ route('provider.bookings.index') }}" class="{{ $navLink }} {{ request()->routeIs('provider.bookings.*') ? $active : $inactive }}">Assigned Bookings</a>
        </nav>

        <div class="absolute bottom-6 left-6 right-6">
            <div class="border-t border-saas-border pt-5">
                <div class="flex items-center gap-3">
                    <img src="{{ $provider->profileImageUrl() }}" alt="{{ $provider->name }}" class="h-12 w-12 rounded-full object-cover">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-saas-navy">{{ $provider->name }}</p>
                        <p class="truncate text-xs text-saas-slate">{{ $provider->specialization }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('provider.logout') }}" class="mt-4">
                    @csrf
                    <button class="w-full rounded-lg border border-saas-border px-4 py-2.5 text-sm font-semibold text-neutral-900 transition hover:bg-saas-navy hover:text-white">Logout</button>
                </form>
            </div>
        </div>
    </aside>

    <header class="sticky top-0 z-30 border-b border-saas-border bg-saas-surface/95 backdrop-blur">
        <div class="flex min-h-20 items-center justify-between px-5 sm:px-8">
            <a href="{{ route('provider.dashboard') }}" class="inline-flex items-center gap-3 text-saas-navy lg:hidden">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="Digital Cafe Online" class="h-10 w-auto object-contain">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">Digital Cafe Online</span>
            </a>
            <div class="hidden lg:block">
                <p class="text-sm text-saas-slate">Signed in as</p>
                <p class="font-semibold text-saas-navy">{{ $provider->name }}</p>
            </div>
            <div class="flex items-center gap-3">
                <x-status-badge :status="$provider->status" />
                <form method="POST" action="{{ route('provider.logout') }}" class="lg:hidden">
                    @csrf
                    <button class="rounded-lg border border-saas-border px-3 py-2 text-sm font-semibold text-saas-navy">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="px-5 py-8 sm:px-8">
        @include('partials.flash')
        @yield('content')
    </main>
</div>
</body>
</html>

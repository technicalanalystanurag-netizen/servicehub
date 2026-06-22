<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Provider Portal · {{ config('app.name', 'ServiceHub') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/service_hub_logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-neutral-50 text-neutral-950 antialiased">
@php
    $provider = auth('provider')->user();
    $navLink = 'block border-l-2 px-4 py-3 text-sm font-medium transition';
    $active = 'border-neutral-950 text-neutral-950';
    $inactive = 'border-transparent text-neutral-500 hover:border-neutral-300 hover:text-neutral-950';
@endphp

<div class="min-h-screen lg:pl-72">
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-72 border-r border-neutral-200 bg-white px-6 py-7 lg:block">
        <a href="{{ route('provider.dashboard') }}" class="inline-flex items-center gap-3 text-neutral-950">
            <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-11 w-auto object-contain">
            <span class="text-[1.35rem] font-bold tracking-[0.02em]">ServiceHub</span>
        </a>
        <p class="mt-2 text-sm text-neutral-500">Provider workspace</p>

        <nav class="mt-12 space-y-2">
            <a href="{{ route('provider.dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('provider.dashboard') ? $active : $inactive }}">Dashboard</a>
            <a href="{{ route('provider.bookings.index') }}" class="{{ $navLink }} {{ request()->routeIs('provider.bookings.*') ? $active : $inactive }}">Assigned Bookings</a>
        </nav>

        <div class="absolute bottom-6 left-6 right-6">
            <div class="border-t border-neutral-200 pt-5">
                <div class="flex items-center gap-3">
                    <img src="{{ $provider->profileImageUrl() }}" alt="{{ $provider->name }}" class="h-12 w-12 rounded-full object-cover">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-neutral-950">{{ $provider->name }}</p>
                        <p class="truncate text-xs text-neutral-500">{{ $provider->specialization }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('provider.logout') }}" class="mt-4">
                    @csrf
                    <button class="w-full rounded-md border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-900 transition hover:bg-neutral-950 hover:text-white">Logout</button>
                </form>
            </div>
        </div>
    </aside>

    <header class="sticky top-0 z-30 border-b border-neutral-200 bg-white/95 backdrop-blur">
        <div class="flex min-h-20 items-center justify-between px-5 sm:px-8">
            <a href="{{ route('provider.dashboard') }}" class="inline-flex items-center gap-3 text-neutral-950 lg:hidden">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-10 w-auto object-contain">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">ServiceHub</span>
            </a>
            <div class="hidden lg:block">
                <p class="text-sm text-neutral-500">Signed in as</p>
                <p class="font-semibold text-neutral-950">{{ $provider->name }}</p>
            </div>
            <div class="flex items-center gap-3">
                <x-status-badge :status="$provider->status" />
                <form method="POST" action="{{ route('provider.logout') }}" class="lg:hidden">
                    @csrf
                    <button class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-semibold text-neutral-950">Logout</button>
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

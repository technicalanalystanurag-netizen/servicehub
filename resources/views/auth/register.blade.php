@extends('layouts.app')

@section('content')
<section class="mx-auto grid min-h-[760px] max-w-7xl border-y border-neutral-200 lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-neutral-950 lg:block">
        <img src="https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=1200&q=85" alt="Service consultation" class="h-full w-full object-cover grayscale">
        <div class="absolute inset-0 bg-black/45"></div>
        <div class="absolute inset-x-0 bottom-0 p-12 text-white">
            <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 text-white">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-14 w-auto object-contain brightness-0 invert">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">ServiceHub</span>
            </a>
            <p class="max-w-md text-4xl font-semibold tracking-tight">Start booking professional services with confidence.</p>
        </div>
    </div>
    <div class="flex items-center justify-center px-4 py-16 sm:px-8">
        <form method="POST" action="{{ route('register') }}" class="w-full max-w-md">
            @csrf
            <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 text-neutral-950 lg:hidden">
                <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-14 w-auto object-contain">
                <span class="text-[1.35rem] font-bold tracking-[0.02em]">ServiceHub</span>
            </a>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Create account</p>
            <h1 class="mt-4 text-5xl font-semibold tracking-tight text-neutral-950">Join ServiceHub.</h1>
            <p class="mt-4 leading-7 text-neutral-600">New registrations create user accounts. Admin access remains role protected.</p>

            <div class="mt-10 space-y-5">
                <div>
                    <label for="name" class="block text-sm font-semibold text-neutral-700">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required autofocus class="mt-2 min-h-12 w-full border-neutral-300 px-4 focus:border-neutral-950 focus:ring-neutral-950">
                    @error('name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="block text-sm font-semibold text-neutral-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-2 min-h-12 w-full border-neutral-300 px-4 focus:border-neutral-950 focus:ring-neutral-950">
                    @error('email')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-semibold text-neutral-700">Password</label>
                    <input id="password" name="password" type="password" required class="mt-2 min-h-12 w-full border-neutral-300 px-4 focus:border-neutral-950 focus:ring-neutral-950">
                    @error('password')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-neutral-700">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-2 min-h-12 w-full border-neutral-300 px-4 focus:border-neutral-950 focus:ring-neutral-950">
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('login') }}" class="text-sm font-semibold text-neutral-600 hover:text-neutral-950">Already registered?</a>
                <button class="border border-neutral-950 bg-neutral-950 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Register</button>
            </div>
        </form>
    </div>
</section>
@endsection

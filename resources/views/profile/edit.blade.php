@extends('layouts.app')

@section('content')
@php
    // Resolve guards explicitly: the default guard changes while a provider is
    // authenticated, so auth()->user() must not be assumed to be a web user.
    $webUser = auth()->guard('web')->user();
    $isAdmin = $webUser !== null && $webUser->isAdmin();
@endphp

<section class="mb-8 border-b border-saas-border pb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Profile</p>
    <div class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Personal profile</h1>
            <p class="mt-4 max-w-2xl leading-7 text-saas-slate">Manage the image shown across your dashboard, navigation, and booking workspace.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="w-fit border border-saas-border px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to dashboard</a>
    </div>
</section>

<section class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
    <aside class="border border-saas-border bg-saas-surface p-6 shadow-sm">
        <div class="flex items-center gap-5">
            <x-avatar :user="$webUser" size="h-24 w-24" />
            <div>
                <p class="text-xl font-semibold text-saas-navy">{{ $webUser->name }}</p>
                <p class="mt-1 text-sm text-saas-slate">{{ $webUser->email }}</p>
                <p class="mt-3 w-fit border border-saas-border px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-saas-slate">{{ $webUser->role }}</p>
            </div>
        </div>
        <p class="mt-6 border-t border-saas-border pt-5 text-sm leading-6 text-saas-slate">
            If no uploaded profile image is available, Digital Cafe Online uses the local default avatar image.
        </p>
    </aside>

    <div class="border border-saas-border bg-saas-surface p-6 shadow-sm">
        <div class="flex flex-col gap-6 md:flex-row md:items-start">
            <div class="flex flex-col items-center">
                <img
                    src="{{ $webUser->profilePhotoUrl() }}"
                    alt="Profile photo preview"
                    class="h-32 w-32 rounded-full border border-saas-border object-cover"
                    data-profile-preview
                    data-default-src="{{ $webUser->profilePhotoUrl() }}"
                    onerror="this.src='{{ asset('images/default-avatar.png') }}';"
                >
                <p class="mt-3 text-center text-xs font-semibold uppercase tracking-[0.16em] text-saas-slate-light">Square crop preview</p>
            </div>

            <div class="flex-1">
                <h2 class="text-2xl font-semibold tracking-tight text-saas-navy">Profile picture</h2>
                <p class="mt-2 text-sm leading-6 text-saas-slate">Upload JPG, PNG, or WebP. Maximum 2 MB.</p>

                <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                    @csrf
                    @method('PATCH')

                    <label class="block cursor-pointer border border-dashed border-saas-border bg-saas-bg p-6 text-center transition hover:border-saas-navy hover:bg-saas-surface">
                        <span class="block text-sm font-semibold text-saas-navy">Choose profile image</span>
                        <span class="mt-2 block text-xs text-saas-slate">Accepted: JPG, JPEG, PNG, WebP</span>
                        <input
                            type="file"
                            name="profile_photo"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="sr-only"
                            data-profile-input
                        >
                    </label>

                    @error('profile_photo')
                        <p class="text-sm font-semibold text-saas-danger">{{ $message }}</p>
                    @enderror

                    <div class="hidden border border-saas-border bg-saas-surface p-4" data-profile-file-card>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-saas-navy" data-profile-file-name></p>
                                <p class="mt-1 text-xs text-saas-slate" data-profile-file-meta></p>
                            </div>
                            <button type="button" class="w-fit border border-saas-border px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy" data-profile-clear>Remove selected</button>
                        </div>
                        <p class="mt-3 hidden text-sm font-semibold text-saas-danger" data-profile-warning>Maximum file size is 2 MB.</p>
                    </div>

                    <button type="submit" data-profile-submit class="border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-saas-surface hover:text-saas-navy">Save profile photo</button>
                </form>

                @if($webUser->profile_photo_path)
                    <form
                        method="POST"
                        action="{{ route('profile.photo.destroy') }}"
                        class="mt-4"
                        onsubmit="return confirm('Remove your profile photo?')"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="border border-red-700 px-5 py-3 text-sm font-semibold text-saas-danger transition hover:bg-red-50">Remove existing photo</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

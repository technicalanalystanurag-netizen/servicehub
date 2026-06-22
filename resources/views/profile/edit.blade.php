@extends('layouts.app')

@section('content')
<section class="mb-8 border-b border-neutral-200 pb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Profile</p>
    <div class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-4xl font-semibold tracking-tight text-neutral-950 sm:text-5xl">Personal profile</h1>
            <p class="mt-4 max-w-2xl leading-7 text-neutral-600">Manage the image shown across your dashboard, navigation, and booking workspace.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="w-fit border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Back to dashboard</a>
    </div>
</section>

<section class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
    <aside class="border border-neutral-200 bg-white p-6 shadow-sm">
        <div class="flex items-center gap-5">
            <x-avatar :user="auth()->user()" size="h-24 w-24" />
            <div>
                <p class="text-xl font-semibold text-neutral-950">{{ auth()->user()->name }}</p>
                <p class="mt-1 text-sm text-neutral-500">{{ auth()->user()->email }}</p>
                <p class="mt-3 w-fit border border-neutral-200 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-neutral-600">{{ auth()->user()->role }}</p>
            </div>
        </div>
        <p class="mt-6 border-t border-neutral-200 pt-5 text-sm leading-6 text-neutral-600">
            If no uploaded profile image is available, ServiceHub uses the local default avatar image.
        </p>
    </aside>

    <div class="border border-neutral-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-6 md:flex-row md:items-start">
            <div class="flex flex-col items-center">
                <img
                    src="{{ auth()->user()->profilePhotoUrl() }}"
                    alt="Profile photo preview"
                    class="h-32 w-32 rounded-full border border-neutral-200 object-cover"
                    data-profile-preview
                    data-default-src="{{ auth()->user()->profilePhotoUrl() }}"
                    onerror="this.src='{{ asset('images/default-avatar.png') }}';"
                >
                <p class="mt-3 text-center text-xs font-semibold uppercase tracking-[0.16em] text-neutral-400">Square crop preview</p>
            </div>

            <div class="flex-1">
                <h2 class="text-2xl font-semibold tracking-tight text-neutral-950">Profile picture</h2>
                <p class="mt-2 text-sm leading-6 text-neutral-600">Upload JPG, PNG, or WebP. Maximum 2 MB.</p>

                <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                    @csrf
                    @method('PATCH')

                    <label class="block cursor-pointer border border-dashed border-neutral-300 bg-neutral-50 p-6 text-center transition hover:border-neutral-950 hover:bg-white">
                        <span class="block text-sm font-semibold text-neutral-950">Choose profile image</span>
                        <span class="mt-2 block text-xs text-neutral-500">Accepted: JPG, JPEG, PNG, WebP</span>
                        <input
                            type="file"
                            name="profile_photo"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="sr-only"
                            data-profile-input
                        >
                    </label>

                    @error('profile_photo')
                        <p class="text-sm font-semibold text-red-700">{{ $message }}</p>
                    @enderror

                    <div class="hidden border border-neutral-200 bg-white p-4" data-profile-file-card>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-neutral-950" data-profile-file-name></p>
                                <p class="mt-1 text-xs text-neutral-500" data-profile-file-meta></p>
                            </div>
                            <button type="button" class="w-fit border border-neutral-300 px-3 py-2 text-xs font-semibold text-neutral-950 transition hover:border-neutral-950" data-profile-clear>Remove selected</button>
                        </div>
                        <p class="mt-3 hidden text-sm font-semibold text-red-700" data-profile-warning>Maximum file size is 2 MB.</p>
                    </div>

                    <button type="submit" data-profile-submit class="border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Save profile photo</button>
                </form>

                @if(auth()->user()->profile_photo_path)
                    <form
                        method="POST"
                        action="{{ route('profile.photo.destroy') }}"
                        class="mt-4"
                        onsubmit="return confirm('Remove your profile photo?')"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="border border-red-700 px-5 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">Remove existing photo</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

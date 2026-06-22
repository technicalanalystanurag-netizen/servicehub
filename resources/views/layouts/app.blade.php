<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'ServiceHub') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/service_hub_logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-neutral-950 antialiased">
@php
    $isAdmin = auth()->check() && auth()->user()->isAdmin();
    $brand = 'inline-flex items-center gap-3 text-neutral-950';
    $brandText = 'text-[1.35rem] font-bold tracking-[0.02em] leading-none';
    $navLink = 'text-sm font-medium text-neutral-600 transition hover:text-neutral-950';
    $activeNavLink = 'text-sm font-semibold text-neutral-950';
    $mobileLink = 'block border-b border-neutral-200 px-6 py-4 text-base font-semibold text-neutral-950 transition hover:bg-neutral-50';
@endphp

@if($isAdmin)
    <div class="min-h-screen bg-neutral-50 lg:pl-72">
        <div class="fixed inset-0 z-40 hidden bg-black/40 opacity-0 transition-opacity duration-300 lg:hidden" data-admin-overlay></div>

        <aside class="fixed inset-y-0 left-0 z-50 w-72 -translate-x-full border-r border-neutral-800 bg-neutral-950 px-6 py-7 text-white transition-transform duration-300 lg:translate-x-0 lg:border-neutral-200 lg:bg-white lg:text-neutral-950" data-admin-sidebar>
            <div class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="{{ $brand }} text-white lg:text-neutral-950" data-menu-close>
                    <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-11 w-auto object-contain lg:h-12">
                    <span class="{{ $brandText }}">ServiceHub</span>
                </a>
                <button type="button" class="border border-white/20 px-3 py-2 text-sm font-semibold text-white lg:hidden" data-admin-close aria-label="Close admin menu">Close</button>
            </div>

            <nav class="mt-12 space-y-2">
                <a href="{{ route('dashboard') }}" data-menu-close class="block border-l-2 px-4 py-3 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'border-white text-white lg:border-neutral-950 lg:text-neutral-950' : 'border-transparent text-neutral-300 hover:border-neutral-500 hover:text-white lg:text-neutral-500 lg:hover:border-neutral-300 lg:hover:text-neutral-950' }}">Admin Dashboard</a>
                <a href="{{ route('admin.services.index') }}" data-menu-close class="block border-l-2 px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.services.*') ? 'border-white text-white lg:border-neutral-950 lg:text-neutral-950' : 'border-transparent text-neutral-300 hover:border-neutral-500 hover:text-white lg:text-neutral-500 lg:hover:border-neutral-300 lg:hover:text-neutral-950' }}">Manage Services</a>
                <a href="{{ route('admin.providers.index') }}" data-menu-close class="block border-l-2 px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.providers.*') ? 'border-white text-white lg:border-neutral-950 lg:text-neutral-950' : 'border-transparent text-neutral-300 hover:border-neutral-500 hover:text-white lg:text-neutral-500 lg:hover:border-neutral-300 lg:hover:text-neutral-950' }}">Providers</a>
                <a href="{{ route('admin.bookings.index') }}" data-menu-close class="block border-l-2 px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.bookings.*') ? 'border-white text-white lg:border-neutral-950 lg:text-neutral-950' : 'border-transparent text-neutral-300 hover:border-neutral-500 hover:text-white lg:text-neutral-500 lg:hover:border-neutral-300 lg:hover:text-neutral-950' }}">Manage Bookings</a>
                <a href="{{ route('admin.users.index') }}" data-menu-close class="block border-l-2 px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'border-white text-white lg:border-neutral-950 lg:text-neutral-950' : 'border-transparent text-neutral-300 hover:border-neutral-500 hover:text-white lg:text-neutral-500 lg:hover:border-neutral-300 lg:hover:text-neutral-950' }}">Users</a>
                <a href="{{ route('profile.edit') }}" data-menu-close class="block border-l-2 border-transparent px-4 py-3 text-sm font-medium text-neutral-300 transition hover:border-neutral-500 hover:text-white lg:text-neutral-500 lg:hover:border-neutral-300 lg:hover:text-neutral-950">Profile</a>
            </nav>

            <div class="absolute bottom-6 left-6 right-6">
                <div class="border-t border-neutral-800 pt-5 lg:border-neutral-200">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3" data-menu-close>
                        <x-avatar :user="auth()->user()" size="h-12 w-12" />
                        <span>
                            <span class="block text-sm font-semibold text-white lg:text-neutral-950">{{ auth()->user()->name }}</span>
                            <span class="mt-1 block text-xs text-neutral-400 lg:text-neutral-500">Administrator</span>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-4">
                        @csrf
                        <button class="w-full border border-white/25 bg-transparent px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950 lg:border-neutral-300 lg:bg-white lg:text-neutral-900 lg:hover:bg-neutral-950 lg:hover:text-white" data-menu-close>Logout</button>
                    </form>
                </div>
            </div>
        </aside>

        <header class="sticky top-0 z-30 border-b border-neutral-200 bg-white/95 backdrop-blur">
            <div class="flex min-h-20 items-center justify-between px-5 sm:px-8">
                <div class="flex items-center gap-4">
                    <button type="button" class="border border-neutral-300 px-3 py-2 text-sm font-semibold text-neutral-950 lg:hidden" data-admin-open aria-label="Open admin menu">Menu</button>
                    <a href="{{ route('home') }}" class="{{ $brand }} lg:hidden">
                        <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-10 w-auto object-contain">
                        <span class="{{ $brandText }}">ServiceHub</span>
                    </a>
                    <div class="hidden lg:block">
                        <a href="{{ route('home') }}" class="{{ $brand }}">
                            <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-10 w-auto object-contain">
                            <span class="{{ $brandText }}">ServiceHub</span>
                        </a>
                        <p class="mt-2 text-sm text-neutral-500">Administrative workspace</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.bookings.index') }}" class="hidden border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-900 transition hover:bg-neutral-950 hover:text-white sm:inline-flex">Review Bookings</a>
                    <span class="border border-neutral-200 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-wide text-neutral-600">Admin</span>
                    <a href="{{ route('profile.edit') }}" class="hidden items-center gap-2 sm:flex">
                        <x-avatar :user="auth()->user()" size="h-10 w-10" />
                        <span class="text-sm font-semibold text-neutral-950">{{ auth()->user()->name }}</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="px-5 py-8 sm:px-8">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
@else
    <div class="min-h-screen bg-white">
        <header class="sticky top-0 z-40 border-b border-neutral-200 bg-white/95 backdrop-blur">
            <div class="mx-auto flex min-h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="{{ $brand }}">
                    <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-11 w-auto object-contain sm:h-12">
                    <span class="{{ $brandText }}">ServiceHub</span>
                </a>

                <nav class="hidden items-center justify-end gap-5 md:flex">
                    @auth
                        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? $activeNavLink : $navLink }}">Dashboard</a>
                        <a href="{{ route('services.index') }}" class="{{ request()->routeIs('services.*') ? $activeNavLink : $navLink }}">Services</a>
                        <a href="{{ route('bookings.index') }}" class="{{ request()->routeIs('bookings.*') ? $activeNavLink : $navLink }}">My Bookings</a>
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 text-sm font-semibold text-neutral-950">
                            <x-avatar :user="auth()->user()" size="h-10 w-10" />
                            <span>{{ auth()->user()->name }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-900 transition hover:bg-neutral-950 hover:text-white">Logout</button>
                        </form>
                    @else
                        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? $activeNavLink : $navLink }}">Home</a>
                        <a href="{{ route('services.index') }}" class="{{ request()->routeIs('services.*') ? $activeNavLink : $navLink }}">Services</a>
                        <a href="{{ route('login') }}" class="{{ $navLink }}">Login</a>
                        <a href="{{ route('register') }}" class="border border-neutral-950 bg-neutral-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Register</a>
                    @endauth
                </nav>

                <button type="button" class="border border-neutral-300 px-3 py-2 text-sm font-semibold text-neutral-950 md:hidden" data-mobile-open aria-label="Open navigation menu">Menu</button>
            </div>

            <div class="fixed inset-0 z-50 hidden bg-black/30 opacity-0 transition-opacity duration-300 md:hidden" data-mobile-overlay></div>
            <div class="fixed inset-x-0 top-0 z-50 hidden translate-y-[-100%] border-b border-neutral-200 bg-white shadow-2xl transition-transform duration-300 md:hidden" data-mobile-menu>
                <div class="flex min-h-20 items-center justify-between px-4">
                    <a href="{{ route('home') }}" class="{{ $brand }}" data-menu-close>
                        <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="h-11 w-auto object-contain">
                        <span class="{{ $brandText }}">ServiceHub</span>
                    </a>
                    <button type="button" class="border border-neutral-300 px-3 py-2 text-sm font-semibold text-neutral-950" data-mobile-close aria-label="Close navigation menu">Close</button>
                </div>
                @auth
                    <div class="border-t border-neutral-200 px-6 py-5">
                        <div class="flex items-center gap-3">
                            <x-avatar :user="auth()->user()" size="h-12 w-12" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-neutral-950">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-neutral-500">{{ auth()->user()->email }}</p>
                                <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-neutral-400">{{ auth()->user()->role }}</p>
                            </div>
                        </div>
                    </div>
                @endauth
                <nav>
                    @auth
                        <a href="{{ route('dashboard') }}" class="{{ $mobileLink }}" data-menu-close>Dashboard</a>
                        <a href="{{ route('services.index') }}" class="{{ $mobileLink }}" data-menu-close>Services</a>
                        <a href="{{ route('bookings.index') }}" class="{{ $mobileLink }}" data-menu-close>My Bookings</a>
                        <a href="{{ route('profile.edit') }}" class="{{ $mobileLink }}" data-menu-close>Profile</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="block w-full border-b border-neutral-200 px-6 py-4 text-left text-base font-semibold text-neutral-950 transition hover:bg-neutral-50" data-menu-close>Logout</button>
                        </form>
                    @else
                        <a href="{{ route('home') }}" class="{{ $mobileLink }}" data-menu-close>Home</a>
                        <a href="{{ route('services.index') }}" class="{{ $mobileLink }}" data-menu-close>Services</a>
                        <a href="{{ route('login') }}" class="{{ $mobileLink }}" data-menu-close>Login</a>
                        <a href="{{ route('register') }}" class="{{ $mobileLink }}" data-menu-close>Register</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main>
            @if(session('success') || session('error'))
                <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    @include('partials.flash')
                </div>
            @endif
            @auth
                <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    @yield('content')
                </div>
            @else
                @yield('content')
            @endauth
        </main>

        @include('partials.footer')
    </div>
@endif

<div class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/40 px-4" data-confirm-modal>
    <div class="w-full max-w-md border border-neutral-200 bg-white p-6 shadow-2xl">
        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-neutral-500">Confirm delete</p>
        <h2 class="mt-3 text-2xl font-semibold text-neutral-950" data-confirm-title>Delete item?</h2>
        <p class="mt-3 leading-7 text-neutral-600" data-confirm-message>This action cannot be undone.</p>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" class="border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950" data-confirm-cancel>Cancel</button>
            <button type="button" class="border border-red-700 bg-red-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-red-700" data-confirm-submit>Confirm Delete</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const show = (el) => {
        if (!el) return;
        el.classList.remove('hidden');
        requestAnimationFrame(() => {
            el.classList.remove('opacity-0', 'translate-y-[-100%]', '-translate-x-full');
        });
    };

    const hide = (el, hiddenDelay = 300) => {
        if (!el) return;
        el.classList.add('opacity-0');
        if (el.hasAttribute('data-mobile-menu')) el.classList.add('translate-y-[-100%]');
        if (el.hasAttribute('data-admin-sidebar')) el.classList.add('-translate-x-full');
        window.setTimeout(() => el.classList.add('hidden'), hiddenDelay);
    };

    const mobileMenu = document.querySelector('[data-mobile-menu]');
    const mobileOverlay = document.querySelector('[data-mobile-overlay]');
    const adminSidebar = document.querySelector('[data-admin-sidebar]');
    const adminOverlay = document.querySelector('[data-admin-overlay]');

    const openMobile = () => {
        show(mobileOverlay);
        show(mobileMenu);
    };
    const closeMobile = () => {
        hide(mobileMenu);
        hide(mobileOverlay);
    };
    const openAdmin = () => {
        show(adminOverlay);
        adminSidebar?.classList.remove('hidden');
        requestAnimationFrame(() => adminSidebar?.classList.remove('-translate-x-full'));
    };
    const closeAdmin = () => {
        if (window.innerWidth < 1024) {
            adminSidebar?.classList.add('-translate-x-full');
            hide(adminOverlay);
        }
    };

    document.querySelectorAll('[data-mobile-open]').forEach((button) => button.addEventListener('click', openMobile));
    document.querySelectorAll('[data-mobile-close]').forEach((button) => button.addEventListener('click', closeMobile));
    mobileOverlay?.addEventListener('click', closeMobile);

    document.querySelectorAll('[data-admin-open]').forEach((button) => button.addEventListener('click', openAdmin));
    document.querySelectorAll('[data-admin-close]').forEach((button) => button.addEventListener('click', closeAdmin));
    adminOverlay?.addEventListener('click', closeAdmin);

    document.querySelectorAll('[data-menu-close]').forEach((item) => {
        item.addEventListener('click', () => {
            closeMobile();
            closeAdmin();
        });
    });

    const formatBytes = (bytes) => {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const updateReceiptPreview = (input) => {
        const wrapper = input.closest('div');
        const preview = wrapper?.querySelector('[data-receipt-preview]');
        const file = input.files?.[0];

        if (!preview || !file) {
            return;
        }

        const submit = document.querySelector(preview.dataset.submitSelector);
        const thumb = preview.querySelector('[data-receipt-thumb]');
        const name = preview.querySelector('[data-receipt-name]');
        const meta = preview.querySelector('[data-receipt-meta]');
        const warning = preview.querySelector('[data-receipt-warning]');
        const isOversized = file.size > 1024 * 1024;
        const isImage = file.type.startsWith('image/');
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');

        preview.classList.remove('hidden');
        name.textContent = file.name;
        meta.textContent = `${formatBytes(file.size)} - ${file.type || 'Unknown file type'}`;
        warning.classList.toggle('hidden', !isOversized);
        if (submit) submit.disabled = isOversized;

        if (isImage) {
            const url = URL.createObjectURL(file);
            thumb.innerHTML = `<img src="${url}" alt="Selected receipt preview" class="h-full w-full object-contain">`;
        } else if (isPdf) {
            thumb.innerHTML = '<div class="text-center"><div class="mx-auto mb-2 flex h-12 w-10 items-center justify-center border border-neutral-400 text-xs font-bold text-neutral-700">PDF</div><p class="text-xs font-semibold text-neutral-600">Document</p></div>';
        } else {
            thumb.innerHTML = '<span class="text-sm font-semibold text-neutral-500">File</span>';
        }
    };

    document.querySelectorAll('[data-receipt-input]').forEach((input) => {
        input.addEventListener('change', () => updateReceiptPreview(input));
    });

    document.querySelectorAll('[data-receipt-remove]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.inputId);
            const preview = button.closest('[data-receipt-preview]');
            const submit = preview ? document.querySelector(preview.dataset.submitSelector) : null;

            if (input) input.value = '';
            if (preview) preview.classList.add('hidden');
            if (submit) submit.disabled = false;
        });
    });

    const profileInput = document.querySelector('[data-profile-input]');
    const profilePreview = document.querySelector('[data-profile-preview]');
    const profileCard = document.querySelector('[data-profile-file-card]');
    const profileName = document.querySelector('[data-profile-file-name]');
    const profileMeta = document.querySelector('[data-profile-file-meta]');
    const profileWarning = document.querySelector('[data-profile-warning]');
    const profileSubmit = document.querySelector('[data-profile-submit]');
    const profileClear = document.querySelector('[data-profile-clear]');
    let profileObjectUrl = null;

    const resetProfileSelection = () => {
        if (profileInput) profileInput.value = '';
        if (profileObjectUrl) URL.revokeObjectURL(profileObjectUrl);
        profileObjectUrl = null;
        if (profilePreview) profilePreview.src = profilePreview.dataset.defaultSrc;
        profileCard?.classList.add('hidden');
        profileWarning?.classList.add('hidden');
        if (profileSubmit) profileSubmit.disabled = false;
    };

    profileInput?.addEventListener('change', () => {
        const file = profileInput.files?.[0];
        if (!file) {
            resetProfileSelection();
            return;
        }

        const isOversized = file.size > 2 * 1024 * 1024;
        if (profileObjectUrl) URL.revokeObjectURL(profileObjectUrl);
        profileObjectUrl = URL.createObjectURL(file);

        if (profilePreview) profilePreview.src = profileObjectUrl;
        if (profileName) profileName.textContent = file.name;
        if (profileMeta) profileMeta.textContent = `${formatBytes(file.size)} - ${file.type || 'Unknown file type'}`;
        profileCard?.classList.remove('hidden');
        profileWarning?.classList.toggle('hidden', !isOversized);
        if (profileSubmit) profileSubmit.disabled = isOversized;
    });

    profileClear?.addEventListener('click', resetProfileSelection);

    const confirmModal = document.querySelector('[data-confirm-modal]');
    const confirmTitle = document.querySelector('[data-confirm-title]');
    const confirmMessage = document.querySelector('[data-confirm-message]');
    const confirmSubmit = document.querySelector('[data-confirm-submit]');
    const confirmCancel = document.querySelector('[data-confirm-cancel]');
    let pendingDeleteForm = null;

    const ensureDeleteFormFields = (form) => {
        if (!form.querySelector('input[name="_token"]')) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            if (token) {
                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = token;
                form.appendChild(tokenInput);
            }
        }

        let methodInput = form.querySelector('input[name="_method"]');

        if (!methodInput) {
            methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            form.appendChild(methodInput);
        }

        methodInput.value = 'DELETE';
    };

    document.querySelectorAll('[data-confirm-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                ensureDeleteFormFields(form);
                delete form.dataset.confirmed;
                return;
            }

            event.preventDefault();
            pendingDeleteForm = form;
            if (confirmTitle) confirmTitle.textContent = form.dataset.confirmTitle || 'Delete item?';
            if (confirmMessage) confirmMessage.textContent = form.dataset.confirmMessage || 'This action cannot be undone.';
            confirmModal?.classList.remove('hidden');
            confirmModal?.classList.add('flex');
        });
    });

    const closeConfirm = () => {
        confirmModal?.classList.add('hidden');
        confirmModal?.classList.remove('flex');
        pendingDeleteForm = null;
    };

    confirmCancel?.addEventListener('click', closeConfirm);
    confirmModal?.addEventListener('click', (event) => {
        if (event.target === confirmModal) closeConfirm();
    });
    confirmSubmit?.addEventListener('click', () => {
        if (pendingDeleteForm) {
            const form = pendingDeleteForm;
            pendingDeleteForm = null;
            ensureDeleteFormFields(form);
            form.dataset.confirmed = 'true';
            form.requestSubmit();
        }
    });
});
</script>
</body>
</html>

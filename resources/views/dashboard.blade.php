@extends('layouts.app')

@section('content')
@php
    // Resolve guards explicitly: the default guard changes while a provider is
    // authenticated, so auth()->user() must not be assumed to be a web user.
    $webUser = auth()->guard('web')->user();
    $isAdmin = $webUser !== null && $webUser->isAdmin();
@endphp

@if($isAdmin)
    <section class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Executive dashboard</p>
        <div class="mt-3 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                <x-avatar :user="$webUser" size="h-16 w-16" />
                <div>
                    <h1 class="max-w-3xl text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Operational overview for Digital Cafe Online.</h1>
                    <p class="mt-4 max-w-2xl leading-7 text-saas-slate">Monitor catalog depth, booking demand, pending work, and completed service activity.</p>
                </div>
            </div>
            <a href="{{ route('admin.bookings.index') }}" class="w-fit border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-saas-surface hover:text-saas-navy">Manage bookings</a>
        </div>
    </section>

    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['label' => 'Total Services', 'value' => $totalServices],
            ['label' => 'Total Providers', 'value' => $totalProviders],
            ['label' => 'Total Bookings', 'value' => $totalBookings],
            ['label' => 'Pending Bookings', 'value' => $pendingBookings],
        ] as $card)
            <article class="border border-saas-border bg-saas-surface p-6 shadow-sm">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-saas-slate-muted">{{ $card['label'] }}</p>
                <p class="mt-6 text-5xl font-semibold tracking-tight text-saas-navy">{{ $card['value'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-4 grid gap-4 md:grid-cols-3">
        @foreach([
            ['label' => 'Available Providers', 'value' => $availableProviders],
            ['label' => 'Busy Providers', 'value' => $busyProviders],
            ['label' => 'Inactive Providers', 'value' => $inactiveProviders],
        ] as $card)
            <article class="rounded-xl border border-saas-border bg-saas-surface p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">{{ $card['label'] }}</p>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-saas-navy">{{ $card['value'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-8 grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <div class="border border-saas-border bg-saas-surface p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-saas-border px-5 py-4">
                <div>
                    <h2 class="text-lg font-bold text-saas-navy">Recent Activity</h2>
                    <p class="mt-1 text-xs text-saas-slate">Latest booking requests across the platform.</p>
                </div>
            </div>
            @if($recentBookings->isEmpty())
                <div class="border border-dashed border-saas-border bg-saas-bg p-10 text-center text-saas-slate">No recent booking activity.</div>
            @else
                <div class="divide-y divide-saas-border">
                    @foreach($recentBookings as $booking)
                        <div class="grid gap-3 py-4 sm:grid-cols-[1fr_auto] sm:items-center">
                            <div>
                                <p class="font-semibold text-saas-navy">{{ $booking->service?->name ?? 'Service removed' }}</p>
                                <p class="mt-1 text-xs text-saas-slate">{{ $booking->user?->name ?? 'Unknown customer' }} at {{ $booking->booking_date?->format('M d, Y') }} {{ substr((string) $booking->booking_time, 0, 5) }}</p>
                            </div>
                            <x-status-badge :status="$booking->status" />
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="border border-saas-border bg-saas-surface p-6 shadow-sm">
            <h2 class="text-2xl font-semibold tracking-tight">Booking Trends</h2>
            <p class="mt-1 text-xs text-saas-slate">Current distribution by status.</p>
            <div class="mt-8 space-y-5">
                @php $maxStatus = max(1, max($statusCounts)); @endphp
                @foreach($statusCounts as $label => $count)
                    <div>
                        <div class="mb-2 flex items-center justify-between text-sm">
                            <span class="font-semibold text-saas-navy-muted uppercase tracking-[0.16em]">{{ $label }}</span>
                            <span class="text-saas-slate">{{ $count }}</span>
                        </div>
                        <div class="h-2 bg-saas-bg">
                            <div class="h-2 bg-saas-navy" style="width: {{ ($count / $maxStatus) * 100 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mt-8 grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <div class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-saas-border px-5 py-4">
                <div>
                    <h2 class="text-lg font-bold text-saas-navy">Top Providers</h2>
                    <p class="mt-1 text-xs text-saas-slate">Sorted by booking volume.</p>
                </div>
                <a href="{{ route('admin.providers.performance') }}" class="rounded-lg border border-saas-border px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">View report</a>
            </div>
            <div class="divide-y divide-saas-border">
                @forelse($topProviders as $provider)
                    <div class="flex items-center justify-between gap-4 py-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ $provider->profileImageUrl() }}" alt="{{ $provider->name }}" class="h-10 w-10 rounded-full object-cover">
                            <div>
                                <p class="font-semibold text-saas-navy">{{ $provider->name }}</p>
                                <p class="mt-1 text-xs text-saas-navy-muted">{{ $provider->specialization }}</p>
                            </div>
                        </div>
                        <span class="text-sm font-semibold text-saas-navy">{{ $provider->bookings_count }} bookings</span>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-saas-border bg-saas-bg p-8 text-center text-saas-slate">No provider booking data yet.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
            <h2 class="text-2xl font-bold text-saas-navy">Recently Added Providers</h2>
            <div class="mt-5 divide-y divide-saas-border">
                @forelse($recentProviders as $provider)
                    <div class="flex items-center justify-between gap-4 py-4">
                        <div>
                            <p class="font-semibold text-saas-navy">{{ $provider->name }}</p>
                            <p class="mt-1 text-xs text-saas-navy-muted">{{ $provider->specialization }}</p>
                        </div>
                        <x-status-badge :status="$provider->status" />
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-saas-border bg-saas-bg p-8 text-center text-saas-slate">No providers have been added yet.</div>
                @endforelse
            </div>
        </div>
    </section>

@else
    <section class="overflow-hidden rounded-lg border border-saas-border bg-saas-surface shadow-sm">
        <div class="grid gap-0 lg:grid-cols-[1fr_0.9fr]">
            <div class="flex flex-col justify-center px-6 py-10 sm:px-10 lg:px-10 lg:py-16">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Digital Cafe Online marketplace</p>
                <h1 class="mt-4 text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Find Trusted Services Near You</h1>
                <p class="mt-5 max-w-2xl text-base leading-8 text-saas-slate">Browse verified service providers, compare options, and connect with professionals quickly and easily.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('services.catalog') }}" class="rounded-lg border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-bold text-white transition hover:bg-saas-surface hover:text-saas-navy">Browse Services</a>
                    <a href="mailto:hello@example.com" class="rounded-lg border border-saas-border px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Contact Us</a>
                </div>
                <div class="min-h-[280px] bg-saas-bg lg:min-h-[460px]">
                    <img src="https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=1200&q=85" alt="Digital cafe workspace" loading="eager" class="h-full w-full object-cover">
                </div>
            </div>
        </div>
    </section>

        <section class="mt-10 grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
            @foreach([
                ['label' => 'Services Available', 'value' => $availableServices.'+'],
                ['label' => 'Categories Available', 'value' => $categoriesAvailable],
                ['label' => 'Registered Providers', 'value' => $registeredProviders.'+'],
                ['label' => 'Satisfaction Rate', 'value' => $customerSatisfactionRate],
            ] as $card)
                <article class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">{{ $card['label'] }}</p>
                    <p class="mt-5 text-4xl font-semibold tracking-tight text-saas-navy">{{ $card['value'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="mt-10">
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Why choose us</p>
            <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach([
                    ['title' => 'Trusted Providers', 'copy' => 'Service listings are reviewed so you can book with confidence.'],
                    ['title' => 'Fast Response', 'copy' => 'Submit a request and keep every booking status visible from your dashboard.'],
                    ['title' => 'Affordable Pricing', 'copy' => 'Compare service options and pricing before committing to an appointment.'],
                    ['title' => 'Verified Reviews', 'copy' => 'Payment review and booking history keep the experience accountable.'],
                ] as $feature)
                    <article class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
                        <h3 class="text-lg font-bold text-saas-navy">{{ $feature['title'] }}</h3>
                        <p class="mt-3 text-sm leading-6 text-saas-slate">{{ $feature['copy'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        @if($recommendedServices->isNotEmpty())
            <section class="mt-10">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Recommended for you</p>
                        <h2 class="mt-2 text-2xl font-bold text-saas-navy">Popular services to get started</h2>
                    </div>
                    <a href="{{ route('services.catalog') }}" class="text-sm font-semibold text-saas-navy underline-offset-4 hover:underline">View all services</a>
                </div>
                <div class="mt-5 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($recommendedServices as $service)
                        <article class="group overflow-hidden rounded-xl border border-saas-border bg-saas-surface shadow-sm transition hover:border-saas-navy">
                            <a href="{{ route('services.show', $service) }}" class="block">
                                <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->coverImageAlt() }}" loading="lazy" class="h-48 w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                            </a>
                            <div class="p-5">
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">{{ $service->category?->name ?? 'Service' }}</p>
                                <h3 class="mt-2 text-lg font-bold text-saas-navy">
                                    <a href="{{ route('services.show', $service) }}" class="hover:underline">{{ $service->name }}</a>
                                </h3>
                                <p class="mt-2 line-clamp-2 text-sm leading-7 text-saas-slate">{{ $service->short_description }}</p>
                                <div class="mt-4 flex items-center justify-between gap-3">
                                    <p class="text-sm font-semibold text-saas-navy">
                                        {{ $service->hasApprovedCafeCharge() ? '₹'.number_format((float) $service->cafe_service_charge, 2) : 'Quote required' }}
                                    </p>
                                    <a href="{{ route('services.show', $service) }}" class="rounded-lg border border-saas-border px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">View service</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-10 grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
            <div class="border border-saas-border bg-saas-surface p-6 shadow-sm">
                <h2 class="text-lg font-bold text-saas-navy">Upcoming bookings</h2>
                <div class="mt-6 divide-y divide-saas-border">
                    @forelse($upcomingBookingList as $booking)
                        <div class="py-4">
                            <div class="flex flex-col gap-2">
                                <div class="flex flex-col gap-2">
                                    <p class="text-sm font-medium text-saas-navy">{{ $booking->service?->name ?? 'Service removed' }}</p>
                                    <p class="mt-1 text-xs text-saas-navy-muted">{{ $booking->booking_date?->format('M d, Y') }} at {{ substr((string) $booking->booking_time, 0, 5) }}</p>
                                </div>
                                <x-status-badge :status="$booking->status" />
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-saas-border bg-saas-bg p-10 text-center text-saas-slate">
                            <p>No upcoming bookings</p>
                            <p class="mt-2 text-sm">Browse services to schedule your next appointment.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
                <h2 class="text-2xl font-bold text-saas-navy">Recent activity</h2>
                <div class="mt-6 divide-y divide-saas-border">
                    @forelse($recentBookings as $booking)
                        <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-saas-navy">{{ $booking->service?->name ?? 'Service removed' }}</p>
                                <p class="mt-1 text-xs text-saas-navy-muted">{{ $booking->created_at?->format('d M Y, H:i') }}</p>
                            </div>
                            <x-status-badge :status="$booking->status" />
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-saas-border bg-saas-bg p-10 text-center text-saas-slate">No activity yet.</div>
                    @endforelse
                </div>
            </div>
        </section>
@endif
@endsection
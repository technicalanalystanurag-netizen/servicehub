@extends('layouts.app')

@section('content')
@if(auth()->user()->isAdmin())
    <section class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Executive dashboard</p>
        <div class="mt-3 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                <x-avatar :user="auth()->user()" size="h-16 w-16" />
                <div>
                    <h1 class="max-w-3xl text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Operational overview for Digital Cafe Online.</h1>
                    <p class="mt-4 max-w-2xl leading-7 text-saas-slate">Monitor catalog depth, booking demand, pending work, and completed service activity.</p>
                </div>
            </div>
            <a href="{{ route('admin.bookings.index') }}" class="w-fit border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-saas-surface hover:text-saas-navy">Manage bookings</a>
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
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-saas-slate-light">{{ $card['label'] }}</p>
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
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-slate-light">{{ $card['label'] }}</p>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-saas-navy">{{ $card['value'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-8 grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <div class="border border-saas-border bg-saas-surface p-6 shadow-sm">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight">Recent Activity</h2>
                    <p class="mt-1 text-sm text-saas-slate">Latest booking requests across the platform.</p>
                </div>
            </div>
            @if($recentBookings->isEmpty())
                <div class="border border-dashed border-saas-border bg-saas-bg p-10 text-center text-saas-slate">No recent booking activity.</div>
            @else
                <div class="divide-y divide-neutral-200">
                    @foreach($recentBookings as $booking)
                        <div class="grid gap-3 py-4 sm:grid-cols-[1fr_auto] sm:items-center">
                            <div>
                                <p class="font-semibold text-saas-navy">{{ $booking->service->name }}</p>
                                <p class="mt-1 text-sm text-saas-slate">{{ $booking->user->name }} at {{ $booking->booking_date->format('M d, Y') }} {{ substr($booking->booking_time, 0, 5) }}</p>
                            </div>
                            <x-status-badge :status="$booking->status" />
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="border border-saas-border bg-saas-surface p-6 shadow-sm">
            <h2 class="text-2xl font-semibold tracking-tight">Booking Trends</h2>
            <p class="mt-1 text-sm text-saas-slate">Current distribution by status.</p>
            <div class="mt-8 space-y-5">
                @php $maxStatus = max(1, max($statusCounts)); @endphp
                @foreach($statusCounts as $label => $count)
                    <div>
                        <div class="mb-2 flex items-center justify-between text-sm">
                            <span class="font-semibold capitalize text-neutral-700">{{ $label }}</span>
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

    <section class="mt-8 grid gap-6 xl:grid-cols-2">
        <div class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
            <div class="mb-5 flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight">Top Providers</h2>
                    <p class="mt-1 text-sm text-saas-slate">Sorted by booking volume.</p>
                </div>
                <a href="{{ route('admin.providers.performance') }}" class="rounded-lg border border-saas-border px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">View report</a>
            </div>
            <div class="divide-y divide-neutral-200">
                @forelse($topProviders as $provider)
                    <div class="flex items-center justify-between gap-4 py-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ $provider->profileImageUrl() }}" alt="{{ $provider->name }}" class="h-10 w-10 rounded-full object-cover">
                            <div>
                                <p class="font-semibold text-saas-navy">{{ $provider->name }}</p>
                                <p class="text-xs text-saas-slate">{{ $provider->specialization }}</p>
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
            <h2 class="text-2xl font-semibold tracking-tight">Recently Added Providers</h2>
            <div class="mt-5 divide-y divide-neutral-200">
                @forelse($recentProviders as $provider)
                    <div class="flex items-center justify-between gap-4 py-4">
                        <div>
                            <p class="font-semibold text-saas-navy">{{ $provider->name }}</p>
                            <p class="mt-1 text-xs text-saas-slate">{{ $provider->specialization }}</p>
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
    <section class="overflow-hidden rounded-xl border border-saas-border bg-saas-surface shadow-sm">
        <div class="grid gap-0 lg:grid-cols-[1fr_0.9fr]">
            <div class="flex flex-col justify-center px-6 py-10 sm:px-10 lg:px-12 lg:py-16">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Digital Cafe Online marketplace</p>
                <h1 class="mt-4 max-w-3xl text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Find Trusted Services Near You</h1>
                <p class="mt-5 max-w-2xl text-base leading-8 text-saas-slate">Browse verified service providers, compare options, and connect with professionals quickly and easily.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('services.catalog') }}" class="rounded-lg border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-saas-surface hover:text-saas-navy">Browse Services</a>
                    <a href="mailto:hello@example.com" class="rounded-lg border border-saas-border px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Contact Us</a>
                </div>
            </div>
            <div class="min-h-[280px] bg-saas-bg lg:min-h-[460px]">
                <img src="https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=1200&q=85" alt="Digital cafe workspace" loading="eager" class="h-full w-full object-cover">
            </div>
        </div>
    </section>

    <section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['label' => 'Services Available', 'value' => $availableServices.'+'],
            ['label' => 'Categories Available', 'value' => $categoriesAvailable],
            ['label' => 'Registered Providers', 'value' => $registeredProviders.'+'],
            ['label' => 'Satisfaction Rate', 'value' => $customerSatisfactionRate],
        ] as $card)
            <article class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-slate-light">{{ $card['label'] }}</p>
                <p class="mt-5 text-4xl font-semibold tracking-tight text-saas-navy">{{ $card['value'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-10">
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Featured services</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight text-saas-navy">Popular ways to get work done</h2>
            </div>
            <a href="{{ route('services.catalog') }}" class="w-fit rounded-lg border border-saas-border px-4 py-2.5 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">View all services</a>
        </div>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse($recommendedServices as $service)
                @php
                    $image = $service->coverImageUrl();
                @endphp
                <article class="overflow-hidden rounded-xl border border-saas-border bg-saas-surface shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                    <img src="{{ $image }}" alt="{{ $service->name }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-4">
                            <h3 class="text-xl font-semibold tracking-tight text-saas-navy">{{ $service->name }}</h3>
                            <span class="shrink-0 text-sm font-semibold text-saas-navy">
                                @if($service->hasApprovedCafeCharge())
                                    ₹{{ number_format((float) $service->cafe_service_charge, 2) }}
                                @else
                                    Fee pending review
                                @endif
                            </span>
                        </div>
                        <p class="mt-3 line-clamp-2 min-h-[3rem] text-sm leading-6 text-saas-slate">{{ $service->description }}</p>
                        @if($service->provider)
                            <p class="mt-3 text-xs font-semibold uppercase tracking-[0.14em] text-saas-slate">{{ $service->provider->name }}</p>
                        @endif
                        <a href="{{ route('services.show', $service) }}" class="mt-5 inline-flex rounded-lg border border-saas-navy bg-saas-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-saas-surface hover:text-saas-navy">View Details</a>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-saas-border bg-saas-bg p-10 text-center text-saas-slate md:col-span-2 xl:col-span-3">Featured services will appear here after review and approval.</div>
            @endforelse
        </div>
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
                    <h3 class="text-lg font-semibold tracking-tight text-saas-navy">{{ $feature['title'] }}</h3>
                    <p class="mt-3 text-sm leading-6 text-saas-slate">{{ $feature['copy'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="mt-10 grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
        <div class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
            <h2 class="text-2xl font-semibold tracking-tight">Upcoming bookings</h2>
            <div class="mt-6 divide-y divide-neutral-200">
                @forelse($upcomingBookingList as $booking)
                    <div class="py-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="font-semibold">{{ $booking->service->name }}</p>
                                @if($booking->provider)
                                    <p class="mt-1 text-sm text-saas-slate">Provider: {{ $booking->provider->name }}</p>
                                @endif
                                <p class="mt-1 text-sm text-saas-slate">{{ $booking->booking_date->format('M d, Y') }} at {{ substr($booking->booking_time, 0, 5) }}</p>
                            </div>
                            <x-status-badge :status="$booking->status" />
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-saas-border bg-saas-bg p-10 text-center">
                        <p class="font-semibold text-saas-navy">No upcoming bookings</p>
                        <p class="mt-2 text-sm text-saas-slate">Browse services to schedule your next appointment.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
            <h2 class="text-2xl font-semibold tracking-tight">Recent activity</h2>
            <div class="mt-6 divide-y divide-neutral-200">
                @forelse($recentBookings as $booking)
                    <div class="grid gap-3 py-4 sm:grid-cols-[1fr_auto] sm:items-center">
                        <div>
                            <p class="font-semibold">{{ $booking->service->name }}</p>
                            @if($booking->provider)
                                <p class="mt-1 text-sm text-saas-slate">Provider: {{ $booking->provider->name }}</p>
                            @endif
                            <p class="mt-1 text-sm text-saas-slate">{{ $booking->created_at->diffForHumans() }}</p>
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

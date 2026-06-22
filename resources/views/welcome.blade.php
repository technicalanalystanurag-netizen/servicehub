@extends('layouts.app')

@section('content')
@php
    $heroSlides = [
        ['image' => 'https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=1800&q=85', 'label' => 'Business consultation'],
        ['image' => 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=1800&q=85', 'label' => 'Home maintenance'],
        ['image' => 'https://images.unsplash.com/photo-1527515637462-cff94eecc1ac?auto=format&fit=crop&w=1800&q=85', 'label' => 'Professional cleaning'],
        ['image' => 'https://images.unsplash.com/photo-1515377905703-c4788e51af15?auto=format&fit=crop&w=1800&q=85', 'label' => 'Wellness and beauty'],
        ['image' => 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=1800&q=85', 'label' => 'Skilled technician'],
        ['image' => 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=1800&q=85', 'label' => 'Customer service'],
    ];
    $featuredServices = [
        ['name' => 'Home Maintenance', 'price' => 'RM 120', 'duration' => '90 min', 'image' => 'https://images.unsplash.com/photo-1503387762-592deb58ef4e?auto=format&fit=crop&w=900&q=80', 'copy' => 'Reliable property care for everyday repairs and improvements.'],
        ['name' => 'Private Cleaning', 'price' => 'RM 100', 'duration' => '180 min', 'image' => 'https://images.unsplash.com/photo-1585421514738-01798e348b17?auto=format&fit=crop&w=900&q=80', 'copy' => 'Detailed cleaning for homes, apartments, and private offices.'],
        ['name' => 'Technical Support', 'price' => 'RM 140', 'duration' => '120 min', 'image' => 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?auto=format&fit=crop&w=900&q=80', 'copy' => 'Experienced technicians for home systems and IT support.'],
    ];
    $categories = [
        ['name' => 'Home Services', 'image' => 'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Cleaning', 'image' => 'https://images.unsplash.com/photo-1563453392212-326f5e854473?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Repairs', 'image' => 'https://images.unsplash.com/photo-1581092918056-0c4c3acd3789?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Wellness', 'image' => 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Consulting', 'image' => 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=900&q=80'],
        ['name' => 'Maintenance', 'image' => 'https://images.unsplash.com/photo-1581092795360-fd1ca04f0952?auto=format&fit=crop&w=900&q=80'],
    ];
@endphp

<section class="relative -mt-8 min-h-screen overflow-hidden bg-neutral-950 text-white" data-slideshow>
    @foreach($heroSlides as $index => $slide)
        <div class="absolute inset-0 transition-opacity duration-1000 {{ $index === 0 ? 'opacity-100' : 'opacity-0' }}" data-slide>
            <img src="{{ $slide['image'] }}" alt="{{ $slide['label'] }}" class="h-full w-full object-cover" @if($index !== 0) loading="lazy" @endif>
            <div class="absolute inset-0 bg-black/55"></div>
        </div>
    @endforeach

    <div class="relative z-10 mx-auto flex min-h-screen max-w-7xl flex-col justify-center px-4 py-28 sm:px-6 lg:px-8">
        <div class="max-w-4xl">
            <img src="{{ asset('images/service_hub_logo.png') }}" alt="ServiceHub" class="mb-10 h-16 w-auto object-contain brightness-0 invert">
            <p class="mb-6 text-sm font-semibold uppercase tracking-[0.28em] text-white/70">Verified professional services</p>
            <h1 class="max-w-4xl text-5xl font-semibold tracking-tight sm:text-7xl lg:text-8xl">Book Trusted Services With Confidence</h1>
            <p class="mt-8 max-w-2xl text-lg leading-8 text-white/80">Find, book, and manage professional services through a modern and reliable platform.</p>
            <div class="mt-10 flex flex-wrap gap-3">
                <a href="{{ route('services.index') }}" class="bg-white px-6 py-3 text-sm font-semibold text-neutral-950 transition hover:bg-neutral-200">Explore Services</a>
                <a href="{{ route('register') }}" class="border border-white/50 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Get Started</a>
            </div>
        </div>
        <div class="mt-16 grid max-w-3xl gap-6 border-t border-white/25 pt-8 sm:grid-cols-3">
            @foreach(['10,000+ Bookings', '500+ Service Providers', '98% Satisfaction Rate'] as $stat)
                <p class="text-sm font-semibold text-white/85">{{ $stat }}</p>
            @endforeach
        </div>
    </div>

    <button type="button" class="absolute left-4 top-1/2 z-20 hidden h-12 w-12 -translate-y-1/2 border border-white/40 text-2xl text-white transition hover:bg-white hover:text-neutral-950 md:block" data-prev aria-label="Previous slide">‹</button>
    <button type="button" class="absolute right-4 top-1/2 z-20 hidden h-12 w-12 -translate-y-1/2 border border-white/40 text-2xl text-white transition hover:bg-white hover:text-neutral-950 md:block" data-next aria-label="Next slide">›</button>
    <div class="absolute bottom-8 left-1/2 z-20 flex -translate-x-1/2 gap-2">
        @foreach($heroSlides as $index => $slide)
            <button type="button" class="h-1.5 w-8 bg-white/40 transition {{ $index === 0 ? 'bg-white' : '' }}" data-indicator="{{ $index }}" aria-label="Go to slide {{ $index + 1 }}"></button>
        @endforeach
    </div>
</section>

<section class="border-b border-neutral-200 bg-white">
    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 text-sm font-semibold text-neutral-700 sm:grid-cols-5 sm:px-6 lg:px-8">
        @foreach(['Trusted by Thousands', 'Fast Booking', 'Secure Platform', 'Verified Services', 'Customer Support'] as $item)
            <div class="flex items-center gap-3">
                <span class="h-2 w-2 bg-neutral-950"></span>
                {{ $item }}
            </div>
        @endforeach
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
    <div class="mb-12 max-w-2xl">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Featured services</p>
        <h2 class="mt-4 text-4xl font-semibold tracking-tight text-neutral-950 sm:text-5xl">A curated marketplace for essential work.</h2>
    </div>
    <div class="grid gap-8 lg:grid-cols-3">
        @foreach($featuredServices as $service)
            <article class="group border border-neutral-200 bg-white">
                <div class="aspect-[4/3] overflow-hidden bg-neutral-100">
                    <img src="{{ $service['image'] }}" alt="{{ $service['name'] }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                </div>
                <div class="p-6">
                    <div class="flex items-start justify-between gap-5">
                        <h3 class="text-2xl font-semibold tracking-tight">{{ $service['name'] }}</h3>
                        <p class="text-sm font-semibold">{{ $service['price'] }}</p>
                    </div>
                    <p class="mt-2 text-sm text-neutral-500">{{ $service['duration'] }}</p>
                    <p class="mt-5 leading-7 text-neutral-600">{{ $service['copy'] }}</p>
                    <a href="{{ route('services.index') }}" class="mt-6 inline-flex border border-neutral-950 px-4 py-2.5 text-sm font-semibold text-neutral-950 transition hover:bg-neutral-950 hover:text-white">Book</a>
                </div>
            </article>
        @endforeach
    </div>
</section>

<section class="border-y border-neutral-200 bg-neutral-50">
    <div class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
        <div class="grid gap-12 lg:grid-cols-3">
            @foreach([['01', 'Browse Services'], ['02', 'Book Instantly'], ['03', 'Get The Job Done']] as $step)
                <div>
                    <p class="text-7xl font-semibold tracking-tight text-neutral-300">{{ $step[0] }}</p>
                    <h3 class="mt-8 text-2xl font-semibold">{{ $step[1] }}</h3>
                    <p class="mt-4 leading-7 text-neutral-600">A clear, focused workflow that keeps booking professional services simple from discovery to completion.</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="mx-auto grid max-w-7xl gap-12 px-4 py-24 sm:px-6 lg:grid-cols-2 lg:px-8">
    <img src="https://images.unsplash.com/photo-1556745757-8d76bdb6984b?auto=format&fit=crop&w=1200&q=85" alt="Premium customer support" loading="lazy" class="h-full min-h-[520px] w-full object-cover">
    <div class="flex flex-col justify-center">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Why choose ServiceHub</p>
        <h2 class="mt-4 text-4xl font-semibold tracking-tight text-neutral-950 sm:text-5xl">Trust, clarity, and control in every booking.</h2>
        <div class="mt-10 divide-y divide-neutral-200 border-y border-neutral-200">
            @foreach(['Verified providers', 'Transparent pricing', 'Secure bookings', 'Easy management', 'Fast support'] as $benefit)
                <div class="flex items-center justify-between py-5">
                    <p class="text-lg font-medium">{{ $benefit }}</p>
                    <span class="text-neutral-400">✓</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="bg-neutral-950 text-white">
    <div class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
        <div class="mb-12 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-white/50">Featured service categories</p>
                <h2 class="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">Services for the way people live and work.</h2>
            </div>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($categories as $category)
                <article class="group relative min-h-72 overflow-hidden">
                    <img src="{{ $category['image'] }}" alt="{{ $category['name'] }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105">
                    <div class="absolute inset-0 bg-black/45"></div>
                    <div class="relative flex h-full min-h-72 items-end p-6">
                        <h3 class="text-3xl font-semibold tracking-tight">{{ $category['name'] }}</h3>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
    <div class="grid gap-10 lg:grid-cols-[0.9fr_1.1fr]">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Featured providers</p>
            <h2 class="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">Professionals selected for reliability.</h2>
        </div>
        <div class="grid gap-6 sm:grid-cols-3">
            @foreach([
                ['name' => 'Amelia Tan', 'role' => 'Interior care specialist', 'image' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=500&q=80'],
                ['name' => 'Daniel Lee', 'role' => 'Certified technician', 'image' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=500&q=80'],
                ['name' => 'Maya Chen', 'role' => 'Wellness consultant', 'image' => 'https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=500&q=80'],
            ] as $provider)
                <article class="border border-neutral-200 bg-white">
                    <img src="{{ $provider['image'] }}" alt="{{ $provider['name'] }}" loading="lazy" class="aspect-square w-full object-cover grayscale">
                    <div class="p-5">
                        <h3 class="text-lg font-semibold">{{ $provider['name'] }}</h3>
                        <p class="mt-1 text-sm text-neutral-500">{{ $provider['role'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="border-y border-neutral-200 bg-neutral-50">
    <div class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
        <div class="mb-12 max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Customer testimonials</p>
            <h2 class="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">Quietly excellent service experiences.</h2>
        </div>
        <div class="grid gap-6 lg:grid-cols-3">
            @foreach([
                ['name' => 'Rachel Lim', 'image' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=400&q=80', 'review' => 'The booking process felt effortless, and the provider arrived exactly on time.'],
                ['name' => 'Marcus Wong', 'image' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=400&q=80', 'review' => 'Transparent pricing and clear status updates made the whole experience feel dependable.'],
                ['name' => 'Nadia Rahman', 'image' => 'https://images.unsplash.com/photo-1554151228-14d9def656e4?auto=format&fit=crop&w=400&q=80', 'review' => 'ServiceHub has become my go-to for cleaning and maintenance appointments.'],
            ] as $testimonial)
                <article class="border border-neutral-200 bg-white p-6">
                    <div class="flex items-center gap-4">
                        <img src="{{ $testimonial['image'] }}" alt="{{ $testimonial['name'] }}" loading="lazy" class="h-14 w-14 object-cover grayscale">
                        <div>
                            <h3 class="font-semibold">{{ $testimonial['name'] }}</h3>
                            <p class="text-sm text-neutral-500">★★★★★</p>
                        </div>
                    </div>
                    <p class="mt-6 leading-7 text-neutral-700">“{{ $testimonial['review'] }}”</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-24 sm:px-6 lg:px-8">
    <div class="grid gap-8 border-y border-neutral-200 py-12 sm:grid-cols-4">
        @foreach(['Total Services' => '120+', 'Total Bookings' => '10k+', 'Active Users' => '8.4k', 'Satisfaction Rate' => '98%'] as $label => $value)
            <div>
                <p class="text-5xl font-semibold tracking-tight">{{ $value }}</p>
                <p class="mt-3 text-sm font-semibold uppercase tracking-[0.2em] text-neutral-500">{{ $label }}</p>
            </div>
        @endforeach
    </div>
</section>

<section class="mx-auto grid max-w-7xl gap-12 px-4 pb-24 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:px-8">
    <div>
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">FAQ</p>
        <h2 class="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">Questions before booking.</h2>
    </div>
    <div class="divide-y divide-neutral-200 border-y border-neutral-200">
        @foreach([
            ['How do bookings work?', 'Browse a service, choose a date and time, then submit your request. You can follow the status from your dashboard.'],
            ['Can I cancel bookings?', 'Cancellation policies depend on provider rules. Contact support or your provider as early as possible.'],
            ['How do payments work?', 'ServiceHub keeps pricing transparent. Payment handling can be connected to your preferred payment workflow.'],
            ['How do providers get verified?', 'Providers are reviewed for service fit, responsiveness, and operational quality before being listed.'],
        ] as $faq)
            <details class="group py-6">
                <summary class="flex cursor-pointer list-none items-center justify-between text-lg font-semibold">
                    {{ $faq[0] }}
                    <span class="text-neutral-400 transition group-open:rotate-45">+</span>
                </summary>
                <p class="mt-4 max-w-2xl leading-7 text-neutral-600">{{ $faq[1] }}</p>
            </details>
        @endforeach
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 pb-24 sm:px-6 lg:px-8">
    <div class="border border-neutral-200 bg-neutral-950 px-8 py-16 text-white sm:px-12">
        <div class="max-w-3xl">
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-white/50">Ready when you are</p>
            <h2 class="mt-4 text-4xl font-semibold tracking-tight sm:text-6xl">Ready to Book Your Next Service?</h2>
            <div class="mt-10 flex flex-wrap gap-3">
                <a href="{{ route('services.index') }}" class="bg-white px-6 py-3 text-sm font-semibold text-neutral-950 transition hover:bg-neutral-200">Explore Services</a>
                <a href="{{ route('register') }}" class="border border-white/40 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Create Account</a>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-slideshow]');
    if (!root) return;

    const slides = [...root.querySelectorAll('[data-slide]')];
    const indicators = [...root.querySelectorAll('[data-indicator]')];
    let index = 0;

    const show = (next) => {
        index = (next + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            slide.classList.toggle('opacity-100', i === index);
            slide.classList.toggle('opacity-0', i !== index);
        });
        indicators.forEach((indicator, i) => {
            indicator.classList.toggle('bg-white', i === index);
            indicator.classList.toggle('bg-white/40', i !== index);
        });
    };

    root.querySelector('[data-prev]')?.addEventListener('click', () => show(index - 1));
    root.querySelector('[data-next]')?.addEventListener('click', () => show(index + 1));
    indicators.forEach((indicator) => indicator.addEventListener('click', () => show(Number(indicator.dataset.indicator))));
    setInterval(() => show(index + 1), 6000);
});
</script>
@endsection

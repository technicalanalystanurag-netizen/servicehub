@props([
    'service',
    'showCategory' => true,
])

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-saas-border bg-white transition duration-300 hover:shadow-lg hover:shadow-saas-navy/10">
    <div class="relative aspect-[4/3] overflow-hidden bg-saas-bg">
        <img src="{{ $service->coverImageUrl() }}" alt="{{ $service->coverImageAlt() }}"
             width="900" height="675" loading="lazy" decoding="async"
             class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @if($service->is_featured)
            <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-saas-navy shadow-sm">Featured</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-display text-sm font-semibold leading-snug text-saas-navy">
            {{ $service->hindi_name ?? $service->name }}
        </h3>
        @if($service->hindi_name)
            <p class="mt-0.5 text-xs font-medium text-saas-slate">{{ $service->name }}</p>
        @endif

        @if($showCategory && $service->category)
            <a href="{{ route('services.catalog', ['category' => $service->category->slug]) }}"
               class="mt-2 inline-flex w-fit items-center gap-1 rounded-full border border-saas-border bg-saas-bg px-2.5 py-0.5 text-xs font-medium text-saas-navy transition hover:border-saas-navy">
                {{ $service->category->emoji ?? '' }} {{ $service->category->name }}
            </a>
        @endif

        <dl class="mt-3 space-y-1.5 rounded-xl bg-saas-bg p-3">
            <div class="flex items-baseline justify-between gap-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-saas-slate">Digital Cafe charge</dt>
                <dd class="text-right">
                    @if($service->requiresManualQuote())
                        <span class="text-sm font-semibold text-saas-navy">Quote after review</span>
                    @elseif($service->hasApprovedCafeCharge())
                        <span class="text-base font-bold text-saas-orange-text">₹{{ number_format((float) $service->cafe_service_charge, 2) }}</span>
                    @else
                        <span class="text-sm font-semibold text-saas-warning">Pending</span>
                    @endif
                </dd>
            </div>
            <div class="flex items-baseline justify-between gap-2 text-xs text-saas-slate">
                <dt>Govt fee</dt>
                <dd class="text-right font-medium text-saas-navy">
                    @if($service->hasVerifiedGovernmentFee())
                        ₹{{ number_format((float) $service->government_fee, 2) }}
                    @else
                        {{ $service->government_fee_note ?: 'Pending official verification' }}
                    @endif
                </dd>
            </div>
            <div class="flex items-baseline justify-between gap-2 border-t border-saas-border pt-1.5 text-xs font-bold text-saas-navy">
                <dt>Total payable</dt>
                <dd class="text-right">
                    @if($service->totalPayable() !== null)
                        ₹{{ number_format($service->totalPayable(), 2) }}
                    @else
                        Pending verification
                    @endif
                </dd>
            </div>
        </dl>

        @if($service->short_description)
            <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-saas-slate">{{ $service->short_description }}</p>
        @endif

        <div class="mt-auto flex flex-col gap-2 pt-4">
            <a href="{{ route('services.show', $service) }}"
               class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-saas-border bg-white px-4 py-2.5 text-center text-xs font-semibold text-saas-navy transition hover:bg-saas-bg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                View Details
            </a>
            @if($service->requiresManualQuote())
                <a href="{{ route('services.custom-task') }}"
                   class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-saas-orange px-4 py-2.5 text-center text-xs font-semibold text-saas-navy transition hover:bg-saas-orange-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-navy">
                    Request a Quote
                </a>
            @elseif($service->hasApprovedCafeCharge())
                <a href="{{ route('services.apply', $service) }}"
                   class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-saas-orange px-4 py-2.5 text-center text-xs font-semibold text-saas-navy transition hover:bg-saas-orange-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-navy">
                    Apply Now
                    <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                </a>
            @else
                <a href="{{ route('contact') }}"
                   class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-saas-navy px-4 py-2.5 text-center text-xs font-semibold text-white transition hover:bg-saas-navy-light focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-saas-orange">
                    Ask About Availability
                </a>
            @endif
        </div>
    </div>
</article>

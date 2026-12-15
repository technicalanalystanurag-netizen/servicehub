@php
    $footerCategories = \App\Models\ServiceCategory::where('is_active', 1)
        ->orderBy('sort_order')
        ->take(8)
        ->get(['name', 'slug', 'emoji']);
    $footerWhatsAppNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number'));
@endphp

<footer class="bg-saas-navy text-white">
    <div class="mx-auto max-w-screen-2xl px-4 py-14 sm:px-6 lg:px-8 xl:px-12 2xl:px-16">

        <div class="grid gap-10 lg:grid-cols-[1.5fr_0.9fr_0.9fr_0.9fr]">

            {{-- Brand column --}}
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-white">
                    <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}"
                         alt="{{ config('ui.brand.name') }}"
                         class="h-12 w-auto object-contain brightness-0 invert">
                    <span class="text-[1.2rem] font-bold tracking-[0.02em] font-display">{{ config('ui.brand.name') }}</span>
                </a>
                <p class="mt-5 max-w-xs text-sm leading-7 text-white/80">
                    {{ config('ui.brand.description') }}
                </p>
                <p class="mt-3 text-sm font-semibold text-saas-orange-light">{{ config('ui.brand.tagline') }}</p>

                {{-- WhatsApp CTA --}}
                @if(! app()->environment('qa') && $footerWhatsAppNumber !== '')
                    <a href="https://wa.me/{{ $footerWhatsAppNumber }}"
                       target="_blank" rel="noopener"
                       class="mt-5 inline-flex items-center gap-2 rounded-xl bg-green-700 hover:bg-green-800 px-4 py-2.5 text-sm font-semibold text-white transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        💬 WhatsApp pe baat karein
                    </a>
                @endif
            </div>

            {{-- Digital Services --}}
            <div>
                <h3 class="font-sans font-bold text-xs uppercase tracking-[0.2em] text-saas-orange-light">
                    Digital Services
                </h3>
                <ul class="mt-5 space-y-3 text-sm font-sans text-white/85">
                    @foreach($footerCategories as $cat)
                        <li>
                            <a href="{{ route('services.category', ['category' => $cat->slug]) }}"
                               class="hover:text-saas-orange-light transition-colors">
                                {{ $cat->emoji }} {{ $cat->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Customer Support --}}
            <div>
                <h3 class="font-sans font-bold text-xs uppercase tracking-[0.2em] text-saas-orange-light">
                    Customer Support
                </h3>
                <ul class="mt-5 space-y-3 text-sm font-sans text-white/85">
                    <li><a href="{{ route('orders.track') }}" class="hover:text-saas-orange-light transition-colors">🔍 Track Order</a></li>
                    <li><a href="{{ route('services.catalog') }}" class="hover:text-saas-orange-light transition-colors">📋 All Services</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-saas-orange-light transition-colors">📞 Help Center</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-saas-orange-light transition-colors">🔐 Customer Login</a></li>
                    <li><a href="{{ route('provider.login') }}" class="hover:text-saas-orange-light transition-colors">👨‍💻 Operator Portal</a></li>
                </ul>
            </div>

            {{-- Policies --}}
            <div>
                <h3 class="font-sans font-bold text-xs uppercase tracking-[0.2em] text-saas-orange-light">
                    Policies
                </h3>
                <ul class="mt-5 space-y-3 text-sm font-sans text-white/85">
                    <li><a href="{{ route('privacy') }}" class="hover:text-saas-orange-light transition-colors">Privacy Policy</a></li>
                    <li><a href="{{ route('terms') }}" class="hover:text-saas-orange-light transition-colors">Terms &amp; Conditions</a></li>
                    <li><a href="{{ route('refund') }}" class="hover:text-saas-orange-light transition-colors">Refund Policy</a></li>
                    <li><a href="{{ route('data.deletion') }}" class="hover:text-saas-orange-light transition-colors">Data Deletion Policy</a></li>
                </ul>

                @if(! app()->environment('qa') && (config('ui.business.address') || config('ui.business.phone')))
                    <div class="mt-6 space-y-2 text-xs text-white/70">
                        @if(config('ui.business.address'))
                            <p>📍 {{ config('ui.business.address') }}</p>
                        @endif
                        @if(config('ui.business.phone'))
                            <p>📞 <a href="tel:{{ config('ui.business.phone') }}" class="hover:text-saas-orange-light">{{ config('ui.business.phone') }}</a></p>
                        @endif
                        <p>⏰ {{ config('ui.business.hours') }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Bottom bar --}}
        <div class="mt-12 border-t border-white/15 pt-8 text-center">
            <p class="text-xs font-mono text-white/60">{{ config('ui.footer.copyright') }}</p>
            <div class="mx-auto mt-2 max-w-xl text-xs leading-5 text-white/50">
                @foreach((array) config('ui.footer.disclaimer') as $disclaimerLine)
                    <p @class(['mt-1' => ! $loop->first])>{{ $disclaimerLine }}</p>
                @endforeach
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs font-sans text-white/60">
                <a href="{{ route('privacy') }}" class="hover:text-saas-orange-light transition-colors">Privacy Policy</a>
                <span>•</span>
                <a href="{{ route('terms') }}" class="hover:text-saas-orange-light transition-colors">Terms of Service</a>
                <span>•</span>
                <a href="{{ route('refund') }}" class="hover:text-saas-orange-light transition-colors">Refund Policy</a>
                <span>•</span>
                <a href="{{ route('contact') }}" class="hover:text-saas-orange-light transition-colors">Contact</a>
                <span>•</span>
                <a href="{{ route('provider.login') }}" class="hover:text-saas-orange-light transition-colors">Operator Portal</a>
                <span>•</span>
                <a href="{{ route('admin.bookings.index') }}" class="hover:text-saas-orange-light transition-colors">Admin Portal</a>
            </div>
        </div>
    </div>
</footer>

<footer class="bg-saas-navy text-white">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="grid gap-10 lg:grid-cols-[1.4fr_0.8fr_0.8fr_0.8fr]">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-white">
                    <img src="{{ asset(config('ui.brand.logo', 'images/service_hub_logo.png')) }}" alt="{{ config('ui.brand.name') }}" class="h-12 w-auto object-contain brightness-0 invert">
                    <span class="text-[1.35rem] font-bold tracking-[0.02em] font-display">{{ config('ui.brand.name') }}</span>
                </a>
                <p class="mt-6 max-w-sm text-sm leading-7 text-white/85">{{ config('ui.brand.description') }}</p>
                <p class="mt-4 text-sm font-semibold font-sans text-saas-orange-light">{{ config('ui.brand.tagline') }}</p>
            </div>
            <div>
                <h3 class="font-sans font-bold text-sm uppercase tracking-[0.2em] text-saas-orange-light">Digital Services</h3>
                <ul class="mt-5 space-y-3 text-sm font-sans text-white/90">
                    <li><a href="{{ route('services.category', ['category' => 'identity-and-documents']) }}" class="hover:text-saas-orange-light transition-colors">Identity &amp; Documents</a></li>
                    <li><a href="{{ route('services.category', ['category' => 'government-certificates']) }}" class="hover:text-saas-orange-light transition-colors">Government Certificates</a></li>
                    <li><a href="{{ route('services.category', ['category' => 'government-schemes']) }}" class="hover:text-saas-orange-light transition-colors">Government Schemes</a></li>
                    <li><a href="{{ route('services.category', ['category' => 'education-and-exams']) }}" class="hover:text-saas-orange-light transition-colors">Education &amp; Exams</a></li>
                    <li><a href="{{ route('services.category', ['category' => 'employment-and-jobs']) }}" class="hover:text-saas-orange-light transition-colors">Employment &amp; Jobs</a></li>
                    <li><a href="{{ route('services.category', ['category' => 'digital-and-cyber-cafe-services']) }}" class="hover:text-saas-orange-light transition-colors">Digital &amp; Cyber Cafe</a></li>
                </ul>
            </div>
            <div>
                <h3 class="font-sans font-bold text-sm uppercase tracking-[0.2em] text-saas-orange-light">Customer Support</h3>
                <ul class="mt-5 space-y-3 text-sm font-sans text-white/90">
                    <li><a href="{{ route('orders.track') }}" class="hover:text-saas-orange-light transition-colors">Track Order</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-saas-orange-light transition-colors">Help Center</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-saas-orange-light transition-colors">Customer Login</a></li>
                    <li><a href="{{ route('provider.login') }}" class="hover:text-saas-orange-light transition-colors">Operator Portal</a></li>
                </ul>
            </div>
            <div>
                <h3 class="font-sans font-bold text-sm uppercase tracking-[0.2em] text-saas-orange-light">Policies</h3>
                <ul class="mt-5 space-y-3 text-sm font-sans text-white/90">
                    <li><a href="{{ route('privacy') }}" class="hover:text-saas-orange-light transition-colors">Privacy Policy</a></li>
                    <li><a href="{{ route('terms') }}" class="hover:text-saas-orange-light transition-colors">Terms &amp; Conditions</a></li>
                    <li><a href="{{ route('refund') }}" class="hover:text-saas-orange-light transition-colors">Refund Policy</a></li>
                    <li><a href="{{ route('data.deletion') }}" class="hover:text-saas-orange-light transition-colors">Data Deletion Policy</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-12 pt-8 border-t border-white/15">
            <div class="grid gap-8 md:grid-cols-3">
                <div class="text-center md:text-left">
                    <h4 class="font-display text-lg font-bold text-saas-orange-light">Business Info</h4>
                    <div class="mt-4 space-y-2 text-sm font-sans text-white/85">
                        @if(config('ui.business.address'))
                        <p class="flex items-center justify-center md:justify-start gap-2">
                            <span>📍</span>
                            <span>{{ config('ui.business.address') }}</span>
                        </p>
                        @endif
                        @if(config('ui.business.phone'))
                        <p class="flex items-center justify-center md:justify-start gap-2">
                            <span>📞</span>
                            <a href="tel:{{ config('ui.business.phone') }}" class="underline underline-offset-2 hover:text-saas-orange-light transition-colors">{{ config('ui.business.phone') }}</a>
                        </p>
                        @endif
                        @if(config('ui.business.whatsapp'))
                        <p class="flex items-center justify-center md:justify-start gap-2">
                            <span>💬</span>
                            <a href="https://wa.me/{{ config('ui.business.whatsapp') }}" target="_blank" rel="noopener" class="underline underline-offset-2 hover:text-saas-orange-light transition-colors">WhatsApp Support</a>
                        </p>
                        @endif
                        <p class="flex items-center justify-center md:justify-start gap-2">
                            <span>⏰</span>
                            <span>Desk Hours: {{ config('ui.business.hours') }}</span>
                        </p>
                    </div>
                </div>

                <div class="text-center md:text-left">
                    <h4 class="font-display text-lg font-bold text-saas-orange-light">Quick Links</h4>
                    <div class="mt-4 space-y-2 text-sm font-sans text-white/85">
                        <p><a href="{{ route('services.catalog') }}" class="underline underline-offset-2 hover:text-saas-orange-light transition-colors">All Digital Services</a></p>
                        <p><a href="{{ route('orders.track') }}" class="underline underline-offset-2 hover:text-saas-orange-light transition-colors">Track Order</a></p>
                        <p><a href="{{ route('privacy') }}" class="underline underline-offset-2 hover:text-saas-orange-light transition-colors">Privacy Policy</a></p>
                        <p><a href="{{ route('terms') }}" class="underline underline-offset-2 hover:text-saas-orange-light transition-colors">Terms of Service</a></p>
                    </div>
                </div>

                <div class="text-center md:text-right">
                    <h4 class="font-display text-lg font-bold text-saas-orange-light">Service Categories</h4>
                    <div class="mt-4 space-y-2 text-sm font-sans text-white/85">
                        @foreach(config('ui.categories') as $cat)
                        <p>{{ $cat }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-12 pt-8 border-t border-white/15 text-center">
            <p class="text-xs font-mono text-white/70">{{ config('ui.footer.copyright') }}</p>
            <p class="mt-2 text-xs text-white/60 max-w-3xl mx-auto">{{ config('ui.footer.disclaimer') }}</p>
            <div class="mt-2 flex items-center justify-center gap-4 text-xs font-sans text-white/70">
                <a href="{{ route('privacy') }}" class="hover:text-saas-orange-light transition-colors">Privacy Policy</a>
                <span>•</span>
                <a href="{{ route('terms') }}" class="hover:text-saas-orange-light transition-colors">Terms of Service</a>
                <span>•</span>
                <a href="{{ route('refund') }}" class="hover:text-saas-orange-light transition-colors">Refund Policy</a>
                <span>•</span>
                <a href="{{ route('contact') }}" class="hover:text-saas-orange-light transition-colors">Contact</a>
            </div>
            <div class="mt-2 flex items-center justify-center gap-3">
                <a href="{{ route('provider.login') }}" class="hover:text-saas-orange-light transition-colors font-sans text-xs">Operator Portal</a>
                <span class="text-white/40">•</span>
                <a href="{{ route('admin.bookings.index') }}" class="hover:text-saas-orange-light transition-colors font-sans text-xs">Admin Portal</a>
            </div>
        </div>
    </div>
</footer>
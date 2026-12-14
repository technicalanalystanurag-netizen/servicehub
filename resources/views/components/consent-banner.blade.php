{{-- Consent Banner Component --}}
@php
    $categories = $categories ?? [
        ['key' => 'necessary', 'label' => 'Necessary', 'description' => 'Required for the website to function.', 'required' => true],
        ['key' => 'analytics', 'label' => 'Analytics', 'description' => 'Help us understand how visitors use the site.', 'required' => false],
        ['key' => 'marketing', 'label' => 'Marketing', 'description' => 'Used to deliver relevant ads.', 'required' => false],
    ];
    $consent = $consent ?? ['necessary' => true, 'analytics' => false, 'marketing' => false];
@endphp
@php
    $categories = $categories ?? [
        ['key' => 'necessary', 'label' => 'Necessary', 'description' => 'Required for the site to function.', 'required' => true],
        ['key' => 'analytics', 'label' => 'Analytics', 'description' => 'Helps us understand site usage.', 'required' => false],
        ['key' => 'marketing', 'label' => 'Marketing', 'description' => 'Used for personalized ads.', 'required' => false],
    ];
    $consent = $consent ?? ['necessary' => true, 'analytics' => false, 'marketing' => false];
@endphp
<div id="consent-banner" 
     class="fixed bottom-0 left-0 right-0 z-50 bg-saas-surface border-t border-saas-border shadow-xl"
     role="dialog"
     aria-label="Cookie consent"
     x-data="consentBanner()"
     x-init="init()"
     x-cloak>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 p-4">
            {{-- Banner Content --}}
            <div class="md:col-span-3">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0 text-saas-orange-text">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-display text-lg font-semibold text-saas-navy">We Value Your Privacy</h3>
                        <p class="mt-1 text-sm text-saas-slate">
                            We use cookies to enhance your experience, analyze site traffic, and deliver personalized advertisements. 
                            By clicking "Accept All", you consent to our use of cookies. 
                            <a href="{{ route('privacy') }}" class="text-saas-orange-text hover:underline">Read our Privacy Policy</a>.
                        </p>
                    </div>
                </div>

                {{-- Category Toggles --}}
                <div class="mt-4 space-y-2" x-show="showDetails">
                    <template x-for="category in categories" :key="category.key">
                        <div class="flex items-center justify-between p-3 bg-saas-bg rounded-lg border border-saas-border"
                             :class="{ 'opacity-50 pointer-events-none': category.required }">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" 
                                       :id="'consent-' + category.key"
                                       :checked="consent[category.key]"
                                       @change="toggleCategory(category.key)"
                                       :disabled="category.required"
                                       class="w-4 h-4 text-saas-orange-text border-saas-border rounded focus:ring-2 focus:ring-saas-orange">
                                <label :for="'consent-' + category.key" class="cursor-pointer flex flex-col">
                                    <span class="font-medium text-sm text-saas-navy" x-text="category.label"></span>
                                    <span class="text-xs text-saas-slate" x-text="category.description"></span>
                                </label>
                            </div>
                            <span class="text-xs text-saas-slate" x-show="category.required">Required</span>
                        </div>
                    </template>
                </div>

                <button type="button" 
                        @click="showDetails = !showDetails"
                        class="mt-3 text-sm font-medium text-saas-orange-text hover:underline flex items-center gap-1">
                    <span x-text="showDetails ? 'Show less' : 'Customize preferences'"></span>
                    <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': showDetails }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
            </div>

            {{-- Action Buttons --}}
            <div class="md:col-span-1 flex flex-col gap-2">
                <button type="button" 
                        @click="acceptAll"
                        class="w-full bg-saas-orange hover:bg-saas-orange-dark text-white px-4 py-3 rounded-xl font-semibold transition text-sm sm:text-base">
                    Accept All
                </button>
                <button type="button" 
                        @click="acceptNecessary"
                        class="w-full bg-saas-surface border border-saas-border hover:bg-saas-border text-saas-navy px-4 py-3 rounded-xl font-medium transition text-sm sm:text-base">
                    Necessary Only
                </button>
                <p class="text-xs text-saas-slate text-center mt-2">
                    You can change your preferences anytime via the 
                    <a href="{{ route('privacy') }}" class="text-saas-orange-text hover:underline">Privacy Policy</a>.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function consentBanner() {
    return {
        categories: @json($categories),
        consent: @json($consent),
        showDetails: false,
        
        init() {
            // Check if user has already consented
            if (this.hasConsented()) {
                this.$el.remove();
                return;
            }
            
            // Load saved consent from cookie
            this.loadConsent();
        },
        
        hasConsented() {
            return document.cookie.split('; ').some(row => row.startsWith('digitalcafe_consent='));
        },
        
        loadConsent() {
            const cookie = document.cookie.split('; ').find(row => row.startsWith('digitalcafe_consent='));
            if (cookie) {
                try {
                    const saved = JSON.parse(decodeURIComponent(cookie.split('=')[1]));
                    this.consent = { ...this.consent, ...saved };
                } catch (e) {
                    console.warn('Failed to parse consent cookie:', e);
                }
            }
        },
        
        saveConsent() {
            const cookieValue = encodeURIComponent(JSON.stringify({
                ...this.consent,
                timestamp: new Date().toISOString(),
                version: '1.0'
            }));
            
            const expiryDate = new Date();
            expiryDate.setFullYear(expiryDate.getFullYear() + 1);
            
            document.cookie = `digitalcafe_consent=${cookieValue}; expires=${expiryDate.toUTCString()}; path=/; Secure; SameSite=Lax`;
        },
        
        toggleCategory(key) {
            if (this.categories.find(c => c.key === key)?.required) return;
            
            this.consent[key] = !this.consent[key];
            this.saveConsent();
            this.updateScriptLoading(key, this.consent[key]);
        },
        
        acceptAll() {
            Object.keys(this.consent).forEach(key => {
                if (key !== 'timestamp' && key !== 'version') {
                    this.consent[key] = true;
                }
            });
            this.saveConsent();
            this.loadAllScripts();
            this.$el.remove();
        },
        
        acceptNecessary() {
            // Keep only necessary (already true by default)
            Object.keys(this.consent).forEach(key => {
                if (key !== 'necessary' && key !== 'timestamp' && key !== 'version') {
                    this.consent[key] = false;
                }
            });
            this.saveConsent();
            this.$el.remove();
        },
        
        updateScriptLoading(categoryKey, enabled) {
            // This would trigger loading/unloading of third-party scripts
            // For now, we just dispatch an event that the main layout can listen to
            window.dispatchEvent(new CustomEvent('consent:change', {
                detail: { category: categoryKey, enabled }
            }));
        },
        
        loadAllScripts() {
            window.dispatchEvent(new CustomEvent('consent:all-accepted'));
        }
    }
}
</script>

<style>
@keyframes slideUp {
    from { opacity: 0; transform: translateY(100%); }
    to { opacity: 1; transform: translateY(0); }
}

#consent-banner {
    animation: slideUp 0.3s ease-out;
}

[x-cloak] { display: none !important; }
</style>
// Consent Management System for Digital Cafe Online
// Handles third-party script loading based on user consent

(function() {
    'use strict';

    // Script registry - maps script keys to loading functions
    const scriptRegistry = {
        'google-analytics': {
            load: function() {
                // Google Analytics 4
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                window.gtag = gtag;
                gtag('js', new Date());
                gtag('config', 'GA_MEASUREMENT_ID'); // Replace with actual ID
                
                const script = document.createElement('script');
                script.async = true;
                script.src = 'https://www.googletagmanager.com/gtag/js?id=GA_MEASUREMENT_ID';
                document.head.appendChild(script);
            },
            unload: function() {
                // GA doesn't support easy unloading
                console.warn('Google Analytics cannot be fully unloaded after initialization');
            }
        },
        'google-tag-manager': {
            load: function() {
                // Google Tag Manager
                const script = document.createElement('script');
                script.async = true;
                script.src = 'https://www.googletagmanager.com/gtm.js?id=GTM_XXXXXXX'; // Replace with actual ID
                document.head.appendChild(script);
                
                // Data layer
                window.dataLayer = window.dataLayer || [];
            },
            unload: function() {
                console.warn('GTM cannot be fully unloaded');
            }
        },
        'google-adsense': {
            load: function() {
                // Google AdSense
                const script = document.createElement('script');
                script.async = true;
                script.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-XXXXXXXXXXXXXXXX';
                script.crossOrigin = 'anonymous';
                document.head.appendChild(script);
                
                window.adsbygoogle = window.adsbygoogle || [];
            },
            unload: function() {
                // Remove ad slots
                document.querySelectorAll('ins.adsbygoogle').forEach(el => el.remove());
                window.adsbygoogle = window.adsbygoogle || [];
            }
        },
        'google-ads': {
            load: function() {
                // Google Ads conversion tracking
                const script = document.createElement('script');
                script.async = true;
                script.src = 'https://www.googletagmanager.com/gtag/js?id=AW-XXXXXXXXX';
                document.head.appendChild(script);
                
                window.gtag = window.gtag || function() { dataLayer.push(arguments); };
                window.dataLayer = window.dataLayer || [];
            },
            unload: function() {
                console.warn('Google Ads tracking cannot be fully unloaded');
            }
        },
        'facebook-pixel': {
            load: function() {
                // Facebook Pixel
                !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
                n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
                t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
                document,'script','https://connect.facebook.net/en_US/fbevents.js');
                fbq('init', 'PIXEL_ID'); // Replace with actual pixel ID
                fbq('track', 'PageView');
            },
            unload: function() {
                if (window.fbq) {
                    window.fbq = null;
                }
            }
        },
        'facebook-sdk': {
            load: function() {
                // Facebook SDK for login/sharing
                window.fbAsyncInit = function() {
                    FB.init({
                        appId: 'APP_ID', // Replace with actual app ID
                        cookie: true,
                        xfbml: true,
                        version: 'v18.0'
                    });
                };
                
                (function(d, s, id) {
                    var js, fjs = d.getElementsByTagName(s)[0];
                    if (d.getElementById(id)) return;
                    js = d.createElement(s); js.id = id;
                    js.src = "https://connect.facebook.net/en_US/sdk.js";
                    fjs.parentNode.insertBefore(js, fjs);
                }(document, 'script', 'facebook-jssdk'));
            },
            unload: function() {
                if (window.FB) {
                    FB.XFBML.parse();
                }
            }
        },
        'chat-widget': {
            load: function() {
                // Custom chat widget
                console.log('Chat widget loaded');
            },
            unload: function() {
                // Remove chat widget
            }
        }
    };

    // Consent state management
    const ConsentManager = {
        cookieName: 'digitalcafe_consent',
        consentCookieTTL: 365, // days

        getConsent: function() {
            const cookie = document.cookie.split('; ').find(row => row.startsWith('digitalcafe_consent='));
            if (!cookie) {
                return this.getDefaultConsent();
            }
            try {
                return JSON.parse(decodeURIComponent(cookie.split('=')[1]));
            } catch (e) {
                console.warn('Failed to parse consent cookie:', e);
                return this.getDefaultConsent();
            }
        },

        getDefaultConsent: function() {
            return {
                necessary: true,
                analytics: false,
                advertising: false,
                functional: false,
                timestamp: new Date().toISOString(),
                version: '1.0'
            };
        },

        setConsent: function(consent) {
            const consentData = {
                ...this.getDefaultConsent(),
                ...consent,
                timestamp: new Date().toISOString(),
                version: '1.0'
            };

            const expiryDate = new Date();
            expiryDate.setFullYear(expiryDate.getFullYear() + 365);

            document.cookie = `digitalcafe_consent=${encodeURIComponent(JSON.stringify(consentData))}; expires=${expiryDate.toUTCString()}; path=/; Secure; SameSite=Lax`;

            // Dispatch event for other components
            window.dispatchEvent(new CustomEvent('consent:change', { 
                detail: { consent: { ...consentData, necessary: true } } 
            }));
        },

        hasConsent: function(category) {
            const consent = this.getConsent();
            return consent[category] === true;
        },

        isScriptAllowed: function(scriptKey) {
            const categoryMap = {
                'google-analytics': 'analytics',
                'google-tag-manager': 'analytics',
                'google-adsense': 'advertising',
                'google-ads': 'advertising',
                'facebook-pixel': 'advertising',
                'facebook-sdk': 'functional',
                'chat-widget': 'functional'
            };

            const category = categoryMap[scriptKey];
            if (!category) return false; // Unknown script
            if (category === 'necessary') return true;
            return this.hasConsent(category);
        },

        loadScript: function(scriptKey) {
            const script = scriptRegistry[scriptKey];
            if (!script) {
                console.warn(`Script not registered: ${scriptKey}`);
                return false;
            }

            if (!this.isScriptAllowed(scriptKey)) {
                console.log(`Script ${scriptKey} not allowed by consent`);
                return false;
            }

            try {
                script.load();
                console.log(`Loaded script: ${scriptKey}`);
                return true;
            } catch (e) {
                console.error(`Failed to load script ${scriptKey}:`, e);
                return false;
            }
        },

        unloadScript: function(scriptKey) {
            const script = scriptRegistry[scriptKey];
            if (!script) return false;

            try {
                script.unload();
                console.log(`Unloaded script: ${scriptKey}`);
                return true;
            } catch (e) {
                console.error(`Failed to unload script ${scriptKey}:`, e);
                return false;
            }
        },

        applyConsent: function(consent) {
            const oldConsent = this.getConsent();
            this.setConsent(consent);

            // Check what changed
            const categories = ['analytics', 'advertising', 'functional'];
            categories.forEach(category => {
                const wasEnabled = oldConsent[category];
                const isEnabled = consent[category];

                if (wasEnabled && !isEnabled) {
                    // Disable scripts for this category
                    this.disableCategoryScripts(category);
                } else if (!wasEnabled && isEnabled) {
                    // Enable scripts for this category
                    this.enableCategoryScripts(category);
                }
            });

            // Dispatch event
            window.dispatchEvent(new CustomEvent('consent:updated', { 
                detail: { consent, oldConsent } 
            }));
        },

        enableCategoryScripts: function(category) {
            const categoryScripts = {
                analytics: ['google-analytics', 'google-tag-manager'],
                advertising: ['google-adsense', 'google-ads', 'facebook-pixel'],
                functional: ['facebook-sdk', 'chat-widget']
            };

            const scripts = categoryScripts[category] || [];
            scripts.forEach(scriptKey => this.loadScript(scriptKey));
        },

        disableCategoryScripts: function(category) {
            const categoryScripts = {
                analytics: ['google-analytics', 'google-tag-manager'],
                advertising: ['google-adsense', 'google-ads', 'facebook-pixel'],
                functional: ['facebook-sdk', 'chat-widget']
            };

            const scripts = categoryScripts[category] || [];
            scripts.forEach(scriptKey => this.unloadScript(scriptKey));
        },

        initialize: function() {
            const consent = this.getConsent();
            
            // Load scripts for consented categories
            if (consent.analytics) this.enableCategoryScripts('analytics');
            if (consent.advertising) this.enableCategoryScripts('advertising');
            if (consent.functional) this.enableCategoryScripts('functional');

            console.log('ConsentManager initialized with consent:', consent);
        }
    };

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => ConsentManager.initialize());
    } else {
        ConsentManager.initialize();
    }

    // Listen for consent changes from banner
    window.addEventListener('consent:change', (e) => {
        const { consent } = e.detail;
        Object.keys(consent).forEach(key => {
            if (key !== 'timestamp' && key !== 'version') {
                if (consent[key] && !ConsentManager.hasConsent(key)) {
                    ConsentManager.enableCategoryScripts(key);
                } else if (!consent[key] && ConsentManager.hasConsent(key)) {
                    ConsentManager.disableCategoryScripts(key);
                }
            });
        });
    });

    // Expose globally
    window.ConsentManager = ConsentManager;
    window.scriptRegistry = scriptRegistry;

})();
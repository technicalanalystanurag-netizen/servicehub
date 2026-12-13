<?php

namespace App\Services;

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Request;

class ConsentManager
{
    private const CONSENT_COOKIE = 'digitalcafe_consent';

    private const CONSENT_TTL_DAYS = 365;

    // Consent categories
    public const CATEGORIES = [
        'necessary' => [
            'label' => 'Necessary Cookies',
            'description' => 'Required for the website to function properly. Cannot be disabled.',
            'required' => true,
            'scripts' => [],
        ],
        'analytics' => [
            'label' => 'Analytics Cookies',
            'description' => 'Help us understand how visitors interact with our website.',
            'required' => false,
            'scripts' => ['google-analytics', 'google-tag-manager'],
        ],
        'advertising' => [
            'label' => 'Advertising Cookies',
            'description' => 'Used to deliver personalized advertisements.',
            'required' => false,
            'scripts' => ['google-adsense', 'google-ads', 'facebook-pixel'],
        ],
        'functional' => [
            'label' => 'Functional Cookies',
            'description' => 'Enable enhanced functionality and personalization.',
            'required' => false,
            'scripts' => ['facebook-sdk', 'chat-widget'],
        ],
    ];

    /**
     * Get current consent state from cookie.
     */
    public static function getConsent(): array
    {
        $cookie = Request::cookie(self::CONSENT_COOKIE);

        if (! $cookie) {
            return self::getDefaultConsent();
        }

        try {
            $consent = json_decode($cookie, true);
            if (! is_array($consent)) {
                return self::getDefaultConsent();
            }

            // Merge with defaults to handle new categories
            return array_merge(self::getDefaultConsent(), $consent);
        } catch (\Exception) {
            return self::getDefaultConsent();
        }
    }

    /**
     * Get default consent (only necessary).
     */
    public static function getDefaultConsent(): array
    {
        return [
            'necessary' => true,
            'analytics' => false,
            'advertising' => false,
            'functional' => false,
            'timestamp' => now()->toISOString(),
            'version' => '1.0',
        ];
    }

    /**
     * Save consent to cookie.
     */
    public static function setConsent(array $consent): void
    {
        $consent = array_merge(self::getDefaultConsent(), $consent);
        $consent['timestamp'] = now()->toISOString();
        $consent['version'] = '1.0';

        Cookie::queue(
            self::CONSENT_COOKIE,
            json_encode($consent),
            60 * 24 * self::CONSENT_TTL_DAYS, // minutes
            '/',
            null,
            true, // secure
            true, // httponly
            false, // raw
            'Lax' // samesite
        );
    }

    /**
     * Check if a category is consented.
     */
    public static function hasConsent(string $category): bool
    {
        $consent = self::getConsent();

        return $consent[$category] ?? false;
    }

    /**
     * Get scripts that should be loaded based on consent.
     */
    public static function getAllowedScripts(): array
    {
        $consent = self::getConsent();
        $allowed = [];

        foreach (self::CATEGORIES as $category => $config) {
            if ($consent[$category] ?? $config['required']) {
                $allowed = array_merge($allowed, $config['scripts']);
            }
        }

        return $allowed;
    }

    /**
     * Check if a specific script is allowed.
     */
    public static function isScriptAllowed(string $scriptKey): bool
    {
        $allowedScripts = self::getAllowedScripts();

        return in_array($scriptKey, $allowedScripts);
    }

    /**
     * Render consent banner HTML.
     */
    public static function renderBanner(): string
    {
        $consent = self::getConsent();
        $hasConsented = $consent['timestamp'] !== (self::getDefaultConsent()['timestamp'] ?? '');

        if ($hasConsented) {
            return '';
        }

        return view('components.consent-banner', [
            'categories' => self::CATEGORIES,
            'consent' => $consent,
        ])->render();
    }

    /**
     * Get consent status for frontend.
     */
    public static function getStatus(): array
    {
        return [
            'hasConsented' => self::hasUserConsented(),
            'consent' => self::getConsent(),
            'categories' => self::CATEGORIES,
            'allowedScripts' => self::getAllowedScripts(),
        ];
    }

    /**
     * Check if user has made a consent choice (not just defaults).
     */
    public static function hasUserConsented(): bool
    {
        $cookie = Request::cookie(self::CONSENT_COOKIE);

        return $cookie !== null;
    }

    /**
     * Revoke all consent (reset to necessary only).
     */
    public static function revokeConsent(): void
    {
        Cookie::queue(Cookie::forget(self::CONSENT_COOKIE));
    }

    /**
     * Get consent log for audit trail.
     */
    public static function getConsentLog(): array
    {
        $consent = self::getConsent();

        return [
            'consent_id' => hash('sha256', $consent['timestamp'] ?? ''),
            'categories' => $consent,
            'ip_hash' => hash('sha256', Request::ip() ?? 'unknown'),
            'user_agent' => Request::userAgent() ?? 'unknown',
            'timestamp' => $consent['timestamp'] ?? now()->toISOString(),
        ];
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

class LocalizationService
{
    public const SUPPORTED_LOCALES = ['en', 'hi'];

    public const DEFAULT_LOCALE = 'en';

    public const COOKIE_NAME = 'digitalcafe_locale';

    public const SESSION_KEY = 'locale';

    public const COOKIE_TTL_DAYS = 365;

    /**
     * Get the current locale from session, cookie, or default.
     */
    public static function getLocale(): string
    {
        // Check session first
        if (Session::has(self::SESSION_KEY)) {
            $locale = Session::get(self::SESSION_KEY);
            if (in_array($locale, self::SUPPORTED_LOCALES)) {
                return $locale;
            }
        }

        // Check cookie
        $cookie = Cookie::get(self::COOKIE_NAME);
        if ($cookie && in_array($cookie, self::SUPPORTED_LOCALES)) {
            Session::put(self::SESSION_KEY, $cookie);

            return $cookie;
        }

        // Check Accept-Language header
        $preferred = self::getPreferredLocaleFromHeader();
        if ($preferred) {
            return $preferred;
        }

        return self::DEFAULT_LOCALE;
    }

    /**
     * Set the locale in session and cookie.
     */
    public static function setLocale(string $locale): bool
    {
        if (! in_array($locale, self::SUPPORTED_LOCALES)) {
            return false;
        }

        Session::put(self::SESSION_KEY, $locale);
        Cookie::queue(
            self::COOKIE_NAME,
            $locale,
            60 * 24 * self::COOKIE_TTL_DAYS, // minutes
            '/',
            null,
            true, // secure
            true, // httponly
            false, // raw
            'Lax' // samesite
        );

        App::setLocale($locale);

        return true;
    }

    /**
     * Get the preferred locale from Accept-Language header.
     */
    private static function getPreferredLocaleFromHeader(): ?string
    {
        $header = request()->header('Accept-Language');
        if (! $header) {
            return null;
        }

        // Parse Accept-Language header
        $languages = [];
        foreach (explode(',', $header) as $part) {
            $part = trim($part);
            $quality = 1.0;
            if (preg_match('/(.+);\s*q=([0-9.]+)/', $part, $matches)) {
                $part = $matches[1];
                $quality = (float) $matches[2];
            }
            $lang = strtolower(substr($part, 0, 2));
            if (in_array($lang, self::SUPPORTED_LOCALES)) {
                $languages[$lang] = $quality;
            }
        }

        if (empty($languages)) {
            return null;
        }

        // Return the language with highest quality
        arsort($languages);

        return array_key_first($languages);
    }

    /**
     * Get all supported locales with their native names.
     */
    public static function getSupportedLocales(): array
    {
        return [
            'en' => ['code' => 'en', 'name' => 'English', 'native' => 'English'],
            'hi' => ['code' => 'hi', 'name' => 'Hindi', 'native' => 'हिंदी'],
        ];
    }

    /**
     * Get translation for a key in the current locale.
     */
    public static function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        $locale = $locale ?? self::getLocale();
        $translations = self::loadTranslations($locale);

        $keys = explode('.', $key);
        $value = $translations;
        foreach ($keys as $key) {
            if (! isset($value[$key])) {
                // Fallback to English
                if ($locale !== 'en') {
                    return self::trans($key, $replace, 'en');
                }

                return $key;
            }
            $value = $value[$key];
        }

        if (! is_string($value)) {
            return $key;
        }

        // Replace placeholders
        foreach ($replace as $key => $value) {
            $value = str_replace(':'.$key, $value, $value);
        }

        return $value;
    }

    /**
     * Load translations for a locale.
     */
    private static function loadTranslations(string $locale): array
    {
        static $cache = [];

        if (isset($cache[$locale])) {
            return $cache[$locale];
        }

        $path = lang_path($locale.'.json');
        if (! File::exists($path)) {
            $path = lang_path('en.json');
        }

        $content = File::get($path);
        $translations = json_decode($content, true);

        if (! is_array($translations)) {
            $translations = [];
        }

        $cache[$locale] = $translations;

        return $translations;
    }

    /**
     * Get the current locale direction (RTL/LTR).
     */
    public static function getDirection(): string
    {
        // Hindi is LTR, so all our supported locales are LTR
        return 'ltr';
    }

    /**
     * Get locale display name.
     */
    public static function getLocaleName(string $locale): string
    {
        $locales = self::getSupportedLocales();

        return $locales[$locale]['name'] ?? $locale;
    }

    /**
     * Get locale native name.
     */
    public static function getLocaleNativeName(string $locale): string
    {
        $locales = self::getSupportedLocales();

        return $locales[$locale]['native'] ?? $locale;
    }

    /**
     * Check if a locale is supported.
     */
    public static function isSupported(string $locale): bool
    {
        return in_array($locale, self::SUPPORTED_LOCALES);
    }

    /**
     * Get the opposite locale (for toggle).
     */
    public static function getOppositeLocale(?string $locale = null): string
    {
        $locale = $locale ?? self::getLocale();

        return $locale === 'en' ? 'hi' : 'en';
    }
}

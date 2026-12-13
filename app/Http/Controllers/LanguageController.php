<?php

namespace App\Http\Controllers;

use App\Services\LocalizationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class LanguageController extends Controller
{
    /**
     * Switch the application language.
     */
    public function switch(Request $request): RedirectResponse
    {
        $request->validate([
            'locale' => ['required', 'in:en,hi'],
        ]);

        $locale = $request->input('locale');

        if (! LocalizationService::isSupported($locale)) {
            $locale = LocalizationService::DEFAULT_LOCALE;
        }

        LocalizationService::setLocale($locale);

        // Redirect back to the previous page or home
        $redirectUrl = $request->input('redirect') ?? URL::previous() ?? route('home');

        // Ensure the redirect URL is safe (same domain)
        if (! $this->isValidRedirectUrl($redirectUrl)) {
            $redirectUrl = route('home');
        }

        return redirect($redirectUrl)->with('success', __('language_changed'));
    }

    /**
     * Show the language selection page (for AJAX/partial).
     */
    public function index(): View
    {
        return view('partials.language-selector', [
            'currentLocale' => app()->getLocale(),
            'supportedLocales' => LocalizationService::getSupportedLocales(),
        ]);
    }

    /**
     * Get current locale as JSON (for AJAX).
     */
    public function current(Request $request): JsonResponse
    {
        return response()->json([
            'locale' => app()->getLocale(),
            'supported' => LocalizationService::getSupportedLocales(),
        ]);
    }

    /**
     * Validate redirect URL is safe (same domain).
     */
    private function isValidRedirectUrl(string $url): bool
    {
        try {
            $parsed = parse_url($url);
            if (! $parsed) {
                return false;
            }

            $host = $parsed['host'] ?? '';
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);

            return $host === $appHost;
        } catch (\Exception) {
            return false;
        }
    }
}

<?php

namespace App\Http\Middleware;

use App\Services\LocalizationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class LocalizationMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Determine the locale
        $locale = LocalizationService::getLocale();

        // Set the application locale
        App::setLocale($locale);

        // Share the locale with views
        view()->share('currentLocale', $locale);
        view()->share('supportedLocales', LocalizationService::getSupportedLocales());

        // Set the HTML lang attribute
        $request->attributes->set('html_lang', $locale);

        $response = $next($request);

        // Add Vary header for proper caching
        $response->headers->set('Vary', 'Accept-Language');

        return $response;
    }
}

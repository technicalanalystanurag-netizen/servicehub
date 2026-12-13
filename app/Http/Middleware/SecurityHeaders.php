<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Content Security Policy
        $csp = $this->buildCspPolicy($request);
        $response->headers->set('Content-Security-Policy', $csp);

        // Strict Transport Security (HSTS) - only in production with HTTPS
        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // X-Frame-Options
        $response->headers->set('X-Frame-Options', 'DENY');

        // X-Content-Type-Options
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Referrer Policy
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions Policy (Feature Policy)
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // COEP=require-corp blocks Vite's loopback dev assets because the
        // Vite server does not emit cross-origin resource policy headers.
        // Keep strict COEP everywhere else, including production.
        if (! (app()->environment('local') && is_file(public_path('hot')))) {
            $response->headers->set('Cross-Origin-Embedder-Policy', 'require-corp');
        }

        // Cross-Origin Opener Policy
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Cross-Origin Resource Policy
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        // Remove server header
        $response->headers->remove('Server');

        // Remove X-Powered-By header
        $response->headers->remove('X-Powered-By');

        return $response;
    }

    /**
     * Build Content Security Policy based on environment and request context.
     */
    private function buildCspPolicy(Request $request): string
    {
        // Vite's HMR server is needed only for local development. Never trust an
        // arbitrary hot-file URL: allow loopback hosts only and only in local env.
        $viteOrigin = null;
        $viteWebSocketOrigin = null;

        if (app()->environment('local') && is_file(public_path('hot'))) {
            $hotUrl = trim((string) file_get_contents(public_path('hot')));
            $parts = parse_url($hotUrl);
            $host = strtolower((string) ($parts['host'] ?? ''));
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $port = (int) ($parts['port'] ?? 5173);

            if ($scheme === 'http' && in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true)) {
                $viteOrigin = "http://{$host}:{$port}";
                $viteWebSocketOrigin = "ws://{$host}:{$port}";
            }
        }

        $scriptSources = [
            "'self'", "'unsafe-inline'", "'unsafe-eval'",
            'https://cdn.tailwindcss.com',
            'https://connect.facebook.net',
            'https://sdk.cashfree.com',
            'https://www.google.com',
            'https://www.gstatic.com',
            'https://pagead2.googlesyndication.com',
            'https://unpkg.com',
        ];

        $styleSources = [
            "'self'", "'unsafe-inline'",
            'https://fonts.googleapis.com',
            'https://cdn.tailwindcss.com',
        ];

        $connectSources = [
            "'self'",
            'https://firestore.googleapis.com',
            'https://sdk.cashfree.com',
            'https://www.google.com',
            'https://www.gstatic.com',
        ];

        if ($viteOrigin !== null) {
            $scriptSources[] = $viteOrigin;
            $styleSources[] = $viteOrigin;
            $connectSources[] = $viteOrigin;
            $connectSources[] = $viteWebSocketOrigin;
        }

        $directives = [
            "default-src 'self'",
            'script-src '.implode(' ', $scriptSources),
            'style-src '.implode(' ', $styleSources),
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data: https: https://api.qrserver.com https://www.google.com https://www.gstatic.com",
            'connect-src '.implode(' ', $connectSources),
            "frame-src 'self' https://www.google.com https://pagead2.googlesyndication.com https://connect.facebook.net",
            "frame-ancestors 'none'",
            "form-action 'self' https://wa.me",
            "base-uri 'self'",
            "object-src 'none'",
            "manifest-src 'self'",
            "media-src 'self'",
            "worker-src 'self' blob:",
        ];

        return implode('; ', $directives);
    }
}

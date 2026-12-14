<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class RateLimitPublicEndpoints
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip rate limiting for authenticated users
        if ($request->user() || $request->user('provider') || session('operator_id')) {
            return $next($request);
        }

        $config = $this->getRateLimitConfig($request);

        if ($config === null) {
            return $next($request);
        }

        $key = $this->getRateLimitKey($request, $config['type']);
        $maxAttempts = $config['max'];
        $decaySeconds = $config['decay_seconds'];

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($key);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'error' => 'Too many requests. Please try again later.',
                    'retry_after' => $retryAfter,
                ], 429)->header('Retry-After', (string) $retryAfter);
            }

            return response()->view('errors.429', [
                'retryAfter' => $retryAfter,
                'retryAfterMinutes' => ceil($retryAfter / 60),
            ], 429)->header('Retry-After', (string) $retryAfter);
        }

        $response = $next($request);

        // Public content forms (application, contact) can be resubmitted after a
        // harmless validation error without burning the visitor's hourly quota.
        // Auth endpoints keep counting every attempt so brute-force limits hold.
        $validationFailed = ($config['skip_rejected'] ?? false)
            && $request->hasSession()
            && optional($request->session()->get('errors'))->isNotEmpty();

        if ($response->getStatusCode() < 400 && ! $validationFailed) {
            RateLimiter::hit($key, $decaySeconds);
        }

        $response->header('X-RateLimit-Limit', (string) $maxAttempts);
        $response->header('X-RateLimit-Remaining', (string) RateLimiter::retriesLeft($key, $maxAttempts));
        $response->header('X-RateLimit-Reset', (string) now()->addSeconds(RateLimiter::availableIn($key))->timestamp);

        return $response;
    }

    /**
     * Get rate limit configuration for the current request.
     * Returns null if no rate limit applies.
     *
     * Configuration format:
     *   max        - max attempts allowed
     *   decay_seconds - window in seconds (NOT minutes)
     *   type       - rate limiter type key prefix
     *   skip_rejected - optional; validation-error responses do not consume quota
     *                   (public content forms only, never auth endpoints)
     */
    private function getRateLimitConfig(Request $request): ?array
    {
        // In testing, use very generous limits so tests are not blocked
        if (app()->environment('testing')) {
            return match ($request->method()) {
                'GET' => null,
                default => ['max' => 1000, 'decay_seconds' => 60, 'type' => 'test'],
            };
        }

        $method = $request->method();
        $routeName = $request->route()?->getName() ?? 'unknown';

        // GET page views should never be rate-limited strictly.
        // Only apply generous limits to GET endpoints that could be abused.
        if ($method === 'GET') {
            return match ($routeName) {
                'orders.track' => ['max' => 30, 'decay_seconds' => 60, 'type' => 'track'],
                default => null,
            };
        }

        // POST and other mutation endpoints
        return match ($routeName) {
            // Authentication — strict but reasonable
            'login' => ['max' => 5,  'decay_seconds' => 900,  'type' => 'login'],       // 5 per 15 min
            'register' => ['max' => 3,  'decay_seconds' => 900,  'type' => 'register'],    // 3 per 15 min
            'verification.resend' => ['max' => 3,  'decay_seconds' => 900,  'type' => 'verify_resend'], // 3 per 15 min

            // Service applications
            'services.apply.store' => ['max' => 5,  'decay_seconds' => 3600, 'type' => 'apply', 'skip_rejected' => true],       // 5 per hour
            'services.custom-task.store' => ['max' => 3, 'decay_seconds' => 3600, 'type' => 'custom_task', 'skip_rejected' => true], // 3 per hour
            'services.online-form' => ['max' => 10, 'decay_seconds' => 3600, 'type' => 'online_form', 'skip_rejected' => true],   // 10 per hour

            // Tracking lookups
            'orders.track' => ['max' => 30, 'decay_seconds' => 60,   'type' => 'track'],        // 30 per minute

            // Document access
            'documents.download' => ['max' => 20, 'decay_seconds' => 60,   'type' => 'doc_download'], // 20 per minute
            'documents.stream' => ['max' => 30, 'decay_seconds' => 60,   'type' => 'doc_stream'],   // 30 per minute

            // Contact form
            'contact.store' => ['max' => 3,  'decay_seconds' => 3600, 'type' => 'contact', 'skip_rejected' => true],      // 3 per hour

            // Default for other POST/PUT/PATCH/DELETE endpoints
            default => ['max' => 30, 'decay_seconds' => 3600, 'type' => 'default_write'],
        };
    }

    /**
     * Generate a rate-limit key scoped by type, IP, route, and method.
     */
    private function getRateLimitKey(Request $request, string $type): string
    {
        $ip = $request->ip();
        $route = $request->route()?->getName() ?? 'unknown';
        $method = $request->method();

        return "ratelimit:{$type}:{$method}:{$route}:{$ip}";
    }
}

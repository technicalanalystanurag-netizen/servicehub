<?php

use App\Exceptions\Handler;
use App\Http\Middleware\ActiveProviderMiddleware;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\LocalizationMiddleware;
use App\Http\Middleware\OperatorMiddleware;
use App\Http\Middleware\QaRuntimeIdentity;
use App\Http\Middleware\RateLimitPublicEndpoints;
use App\Http\Middleware\RouteScopedThrottleRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$application = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'provider.active' => ActiveProviderMiddleware::class,
            'operator' => OperatorMiddleware::class,
            'security.headers' => SecurityHeaders::class,
            'rate.limit.public' => RateLimitPublicEndpoints::class,
            // Every throttled route keeps its own budget, so the tracking page
            // and the application form cannot throttle each other.
            'throttle' => RouteScopedThrottleRequests::class,
            'localization' => LocalizationMiddleware::class,
            'verified' => EnsureEmailIsVerified::class,
        ]);

        // Apply security headers to all web routes
        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        // Apply rate limiting to public endpoints (unauthenticated)
        $middleware->web(append: [
            RateLimitPublicEndpoints::class,
        ]);

        // Apply localization middleware to all web routes
        $middleware->web(append: [
            LocalizationMiddleware::class,
        ]);

        // The disposable E2E runner uses this QA-only response marker to prove
        // that it is driving the server process it started, not another local
        // application that happened to claim the same port.
        $middleware->web(append: [
            QaRuntimeIdentity::class,
        ]);

        // Cashfree signs every webhook; CSRF tokens cannot be sent by the gateway.
        $middleware->validateCsrfTokens(except: [
            'payment/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

// Laravel 12 binds the framework exception handler inside withExceptions(), so
// the application handler has to be rebound after the application is created.
// It owns the API error envelope, the 429 shape and private error-log context.
$application->singleton(
    ExceptionHandler::class,
    Handler::class,
);

$qaStorageRoot = getenv('QA_STORAGE_ROOT');
if ($qaStorageRoot !== false && $qaStorageRoot !== '') {
    $qaStorageRoot = str_replace('\\', '/', trim($qaStorageRoot, '/\\'));

    if (getenv('APP_ENV') !== 'qa' || ! preg_match('#^storage/qa(?:-e2e-[a-f0-9-]{36})?$#i', $qaStorageRoot)) {
        throw new RuntimeException('QA_STORAGE_ROOT is only allowed for a contained QA storage directory.');
    }

    $application->useStoragePath(dirname(__DIR__).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $qaStorageRoot));
}

return $application;

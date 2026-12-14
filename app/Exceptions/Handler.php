<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of exception types that are not reportable.
     *
     * @var list<class-string<Throwable>>
     */
    protected $dontReport = [];

    /**
     * The list of exception types allowed by the debugger.
     *
     * @var list<string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        // 429: the framework renders a bare page for throttled requests, but the
        // API needs a predictable envelope and the retry window lives in the
        // exception's Retry-After header rather than the response body.
        $this->renderable(function (Throwable $e, Request $request) {
            if ($this->statusCode($e) === 429) {
                return $this->renderTooManyRequests($e, $request);
            }

            return null;
        });

        // JSON/API callers get a stable {"error": ...} envelope instead of the
        // framework's {"message": ...}. Validation and authentication are left to
        // the framework so clients still receive the "errors" bag and 401 rules.
        $this->renderable(function (Throwable $e, Request $request) {
            if ($this->isFrameworkHandled($e)) {
                return null;
            }

            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return $this->renderJsonError($e);
        });

        // Server errors are reported privately with request context. The context
        // is logged, never rendered, so a 500 page cannot leak internals. The
        // request may be absent (console commands, queue workers), so guard it.
        $this->buildContextUsing(function (Throwable $e, array $context): array {
            if (! app()->bound('request')) {
                return $context;
            }

            $request = app('request');

            if (! $request instanceof Request) {
                return $context;
            }

            return array_merge($context, [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip' => $request->ip(),
            ]);
        });
    }

    /**
     * Render a 429 Too Many Requests response.
     */
    protected function renderTooManyRequests(Throwable $e, Request $request): Response|JsonResponse
    {
        $retryAfter = $e instanceof HttpExceptionInterface
            ? (int) ($e->getHeaders()['Retry-After'] ?? 0)
            : 0;

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Too many requests. Please try again later.',
                'retry_after' => $retryAfter,
            ], 429)->header('Retry-After', (string) $retryAfter);
        }

        return response()->view('errors.429', [
            'retryAfter' => $retryAfter,
            'retryAfterMinutes' => max(1, (int) ceil($retryAfter / 60)),
        ], 429)->header('Retry-After', (string) $retryAfter);
    }

    /**
     * Render a JSON error response for API requests.
     */
    protected function renderJsonError(Throwable $e): JsonResponse
    {
        $status = $this->statusCode($e);

        $data = [
            'error' => $this->getSafeErrorMessage($status),
        ];

        // Stack traces are only exposed locally to the developer, never in
        // production where APP_DEBUG is false.
        if (config('app.debug') && $status >= 500) {
            $data['message'] = $e->getMessage();
            $data['trace'] = collect($e->getTrace())->take(10)->all();
        }

        return response()->json($data, $status);
    }

    /**
     * Resolve the HTTP status an exception should produce.
     */
    private function statusCode(Throwable $e): int
    {
        return $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
    }

    /**
     * Exceptions whose rendering the framework must keep, so web forms still
     * redirect back with an error bag and API clients still get 401/422 shapes.
     */
    private function isFrameworkHandled(Throwable $e): bool
    {
        return $e instanceof ValidationException
            || $e instanceof AuthenticationException
            || $e instanceof HttpResponseException;
    }

    /**
     * Get a safe, user-facing error message for a status code.
     */
    private function getSafeErrorMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad request.',
            401 => 'Unauthorized.',
            403 => 'Forbidden.',
            404 => 'Not found.',
            419 => 'Session expired. Please refresh the page.',
            422 => 'Validation error.',
            429 => 'Too many requests. Please try again later.',
            500 => 'Internal server error.',
            503 => 'Service unavailable.',
            default => 'An error occurred.',
        };
    }
}

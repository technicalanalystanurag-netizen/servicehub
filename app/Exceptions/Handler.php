<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
     * @var list<class-string<Throwable>>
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
        $this->renderable(function (Throwable $e, Request $request) {
            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 429) {
                return $this->renderTooManyRequests($e, $request);
            }
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return $this->renderJsonError($e, $request);
            }
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if ($request->wantsHtml() || ! $request->expectsJson()) {
                return $this->renderHtmlError($e, $request);
            }
        });
    }

    /**
     * Render a 429 Too Many Requests response.
     */
    protected function renderTooManyRequests(Throwable $e, Request $request): Response|JsonResponse
    {
        $retryAfter = $e->getHeaders()['Retry-After'] ?? 0;

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Too many requests. Please try again later.',
                'retry_after' => (int) $retryAfter,
            ], 429)->header('Retry-After', (string) $retryAfter);
        }

        return response()->view('errors.429', [
            'retryAfter' => (int) $retryAfter,
            'retryAfterMinutes' => max(1, ceil((int) $retryAfter / 60)),
        ], 429)->header('Retry-After', (string) $retryAfter);
    }

    /**
     * Render a JSON error response for API requests.
     */
    protected function renderJsonError(Throwable $e, Request $request): JsonResponse
    {
        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

        $data = [
            'error' => $this->getSafeErrorMessage($status, $e),
        ];

        if ($status === 429) {
            $data['retry_after'] = $e->getHeaders()['Retry-After'] ?? 0;
        }

        if (config('app.debug') && $status >= 500) {
            $data['message'] = $e->getMessage();
            $data['trace'] = collect($e->getTrace())->take(10);
        }

        return response()->json($data, $status);
    }

    /**
     * Render an HTML error response for web requests.
     */
    protected function renderHtmlError(Throwable $e, Request $request): ?Response
    {
        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

        // Log server errors privately (never expose details to user)
        if ($status >= 500) {
            \Log::error('Server error: '.$e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        $view = match ($status) {
            400 => 'errors.400',
            401 => 'errors.401',
            403 => 'errors.403',
            404 => 'errors.404',
            419 => 'errors.419',
            422 => 'errors.422',
            429 => 'errors.429',
            500 => 'errors.500',
            503 => 'errors.503',
            default => 'errors.500',
        };

        return response()->view($view, [
            'exception' => config('app.debug') ? $e : null,
            'statusCode' => $status,
            'statusText' => $this->getStatusText($status),
        ], $status);
    }

    /**
     * Get a safe, user-facing error message for a status code.
     */
    private function getSafeErrorMessage(int $status, Throwable $e): string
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

    /**
     * Get human-readable status text.
     */
    private function getStatusText(int $status): string
    {
        return match ($status) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            419 => 'Session Expired',
            422 => 'Validation Error',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            503 => 'Service Unavailable',
            default => 'Error',
        };
    }
}

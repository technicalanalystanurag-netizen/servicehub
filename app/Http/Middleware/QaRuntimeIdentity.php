<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class QaRuntimeIdentity
{
    public const HEADER = 'X-ServiceHub-Qa-Run';

    /**
     * Identifies the disposable QA process that owns the current response.
     *
     * The token is random per run and is only exposed when both APP_ENV=qa
     * and E2E_RUN_TOKEN are present. The Playwright runner requires this
     * exact header before it starts driving the server, so an unrelated
     * process on the same port cannot be mistaken for the spawned runtime.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $environment = trim((string) getenv('APP_ENV'));
        $token = trim((string) getenv('E2E_RUN_TOKEN'));

        if ($environment === 'qa' && $token !== '') {
            $response->headers->set(self::HEADER, $token);
        }

        return $response;
    }
}

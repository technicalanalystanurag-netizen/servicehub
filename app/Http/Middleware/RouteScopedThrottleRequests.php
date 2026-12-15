<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Throttle key scoping.
 *
 * Laravel's default signature is the visitor alone: the user id for a signed
 * in customer, or the domain and IP for a guest. Every throttled route
 * therefore shares one bucket, so a customer who fills in the application
 * form spends the tracking page's budget and the other way round.
 *
 * The route name and the HTTP method are part of the signature, so every
 * endpoint keeps its own budget while the per-visitor protection stays.
 */
class RouteScopedThrottleRequests extends ThrottleRequests
{
    /**
     * Resolve the request signature.
     *
     * @param  Request  $request
     * @return string
     */
    protected function resolveRequestSignature($request)
    {
        $signature = parent::resolveRequestSignature($request);

        $route = $request->route();
        $routeName = $route?->getName() ?? 'unrouted';
        $method = $request->method();

        return $signature.'|'.$method.'|'.$routeName;
    }
}

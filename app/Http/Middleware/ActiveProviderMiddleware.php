<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ActiveProviderMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $provider = Auth::guard('provider')->user();

        if (! $provider || $provider->status === 'inactive') {
            Auth::guard('provider')->logout();

            return redirect()->route('provider.login')->with('error', 'Provider account is inactive.');
        }

        return $next($request);
    }
}

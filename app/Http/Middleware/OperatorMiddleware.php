<?php

namespace App\Http\Middleware;

use App\Models\Operator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class OperatorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $operatorId = Session::get('operator_id');

        if (! $operatorId) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Operator authentication required.'], 401);
            }

            return redirect()->route('operator.login')->with('error', 'Please login to access the operator portal.');
        }

        $operator = Operator::query()->find($operatorId);

        if (! $operator || ! $operator->is_active || ! $operator->is_approved) {
            Session::forget(['operator_id', 'operator_name']);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Operator account is not authorized.'], 403);
            }

            $message = ! $operator
                ? 'Your operator session is no longer valid. Please login again.'
                : (! $operator->is_approved
                    ? 'Your account is pending admin approval.'
                    : 'Your account is deactivated.');

            return redirect()->route('operator.login')->with('error', $message);
        }

        $request->attributes->set('operator', $operator);

        return $next($request);
    }
}

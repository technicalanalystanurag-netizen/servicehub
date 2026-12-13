<?php

namespace App\Http\Controllers\Auth\Verification;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\CustomerVerifyEmailNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class VerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('email') && ! $request->user()) {
            return redirect()->route('login');
        }

        return view('auth.verify', [
            'email' => $request->session()->get('email') ?? $request->user()?->email,
        ]);
    }

    public function verify(Request $request, $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! $request->hasValidSignature()) {
            return redirect()->route('verification.notice')
                ->with('error', 'Verification link is invalid or has expired.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard')
                ->with('success', 'Your email is already verified. Welcome back!');
        }

        $user->markEmailAsVerified();

        event(new Verified($user));

        return redirect()->route('dashboard')
            ->with('success', 'Your email address has been verified successfully!');
    }

    public function resend(Request $request): RedirectResponse
    {
        $rateLimiterKey = 'verification.'.$request->ip();

        if (RateLimiter::tooManyAttempts($rateLimiterKey, 3)) {
            $seconds = RateLimiter::availableIn($rateLimiterKey);

            return back()->withErrors([
                'email' => 'Too many verification email requests. Please try again in '.ceil($seconds / 60).' minute(s).',
            ])->with('resend_limited', true);
        }

        RateLimiter::hit($rateLimiterKey, 60);

        $user = $request->user();

        if (! $user) {
            $email = $request->session()->get('email');
            if (! $email) {
                return redirect()->route('login');
            }
            $user = User::where('email', $email)->firstOrFail();
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard')
                ->with('success', 'Your email is already verified.');
        }

        try {
            $user->notify(new CustomerVerifyEmailNotification($user));
        } catch (\Exception $e) {
            Log::error('Failed to resend verification email: '.$e->getMessage());

            return back()->withErrors([
                'email' => 'Failed to send verification email. Please try again later.',
            ]);
        }

        RateLimiter::clear($rateLimiterKey);

        return back()->with('success', 'A new verification link has been sent to '.$user->email.'. Please check your inbox.');
    }

    public function status(Request $request): View|RedirectResponse
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        $user = $request->user();

        return view('auth.verify-status', [
            'user' => $user,
        ]);
    }
}

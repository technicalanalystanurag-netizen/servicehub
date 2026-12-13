<?php

namespace App\Http\Controllers;

use App\Models\MailSetting;
use App\Services\MailConfigurator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class MailController extends Controller
{
    public function settings(): View
    {
        $setting = null;
        $migrationPending = false;

        try {
            $setting = MailSetting::query()->latest('id')->first();
        } catch (\Throwable $e) {
            // mail_settings table may not exist yet (migration pending approval).
            $migrationPending = true;
        }

        return view('admin.mail.settings', [
            'setting' => $setting,
            'migrationPending' => $migrationPending,
        ]);
    }

    public function status()
    {
        try {
            $setting = MailSetting::query()->where('activeyn', true)->latest('id')->first();
        } catch (\Throwable $e) {
            return response()->json([
                'configured' => false,
                'migration_pending' => true,
            ]);
        }

        return response()->json([
            'configured' => (bool) ($setting && $setting->host && $setting->username && $setting->password),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:2048'],
            'encryption' => ['nullable', 'in:tls,ssl,'],
            'from_address' => ['nullable', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $setting = MailSetting::query()->latest('id')->first() ?? new MailSetting;
        } catch (\Throwable $e) {
            return back()->withErrors(['host' => 'Mail settings table not ready. Migration approval/run required first.'])->withInput();
        }

        $setting->mailer = 'smtp';
        $setting->host = $validated['host'];
        $setting->port = (int) $validated['port'];
        $setting->username = $validated['username'];
        $encryption = $validated['encryption'] ?? 'tls';
        $setting->encryption = $encryption !== '' ? $encryption : null;
        $setting->from_address = ($validated['from_address'] ?? null) ?: (config('mail.from.address') ?: 'no-reply@localhost');
        $setting->from_name = ($validated['from_name'] ?? null) ?: config('app.name', 'Digital Cafe Online');
        $setting->activeyn = true;

        if (! empty($validated['password'])) {
            $setting->password = $validated['password'];
        }

        if (! $setting->exists && empty($validated['password'])) {
            return back()->withErrors(['password' => 'SMTP password is required for first-time setup.'])->withInput();
        }

        $setting->save();

        return back()->with('success', 'Mail settings saved.');
    }

    public function test(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        $from = MailConfigurator::apply();
        if (! $from) {
            return back()->withErrors(['test_email' => 'Please save active mail settings first.']);
        }

        try {
            Mail::mailer('dynamic_smtp')->raw('Test email from Digital Cafe Online mail settings.', function ($message) use ($validated, $from) {
                $message->to($validated['test_email'])
                    ->subject('Test Email - Digital Cafe Online')
                    ->from($from['from_address'], $from['from_name']);
            });

            return back()->with('success', 'Test email sent to '.$validated['test_email'].'. Check inbox/spam.');
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['test_email' => 'Test failed: '.$e->getMessage()]);
        }
    }
}

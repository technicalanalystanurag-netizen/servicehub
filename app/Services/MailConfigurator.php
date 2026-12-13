<?php

namespace App\Services;

use App\Models\MailSetting;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class MailConfigurator
{
    /**
     * Apply active DB mail settings to a dedicated mailer.
     * Does not touch default mailer. Returns from-address info or null.
     *
     * @return array{from_address:string,from_name:string}|null
     */
    public static function apply(): ?array
    {
        try {
            $setting = MailSetting::query()->where('activeyn', true)->latest('id')->first();
        } catch (\Throwable $e) {
            // Table may not exist yet (migration pending) or DB unavailable.
            return null;
        }

        if (! $setting || empty($setting->host) || empty($setting->username) || empty($setting->password)) {
            return null;
        }

        Config::set('mail.mailers.dynamic_smtp', [
            'transport' => 'smtp',
            'host' => $setting->host,
            'port' => (int) ($setting->port ?: 587),
            'username' => $setting->username,
            'password' => $setting->password,
            'encryption' => $setting->encryption ?: 'tls',
        ]);

        Mail::purge('dynamic_smtp');

        return [
            'from_address' => $setting->from_address ?: $setting->username,
            'from_name' => $setting->from_name ?: config('app.name', 'Digital Cafe Online'),
        ];
    }

    public static function mailerName(): string
    {
        return static::apply() ? 'dynamic_smtp' : (string) config('mail.default', 'log');
    }

    public static function mailer(): Mailer
    {
        return Mail::mailer(static::mailerName());
    }
}

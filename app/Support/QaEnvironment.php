<?php

namespace App\Support;

use RuntimeException;

final class QaEnvironment
{
    public static function assertIsolated(bool $allowE2E = true): void
    {
        if (! app()->environment('qa')) {
            throw new RuntimeException('This operation is only allowed in APP_ENV=qa.');
        }

        if (config('database.default') !== 'sqlite' || config('queue.default') !== 'database') {
            throw new RuntimeException('QA requires SQLite and the database queue connection.');
        }

        if (config('mail.default') !== 'array'
            || config('services.admin_notifications.email_enabled')
            || config('services.admin_notifications.whatsapp_enabled')
            || filled(config('services.cashfree.client_id'))
            || filled(config('services.cashfree.client_secret'))
            || filled(config('services.whatsapp.access_token'))
            || filled(config('mail.mailers.smtp.username'))
            || filled(config('mail.mailers.smtp.password'))
            || filled(config('services.mailtrap.username'))
            || filled(config('services.mailtrap.password'))) {
            throw new RuntimeException('QA mail, WhatsApp, and payment integrations must be disabled.');
        }

        $storageRoot = str_replace('\\', '/', trim((string) env('QA_STORAGE_ROOT'), '/\\'));
        if (! preg_match('#^storage/qa(?:-e2e-[a-f0-9-]{36})?$#i', $storageRoot)) {
            throw new RuntimeException('QA storage must be a dedicated storage/qa directory.');
        }

        $expectedStorage = realpath(base_path($storageRoot));
        $actualStorage = realpath(storage_path());
        if ($expectedStorage === false || $actualStorage === false || $expectedStorage !== $actualStorage) {
            throw new RuntimeException('Laravel storage is not isolated under QA_STORAGE_ROOT.');
        }

        $database = config('database.connections.sqlite.database');
        $databasePath = is_string($database) ? realpath($database) : false;
        if ($databasePath === false) {
            throw new RuntimeException('The isolated QA SQLite database must exist before this operation.');
        }

        $persistentDatabase = realpath(base_path('storage/qa/servicehub-qa.sqlite'));
        if ($persistentDatabase !== false && $databasePath === $persistentDatabase) {
            if (! $allowE2E) {
                return;
            }

            return;
        }

        $temporaryRoot = realpath(sys_get_temp_dir());
        $isDisposableE2E = $allowE2E
            && env('E2E_CLEANUP_DATABASE') === '1'
            && $temporaryRoot !== false
            && dirname($databasePath) === $temporaryRoot
            && preg_match('/^servicehub-e2e-[a-f0-9-]{36}\.sqlite$/i', basename($databasePath));

        if (! $isDisposableE2E) {
            throw new RuntimeException('Refusing to use a database outside the persistent or disposable QA locations.');
        }
    }
}

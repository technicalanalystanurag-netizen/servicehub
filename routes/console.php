<?php

use App\Console\Commands\PurgeExpiredDocuments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule the Digital Shredder Protocol document purge daily at 2:00 AM
Schedule::command(PurgeExpiredDocuments::class, ['--days' => 30])
    ->dailyAt('02:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping()
    ->runInBackground()
    ->onFailure(function () {
        // Log failure - in production, send alert
        Log::error('Digital Shredder Protocol purge job failed');
    })
    ->onSuccess(function () {
        Log::info('Digital Shredder Protocol purge job completed successfully');
    });

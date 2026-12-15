<?php

namespace App\Providers;

use App\Events\ApplicationCreated;
use App\Listeners\SendAdminNotifications;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\NotificationLog;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\Refund;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Observers\BookingDocumentObserver;
use App\Observers\BookingObserver;
use App\Observers\OperatorObserver;
use App\Observers\QaTestDataObserver;
use App\Observers\RefundObserver;
use App\Observers\ServiceObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('qa')) {
            Vite::useHotFile(storage_path('vite.hot'));
        }

        Event::listen(
            ApplicationCreated::class,
            [SendAdminNotifications::class, 'handle']
        );

        Booking::observe(BookingObserver::class);
        BookingDocument::observe(BookingDocumentObserver::class);
        Operator::observe(OperatorObserver::class);
        Refund::observe(RefundObserver::class);
        Service::observe(ServiceObserver::class);

        foreach ([
            User::class,
            Booking::class,
            BookingDocument::class,
            Operator::class,
            OperatorBooking::class,
            NotificationLog::class,
            AuditLog::class,
            Refund::class,
            Service::class,
            ServiceCategory::class,
        ] as $model) {
            $model::observe(QaTestDataObserver::class);
        }
    }
}

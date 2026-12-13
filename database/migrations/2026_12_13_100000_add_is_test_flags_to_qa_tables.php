<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QA-only tagging. Every synthetic record created by QaDemoDataSeeder is marked
 * is_test = true so `php artisan qa:cleanup` can delete QA data without ever
 * touching a real customer record.
 *
 * The columns are additive and default to false, so existing data is untouched.
 */
return new class extends Migration
{
    private const TABLES = [
        'users',
        'bookings',
        'booking_documents',
        'operators',
        'operator_bookings',
        'notification_logs',
        'audit_logs',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'is_test')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->boolean('is_test')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'is_test')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('is_test');
            });
        }
    }
};

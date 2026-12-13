<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['service_categories', 'services', 'refunds'];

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

        if (Schema::hasTable('refunds') && ! Schema::hasColumn('refunds', 'requested_at')) {
            Schema::table('refunds', function (Blueprint $table): void {
                $table->timestamp('requested_at')->nullable();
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

        if (Schema::hasTable('refunds') && Schema::hasColumn('refunds', 'requested_at')) {
            Schema::table('refunds', function (Blueprint $table): void {
                $table->dropColumn('requested_at');
            });
        }
    }
};

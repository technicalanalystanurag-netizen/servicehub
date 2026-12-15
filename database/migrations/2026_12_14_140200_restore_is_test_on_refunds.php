<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * 2026_12_14_051929_update_refunds_status_enum rebuilds the refunds table
     * and does not copy the is_test column. On a fresh database (and in the QA
     * database) that removed a column the Refund model and the QA seeder use.
     * Add it back when it is missing.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('refunds', 'is_test')) {
            Schema::table('refunds', function (Blueprint $table) {
                $table->boolean('is_test')->default(false)->index()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('refunds', 'is_test')) {
            Schema::table('refunds', function (Blueprint $table) {
                $table->dropIndex(['is_test']);
                $table->dropColumn('is_test');
            });
        }
    }
};

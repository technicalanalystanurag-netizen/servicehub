<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * RefundService records when a refund was requested and the admin views
     * display it, but the column was missing from the table.
     */
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->timestamp('requested_at')->nullable()->after('requested_by')->index();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropColumn('requested_at');
        });
    }
};

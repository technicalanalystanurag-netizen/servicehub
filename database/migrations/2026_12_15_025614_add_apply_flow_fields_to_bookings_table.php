<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_screenshot_path')->nullable()->after('receipt_path');
            $table->timestamp('payment_screenshot_submitted_at')->nullable()->after('payment_screenshot_path');
            $table->timestamp('work_started_at')->nullable()->after('estimated_completion_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_screenshot_path', 'payment_screenshot_submitted_at', 'work_started_at']);
        });
    }
};

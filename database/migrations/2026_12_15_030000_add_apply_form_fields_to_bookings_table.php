<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->text('work_description')->nullable();
            $table->string('other_work', 500)->nullable();
            $table->boolean('notification_opt_in')->default(false);
            $table->timestamp('customer_submitted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'work_description',
                'other_work',
                'notification_opt_in',
                'customer_submitted_at',
            ]);
        });
    }
};

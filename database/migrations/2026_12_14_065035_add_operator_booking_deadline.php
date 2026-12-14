<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('operator_bookings', function (Blueprint $table) {
            // Acceptance deadline - operator must accept within this time
            $table->timestamp('accepted_at')->nullable()->change();
            $table->timestamp('assignment_deadline')->nullable()
                ->after('accepted_at')
                ->comment('Deadline for operator to accept the assignment');
            $table->unsignedInteger('timeout_minutes')->nullable()
                ->after('assignment_deadline')
                ->comment('Minutes within which operator must accept assignment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operator_bookings', function (Blueprint $table) {
            $table->dropColumn(['assignment_deadline', 'timeout_minutes']);
        });
    }
};

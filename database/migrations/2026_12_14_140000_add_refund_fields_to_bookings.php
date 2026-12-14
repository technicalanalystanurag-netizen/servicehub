<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The refund services track the latest refund state on the booking so the
     * customer and admin views can show it without an extra query. The columns
     * were missing from the bookings table.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('refund_status')->nullable()->index()->after('payment_confirmed_at');
            $table->timestamp('refund_requested_at')->nullable()->after('refund_status');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['refund_status', 'refund_requested_at']);
        });
    }
};

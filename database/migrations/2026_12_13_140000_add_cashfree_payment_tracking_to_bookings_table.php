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
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('cashfree_order_id', 100)->nullable()->unique()->after('payment_review_note');
            $table->string('payment_session_id')->nullable()->after('cashfree_order_id');
            $table->string('payment_id', 100)->nullable()->after('payment_session_id');
            $table->timestamp('paid_at')->nullable()->after('payment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['cashfree_order_id']);
            $table->dropColumn([
                'cashfree_order_id',
                'payment_session_id',
                'payment_id',
                'paid_at',
            ]);
        });
    }
};

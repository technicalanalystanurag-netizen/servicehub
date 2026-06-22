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
            $table->string('receipt_path')->nullable()->after('status');
            $table->string('payment_status')->default('pending_review')->after('receipt_path');
            $table->timestamp('payment_reviewed_at')->nullable()->after('payment_status');
            $table->text('payment_review_note')->nullable()->after('payment_reviewed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'receipt_path',
                'payment_status',
                'payment_reviewed_at',
                'payment_review_note',
            ]);
        });
    }
};

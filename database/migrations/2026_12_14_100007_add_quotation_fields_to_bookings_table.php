<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('quotation_id')->nullable()->after('provider_id')->constrained('quotations')->nullOnDelete();
            $table->string('quotation_version')->nullable()->after('quotation_id');
            $table->text('quotation_snapshot')->nullable()->after('quotation_version'); // JSON snapshot of accepted quotation values
            $table->timestamp('payment_confirmed_at')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['quotation_id']);
            $table->dropColumn(['quotation_id', 'quotation_version', 'quotation_snapshot', 'payment_confirmed_at']);
        });
    }
};

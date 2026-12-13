<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('tracking_code')->unique()->nullable()->after('id');
            $table->string('customer_name')->nullable()->after('user_id');
            $table->string('whatsapp_number')->nullable()->after('customer_name');
            $table->text('customer_notes')->nullable()->after('notes');
            $table->text('operator_notes')->nullable()->after('provider_note');
            $table->text('admin_notes')->nullable()->after('operator_notes');
            $table->string('receipt_number')->nullable()->unique()->after('tracking_code');
            $table->decimal('total_amount', 10, 2)->nullable()->after('receipt_number');
            $table->string('payment_method')->nullable()->after('total_amount');
            $table->boolean('whatsapp_notified')->default(false)->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'tracking_code', 'customer_name', 'whatsapp_number',
                'customer_notes', 'operator_notes', 'admin_notes',
                'receipt_number', 'total_amount', 'payment_method',
                'whatsapp_notified',
            ]);
        });
    }
};

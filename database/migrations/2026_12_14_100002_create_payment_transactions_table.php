<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->string('gateway_order_id')->unique()->index(); // Cashfree order id
            $table->string('gateway_payment_id')->nullable()->unique()->index(); // Cashfree payment id
            $table->string('gateway_reference')->nullable(); // additional gateway ref
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('status')->default('pending'); // pending, success, failed, cancelled, expired, refunded
            $table->text('gateway_response')->nullable(); // raw verified webhook payload (sanitized)
            $table->string('webhook_signature')->nullable();
            $table->timestamp('webhook_received_at')->nullable();
            $table->timestamp('confirmed_at')->nullable(); // when we marked confirmed
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete(); // admin for manual verification
            $table->text('manual_verification_evidence')->nullable(); // admin-uploaded evidence for manual confirmation
            $table->string('idempotency_key')->unique()->index(); // prevent duplicate callback processing
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['quotation_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('entry_type'); // customer_payment, govt_fee_collected, cafe_revenue, operator_payable, company_share, tax_liability, gateway_fee, settlement_paid, reversal
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('settlement_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('direction'); // debit / credit
            $table->text('description');
            $table->string('reference')->nullable()->index(); // e.g. invoice/receipt/settlement ref
            $table->timestamp('recorded_at')->useCurrent();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['entry_type', 'recorded_at']);
            $table->index(['booking_id', 'entry_type']);
            $table->index(['settlement_batch_id', 'entry_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_ledger_entries');
    }
};

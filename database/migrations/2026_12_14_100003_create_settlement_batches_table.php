<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_batches', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique()->index(); // e.g. SET-20261214-ABCD
            $table->foreignId('operator_id')->constrained('operators')->onDelete('cascade');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); // admin who approved
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete(); // admin who marked processed
            $table->decimal('gross_service_revenue', 12, 2)->default(0);
            $table->decimal('operator_payable', 12, 2)->default(0);
            $table->decimal('company_share', 12, 2)->default(0);
            $table->decimal('tax_liability', 12, 2)->default(0);
            $table->decimal('gateway_fees', 12, 2)->default(0);
            $table->decimal('net_collection', 12, 2)->default(0);
            $table->string('status')->default('pending_review'); // pending_review, approved, processing, paid, failed, reversed
            $table->text('notes')->nullable();
            $table->text('reversal_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'status']);
            $table->index('reference_number');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_batches');
    }
};

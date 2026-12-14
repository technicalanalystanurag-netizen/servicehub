<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Update the refunds status ENUM to include all spec-required statuses:
     * not_applicable, requested, under_review, approved, processing,
     * partially_refunded, refunded, rejected, failed
     */
    public function up(): void
    {
        Schema::create('refunds_new', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->decimal('refund_amount', 10, 2);
            $table->string('reason')->index();
            $table->text('customer_notes')->nullable();
            $table->enum('status', [
                'not_applicable',
                'requested',
                'under_review',
                'approved',
                'processing',
                'partially_refunded',
                'refunded',
                'rejected',
                'failed',
            ])->default('requested')->index();
            $table->string('requested_by')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('cashfree_refund_id')->nullable()->unique();
            $table->string('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        // Copy existing data
        DB::statement(
            'INSERT INTO refunds_new (id, booking_id, refund_amount, reason, customer_notes, status, requested_by, admin_notes, approved_by, approved_at, completed_at, cashfree_refund_id, failure_reason, created_at, updated_at)
             SELECT id, booking_id, refund_amount, reason, customer_notes, status, requested_by, admin_notes, approved_by, approved_at, completed_at, cashfree_refund_id, failure_reason, created_at, updated_at
             FROM refunds'
        );

        Schema::drop('refunds');
        Schema::rename('refunds_new', 'refunds');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('refunds_old', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->decimal('refund_amount', 10, 2);
            $table->string('reason')->index();
            $table->text('customer_notes')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'processing', 'completed', 'failed'])->default('pending')->index();
            $table->string('requested_by')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('cashfree_refund_id')->nullable()->unique();
            $table->string('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        DB::statement(
            'INSERT INTO refunds_old (id, booking_id, refund_amount, reason, customer_notes, status, requested_by, admin_notes, approved_by, approved_at, completed_at, cashfree_refund_id, failure_reason, created_at, updated_at)
             SELECT id, booking_id, refund_amount, reason, customer_notes, status, requested_by, admin_notes, approved_by, approved_at, completed_at, cashfree_refund_id, failure_reason, created_at, updated_at
             FROM refunds'
        );

        Schema::drop('refunds');
        Schema::rename('refunds_old', 'refunds');
    }
};

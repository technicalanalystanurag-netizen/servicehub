<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique()->index(); // e.g. Q-20261214-ABCD1234
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('service_description'); // snapshot of what is being quoted
            $table->text('processing_notes')->nullable();
            $table->text('terms')->nullable();

            // Monetary components (all decimal:2, stored separately - govt fee never becomes revenue)
            $table->decimal('government_fee', 12, 2)->default(0);
            $table->decimal('cafe_service_charge', 12, 2)->default(0);
            $table->decimal('additional_charges', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_payable', 12, 2)->default(0);
            $table->string('currency', 3)->default('INR');

            // Validity & lifecycle
            $table->date('valid_until')->nullable();
            $table->string('status')->default('draft'); // draft, sent, accepted, declined, expired, revised
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamp('expired_at')->nullable();

            // Audit
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade'); // admin who issued
            $table->foreignId('revised_from')->nullable()->constrained('quotations')->nullOnDelete(); // prior version
            $table->integer('version')->default(1);
            $table->timestamp('accepted_at_by')->nullable(); // kept for clarity, actor in audit log
            $table->string('accepted_by_ip')->nullable();
            $table->timestamps();
            $table->softDeletes(); // drafts can be soft-deleted; accepted quotations are immutable via app logic

            $table->index(['booking_id', 'status']);
            $table->index(['customer_id', 'status']);
            $table->index('reference_number');
            $table->index('valid_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};

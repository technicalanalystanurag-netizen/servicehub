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
        Schema::create('sla_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->string('event_type')->index(); // request_received, admin_reviewed, quotation_sent, quotation_accepted, payment_confirmed, operator_assigned, operator_accepted, processing_started, proof_submitted, admin_reviewed, completed, delivered
            $table->string('stage')->nullable(); // request, review, quotation, payment, assignment, processing, completion, delivery
            $table->timestamp('occurred_at')->nullable();
            $table->timestamp('due_at')->nullable(); // SLA deadline for this event
            $table->boolean('is_breached')->default(false);
            $table->timestamp('breached_at')->nullable();
            $table->text('breach_reason')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable(); // Actual duration in minutes
            $table->unsignedInteger('sla_minutes')->nullable(); // SLA limit in minutes
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'event_type']);
            $table->index(['is_breached']);
            $table->index(['due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sla_events');
    }
};

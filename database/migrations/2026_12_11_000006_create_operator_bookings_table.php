<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operator_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->foreignId('operator_id')->constrained('operators')->onDelete('cascade');
            $table->enum('status', ['pending', 'accepted', 'in_progress', 'needs_info', 'completed', 'rejected'])->default('pending');
            $table->text('operator_remarks')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'operator_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operator_bookings');
    }
};

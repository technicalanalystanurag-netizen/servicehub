<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_batch_id')->constrained()->onDelete('cascade');
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->foreignId('operator_id')->constrained('operators')->onDelete('cascade');
            $table->decimal('cafe_service_charge', 12, 2)->default(0);
            $table->decimal('operator_earning', 12, 2)->default(0);
            $table->decimal('company_share', 12, 2)->default(0);
            $table->string('commission_basis')->nullable(); // explicit config: percentage or fixed amount
            $table->decimal('commission_value', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['settlement_batch_id', 'booking_id']); // prevent duplicate settlement of same booking
            $table->index(['settlement_batch_id', 'operator_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_items');
    }
};

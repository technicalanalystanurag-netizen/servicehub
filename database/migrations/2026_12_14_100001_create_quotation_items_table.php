<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->onDelete('cascade');
            $table->string('label'); // e.g. "Government fee", "Digital Cafe service charge", "Tax", "Additional charge", "Discount"
            $table->string('type'); // govt_fee, cafe_charge, additional, tax, discount
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('note')->nullable(); // e.g. source URL for verified govt fee
            $table->boolean('is_revenue')->default(false); // govt_fee items are NOT revenue
            $table->timestamps();

            $table->index(['quotation_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
    }
};

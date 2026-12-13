<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->text('short_description')->nullable();
            $table->decimal('tax_amount', 10, 2)->nullable();
            $table->string('tax_source_url', 2048)->nullable();
            $table->timestamp('tax_verified_at')->nullable();
            $table->string('request_mode')->default('standard');
            $table->timestamp('public_approved_at')->nullable();
            $table->foreignId('public_approved_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['public_approved_by']);
            $table->dropColumn([
                'short_description',
                'tax_amount',
                'tax_source_url',
                'tax_verified_at',
                'request_mode',
                'public_approved_at',
                'public_approved_by',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->decimal('cafe_service_charge', 10, 2)->nullable();
            $table->timestamp('cafe_charge_approved_at')->nullable();
            $table->foreignId('cafe_charge_approved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->decimal('government_fee', 10, 2)->nullable();
            $table->text('government_fee_note')->nullable();
            $table->string('government_fee_source_url', 2048)->nullable();
            $table->timestamp('government_fee_verified_at')->nullable();

            $table->text('eligibility')->nullable();
            $table->string('official_application_url', 2048)->nullable();
            $table->text('processing_notes')->nullable();
            $table->text('tax_treatment_note')->nullable();
            $table->string('verification_status')->default('requires_admin_review')->index();
            $table->string('research_source_url', 2048)->nullable();
            $table->timestamp('research_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['cafe_charge_approved_by']);
            $table->dropColumn([
                'cafe_service_charge',
                'cafe_charge_approved_at',
                'cafe_charge_approved_by',
                'government_fee',
                'government_fee_note',
                'government_fee_source_url',
                'government_fee_verified_at',
                'eligibility',
                'official_application_url',
                'processing_notes',
                'tax_treatment_note',
                'verification_status',
                'research_source_url',
                'research_verified_at',
            ]);
        });
    }
};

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
        Schema::table('services', function (Blueprint $table) {
            // Pricing type: fixed price vs manual quotation
            $table->enum('pricing_type', ['fixed', 'manual_quote'])
                ->default('fixed')
                ->after('request_mode')
                ->comment('fixed = set price, manual_quote = admin must create quotation');

            // Tax configuration
            $table->string('tax_jurisdiction', 100)->nullable()
                ->after('pricing_type')
                ->comment('e.g., uttar_pradesh, delhi, maharashtra');
            $table->enum('tax_treatment_type', ['inclusive', 'exclusive', 'not_applicable'])
                ->default('not_applicable')
                ->after('tax_jurisdiction')
                ->comment('inclusive = tax included in price, exclusive = tax added on top');
            $table->decimal('tax_rate', 5, 2)->nullable()
                ->after('tax_treatment_type')
                ->comment('Tax rate as percentage, e.g., 18.00 for 18% GST');
            $table->date('tax_effective_date')->nullable()
                ->after('tax_rate')
                ->comment('Date when this tax rate becomes effective');

            // Discount configuration
            $table->boolean('discount_eligible')->default(false)
                ->after('tax_effective_date')
                ->comment('Whether discounts are allowed on this service');

            // Operator earning configuration
            $table->enum('operator_earning_rule', ['fixed_amount', 'percentage_of_cafe_charge', 'custom'])
                ->default('percentage_of_cafe_charge')
                ->after('discount_eligible')
                ->comment('How operator earnings are calculated');
            $table->decimal('operator_earning_value', 10, 2)->nullable()
                ->after('operator_earning_rule')
                ->comment('Fixed amount or percentage value for operator earning');

            // Refund policy
            $table->enum('refund_policy', [
                'full_before_assignment',
                'partial_after_assignment',
                'no_refund_after_submission',
                'custom',
            ])->default('full_before_assignment')
                ->after('operator_earning_value')
                ->comment('Refund eligibility policy based on work progress');

            // SLA configuration
            $table->unsignedSmallInteger('sla_hours')->nullable()
                ->after('refund_policy')
                ->comment('Expected processing duration in hours');
            $table->unsignedSmallInteger('response_deadline_hours')->nullable()
                ->after('sla_hours')
                ->comment('Operator acceptance deadline in hours');
            $table->unsignedSmallInteger('processing_deadline_hours')->nullable()
                ->after('response_deadline_hours')
                ->comment('Processing deadline in hours');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'pricing_type',
                'tax_jurisdiction',
                'tax_treatment_type',
                'tax_rate',
                'tax_effective_date',
                'discount_eligible',
                'operator_earning_rule',
                'operator_earning_value',
                'refund_policy',
                'sla_hours',
                'response_deadline_hours',
                'processing_deadline_hours',
            ]);
        });
    }
};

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
        Schema::table('operators', function (Blueprint $table) {
            // Service area / location for operator matching
            $table->string('service_area')->nullable()
                ->after('specialization')
                ->comment('Geographic area served by operator (e.g., district, city)');
            $table->text('skills')->nullable()
                ->after('service_area')
                ->comment('Comma-separated list of skills the operator possesses');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operators', function (Blueprint $table) {
            $table->dropColumn(['service_area', 'skills']);
        });
    }
};

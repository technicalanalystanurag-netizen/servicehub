<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('provider_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->restrictOnDelete();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('provider_id')
                ->nullable()
                ->after('service_id')
                ->constrained()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('provider_id');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('provider_id');
        });
    }
};

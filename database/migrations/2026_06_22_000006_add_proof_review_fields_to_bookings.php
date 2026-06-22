<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('proof_status')->nullable()->after('proof_image');
            $table->text('proof_review_note')->nullable()->after('proof_status');
            $table->timestamp('proof_submitted_at')->nullable()->after('proof_review_note');
            $table->timestamp('proof_reviewed_at')->nullable()->after('proof_submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'proof_status',
                'proof_review_note',
                'proof_submitted_at',
                'proof_reviewed_at',
            ]);
        });
    }
};

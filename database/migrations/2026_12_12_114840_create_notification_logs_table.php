<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained()->onDelete('set null');
            $table->string('order_id')->nullable()->index();
            $table->string('channel')->index(); // email, whatsapp
            $table->string('recipient')->index();
            $table->string('event_type')->index(); // application_created, etc.
            $table->string('delivery_status')->default('pending'); // pending, sent, delivered, failed
            $table->string('provider_reference')->nullable(); // WhatsApp message ID, etc.
            $table->integer('attempt_count')->default(0);
            $table->text('error_details')->nullable(); // no secrets
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};

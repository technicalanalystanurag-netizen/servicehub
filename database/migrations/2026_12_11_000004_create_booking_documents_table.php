<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->string('document_type'); // aadhaar, photo, signature, marksheet, other
            $table->string('document_label'); // Aadhaar Card, Passport Photo, etc.
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedInteger('file_size')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->text('verification_note')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_documents');
    }
};

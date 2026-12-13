<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_replacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->foreignId('original_document_id')->constrained('booking_documents')->onDelete('cascade');
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('encrypted_path'); // Path in documents_encrypted disk
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedInteger('file_size')->nullable();
            $table->enum('status', ['staged', 'under_review', 'approved', 'rejected', 'committed'])->default('staged');
            $table->text('citizen_notes')->nullable(); // Why replacement is needed
            $table->text('operator_notes')->nullable(); // Review notes
            $table->foreignId('reviewed_by_operator_id')->nullable()->constrained('operators')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['original_document_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_replacements');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('hindi_name')->nullable()->after('name');
            $table->text('document_checklist')->nullable()->after('description');
            $table->boolean('is_featured')->default(false)->after('price');
            $table->boolean('is_active')->default(true)->after('is_featured');
            $table->string('slug')->nullable()->unique()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn(['category_id', 'hindi_name', 'document_checklist', 'is_featured', 'is_active', 'slug']);
        });
    }
};

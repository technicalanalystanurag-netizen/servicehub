<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add durable deletion evidence to the document lifecycle.
 *
 * A deleted document used to leave no trace at all: the encrypted bytes were
 * unlinked and the database row was hard-deleted, so it was impossible to
 * distinguish "erased per request" from "never existed" from "orphaned on
 * disk". These columns record who deleted what, when, and why.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_documents', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable()->after('is_test');
            $table->string('deleted_by_type')->nullable()->after('deleted_at');
            $table->unsignedBigInteger('deleted_by_id')->nullable()->after('deleted_by_type');
            $table->string('deletion_reason')->nullable()->after('deleted_by_id');

            $table->index(['deleted_at'], 'booking_documents_deleted_at_index');
        });

        Schema::table('document_replacements', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable();
            $table->string('deleted_by_type')->nullable();
            $table->unsignedBigInteger('deleted_by_id')->nullable();
            $table->string('deletion_reason')->nullable();

            $table->index(['deleted_at'], 'document_replacements_deleted_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('document_replacements', function (Blueprint $table) {
            $table->dropIndex('document_replacements_deleted_at_index');
            $table->dropColumn([
                'deleted_at',
                'deleted_by_type',
                'deleted_by_id',
                'deletion_reason',
            ]);
        });

        Schema::table('booking_documents', function (Blueprint $table) {
            $table->dropIndex('booking_documents_deleted_at_index');
            $table->dropColumn([
                'deleted_at',
                'deleted_by_type',
                'deleted_by_id',
                'deletion_reason',
            ]);
        });
    }
};

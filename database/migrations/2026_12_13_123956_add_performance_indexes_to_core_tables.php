<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds missing indexes for common query patterns identified in:
     * - AdminWorkspaceController (requests, history, audit)
     * - BookingController (index, user bookings)
     * - AdminOperatorController (operator bookings)
     * - PurgeExpiredDocuments command
     * - RefundService queries
     */
    public function up(): void
    {
        // === BOOKINGS TABLE ===
        // Query patterns:
        // - where('status', '...') + where('completed_at', '<', $cutoff) [PurgeExpiredDocuments]
        // - where('user_id', ...)->where('status', ...) [User booking lists]
        // - where('provider_id', ...)->where('status', ...) [Provider booking lists]
        // - where('booking_date', ...)->where('status', ...) [Date range reports]
        // - orderBy('created_at', 'desc') [Most admin lists]

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                // Composite for status + date filtering (PurgeExpiredDocuments, admin lists)
                if (! $this->indexExists('bookings', 'bookings_status_completed_idx')) {
                    $table->index(['status', 'completed_at'], 'bookings_status_completed_idx');
                }

                // For "my bookings" queries
                if (! $this->indexExists('bookings', 'bookings_user_status_idx')) {
                    $table->index(['user_id', 'status'], 'bookings_user_status_idx');
                }

                // For operator/provider assignment lookups
                if (! $this->indexExists('bookings', 'bookings_provider_status_idx')) {
                    $table->index(['provider_id', 'status'], 'bookings_provider_status_idx');
                }

                // For date-range reports
                if (! $this->indexExists('bookings', 'bookings_date_status_idx')) {
                    $table->index(['booking_date', 'status'], 'bookings_date_status_idx');
                }

                // For created_at ordering (most lists)
                if (! $this->indexExists('bookings', 'bookings_created_idx')) {
                    $table->index('created_at', 'bookings_created_idx');
                }
            });
        }

        // === SERVICES TABLE ===
        // Query patterns:
        // - where('is_active', true)->where('category_id', ...) [Catalog]
        // - where('is_active', true)->where('is_featured', true) [Featured]

        if (Schema::hasTable('services')) {
            Schema::table('services', function (Blueprint $table) {
                if (! $this->indexExists('services', 'services_active_category_idx')) {
                    $table->index(['is_active', 'category_id'], 'services_active_category_idx');
                }

                if (! $this->indexExists('services', 'services_active_featured_idx')) {
                    $table->index(['is_active', 'is_featured'], 'services_active_featured_idx');
                }

                // Composite for scopeActive(): is_active + public_approved_at + verification_status
                if (! $this->indexExists('services', 'services_public_approval_idx')) {
                    $table->index(['is_active', 'public_approved_at', 'verification_status'], 'services_public_approval_idx');
                }
            });
        }

        // === OPERATORS TABLE ===
        // Query patterns:
        // - where('is_approved', true)->where('is_active', true) [Active operators]
        // - where('specialization', ...) [Specialization filter]

        if (Schema::hasTable('operators')) {
            Schema::table('operators', function (Blueprint $table) {
                if (! $this->indexExists('operators', 'operators_approved_active_idx')) {
                    $table->index(['is_approved', 'is_active'], 'operators_approved_active_idx');
                }

                if (! $this->indexExists('operators', 'operators_specialization_idx')) {
                    $table->index('specialization', 'operators_specialization_idx');
                }
            });
        }

        // === OPERATOR_BOOKINGS TABLE ===
        // Query patterns:
        // - where('operator_id', ...)->where('status', ...) [Operator workload]
        // - where('booking_id', ...)->where('status', ...) [Booking assignment status]

        if (Schema::hasTable('operator_bookings')) {
            Schema::table('operator_bookings', function (Blueprint $table) {
                if (! $this->indexExists('operator_bookings', 'operator_bookings_operator_status_idx')) {
                    $table->index(['operator_id', 'status'], 'operator_bookings_operator_status_idx');
                }

                if (! $this->indexExists('operator_bookings', 'operator_bookings_booking_status_idx')) {
                    $table->index(['booking_id', 'status'], 'operator_bookings_booking_status_idx');
                }
            });
        }

        // === AUDIT_LOGS TABLE ===
        // Query patterns:
        // - where('booking_id', ...)->orderBy('created_at') [Booking audit trail]
        // - where('actor_type', ...)->where('actor_id', ...)->orderBy('created_at') [User activity]

        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                if (! $this->indexExists('audit_logs', 'audit_logs_booking_created_idx')) {
                    $table->index(['booking_id', 'created_at'], 'audit_logs_booking_created_idx');
                }

                if (! $this->indexExists('audit_logs', 'audit_logs_actor_created_idx')) {
                    $table->index(['actor_type', 'actor_id', 'created_at'], 'audit_logs_actor_created_idx');
                }
            });
        }

        // === REFUNDS TABLE ===
        // Already has: ['booking_id', 'status'], ['status', 'created_at'], 'reason'

        // === BOOKING_DOCUMENTS ===
        // Already has: ['booking_id', 'document_type']

        // === DOCUMENT_REPLACEMENTS ===
        // Already has: ['booking_id', 'status'], ['original_document_id', 'status']
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropIndex('bookings_status_completed_idx');
                $table->dropIndex('bookings_user_status_idx');
                $table->dropIndex('bookings_provider_status_idx');
                $table->dropIndex('bookings_date_status_idx');
                $table->dropIndex('bookings_created_idx');
            });
        }

        if (Schema::hasTable('services')) {
            Schema::table('services', function (Blueprint $table) {
                $table->dropIndex('services_active_category_idx');
                $table->dropIndex('services_active_featured_idx');
                $table->dropIndex('services_public_approval_idx');
            });
        }

        if (Schema::hasTable('operators')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->dropIndex('operators_approved_active_idx');
                $table->dropIndex('operators_specialization_idx');
            });
        }

        if (Schema::hasTable('operator_bookings')) {
            Schema::table('operator_bookings', function (Blueprint $table) {
                $table->dropIndex('operator_bookings_operator_status_idx');
                $table->dropIndex('operator_bookings_booking_status_idx');
            });
        }

        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropIndex('audit_logs_booking_created_idx');
                $table->dropIndex('audit_logs_actor_created_idx');
            });
        }
    }

    /**
     * Check if index exists (SQLite compatible).
     */
    private function indexExists(string $table, string $index): bool
    {
        try {
            $indexes = Schema::getConnection()->getDoctrineSchemaManager()->listTableIndexes($table);

            return isset($indexes[$index]);
        } catch (Exception) {
            // Fallback: try to drop and catch exception
            return false;
        }
    }
};

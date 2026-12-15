<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RefundMigrationSafetyTest extends TestCase
{
    #[Test]
    public function refund_statuses_are_mapped_safely_across_corrective_migration_rollback_and_reapply(): void
    {
        $originalConnection = DB::getDefaultConnection();

        config([
            'database.connections.refund_migration_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('refund_migration_test');
        DB::setDefaultConnection('refund_migration_test');

        try {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
            });

            Schema::create('bookings', function (Blueprint $table) {
                $table->id();
            });

            Schema::create('refunds', function (Blueprint $table) {
                $table->id();
                $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
                $table->decimal('refund_amount', 10, 2);
                $table->string('reason');
                $table->text('customer_notes')->nullable();
                $table->string('status');
                $table->string('requested_by')->nullable();
                $table->text('admin_notes')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('cashfree_refund_id')->nullable();
                $table->text('failure_reason')->nullable();
                $table->timestamps();
                $table->timestamp('requested_at')->nullable();
                $table->boolean('is_test')->default(false);
            });

            DB::table('bookings')->insert(['id' => 1]);

            DB::table('refunds')->insert([
                ['id' => 1, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'not_applicable'],
                ['id' => 2, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'requested'],
                ['id' => 3, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'under_review'],
                ['id' => 4, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'approved'],
                ['id' => 5, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'processing'],
                ['id' => 6, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'partially_refunded'],
                ['id' => 7, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'refunded'],
                ['id' => 8, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'rejected'],
                ['id' => 9, 'booking_id' => 1, 'refund_amount' => 100, 'reason' => 'customer_request', 'status' => 'failed'],
            ]);

            $migration = require base_path('database/migrations/2026_12_15_000000_prepare_refunds_status_rollback.php');

            $migration->down();

            $this->assertTrue(
                Schema::hasIndex('refunds', ['requested_at']),
                'The corrective rollback must preserve the index required by the requested_at migration.'
            );
            $this->assertTrue(
                Schema::hasIndex('refunds', ['is_test']),
                'The corrective rollback must preserve the index required by the is_test migration.'
            );

            $restoreIsTestMigration = require base_path('database/migrations/2026_12_14_140200_restore_is_test_on_refunds.php');
            $addRequestedAtMigration = require base_path('database/migrations/2026_12_14_140100_add_requested_at_to_refunds.php');

            $restoreIsTestMigration->down();
            $addRequestedAtMigration->down();

            $this->assertFalse(Schema::hasColumn('refunds', 'is_test'));
            $this->assertFalse(Schema::hasColumn('refunds', 'requested_at'));

            $this->assertEqualsCanonicalizing([
                1 => 'pending',
                2 => 'pending',
                3 => 'pending',
                4 => 'approved',
                5 => 'processing',
                6 => 'processing',
                7 => 'completed',
                8 => 'rejected',
                9 => 'failed',
            ], DB::table('refunds')->pluck('status', 'id')->all());

            $migration->up();

            $this->assertEqualsCanonicalizing([
                1 => 'requested',
                2 => 'requested',
                3 => 'requested',
                4 => 'approved',
                5 => 'processing',
                6 => 'processing',
                7 => 'refunded',
                8 => 'rejected',
                9 => 'failed',
            ], DB::table('refunds')->pluck('status', 'id')->all());
        } finally {
            DB::purge('refund_migration_test');
            DB::setDefaultConnection($originalConnection);
        }
    }

    #[Test]
    public function corrective_refund_migration_rolls_back_as_a_real_batch_without_breaking_earlier_migrations(): void
    {
        $originalConnection = DB::getDefaultConnection();
        $migrationDirectory = storage_path('framework/testing/refund-migration-batch-'.Str::uuid());

        config([
            'database.connections.refund_migration_batch_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('refund_migration_batch_test');
        DB::setDefaultConnection('refund_migration_batch_test');

        try {
            File::ensureDirectoryExists($migrationDirectory);

            foreach ([
                '2026_12_14_051929_update_refunds_status_enum.php',
                '2026_12_14_140100_add_requested_at_to_refunds.php',
                '2026_12_14_140200_restore_is_test_on_refunds.php',
                '2026_12_15_000000_prepare_refunds_status_rollback.php',
            ] as $migration) {
                File::copy(
                    base_path('database/migrations/'.$migration),
                    $migrationDirectory.'/'.$migration
                );
            }

            Schema::create('users', function (Blueprint $table): void {
                $table->id();
            });

            Schema::create('bookings', function (Blueprint $table): void {
                $table->id();
            });

            Schema::create('refunds', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
                $table->decimal('refund_amount', 10, 2);
                $table->string('reason')->index();
                $table->text('customer_notes')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected', 'processing', 'completed', 'failed'])->default('pending')->index();
                $table->string('requested_by')->nullable();
                $table->text('admin_notes')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('cashfree_refund_id')->nullable()->unique();
                $table->text('failure_reason')->nullable();
                $table->timestamps();
                $table->index(['booking_id', 'status']);
                $table->index(['status', 'created_at']);
            });

            DB::table('bookings')->insert(['id' => 1]);

            $this->assertSame(0, Artisan::call('migrate', [
                '--database' => 'refund_migration_batch_test',
                '--path' => $migrationDirectory,
                '--realpath' => true,
                '--force' => true,
            ]), Artisan::output());

            DB::table('refunds')->insert([
                'booking_id' => 1,
                'refund_amount' => 100,
                'reason' => 'customer_request',
                'status' => 'refunded',
                'requested_at' => '2026-12-15 10:00:00',
                'is_test' => false,
            ]);

            $this->assertSame(0, Artisan::call('migrate:rollback', [
                '--database' => 'refund_migration_batch_test',
                '--path' => $migrationDirectory,
                '--realpath' => true,
                '--batch' => 1,
                '--step' => 1,
                '--force' => true,
            ]), Artisan::output());

            $this->assertTrue(
                Schema::hasIndex('refunds', ['requested_at']),
                'The corrective migration rollback must preserve the requested_at index for the earlier migration.'
            );
            $this->assertTrue(
                Schema::hasIndex('refunds', ['is_test']),
                'The corrective migration rollback must preserve the is_test index for the earlier migration.'
            );

            $this->assertSame(0, Artisan::call('migrate:rollback', [
                '--database' => 'refund_migration_batch_test',
                '--path' => $migrationDirectory,
                '--realpath' => true,
                '--batch' => 1,
                '--force' => true,
            ]), Artisan::output());

            $this->assertFalse(Schema::hasColumn('refunds', 'requested_at'));
            $this->assertFalse(Schema::hasColumn('refunds', 'is_test'));
            $this->assertSame('completed', DB::table('refunds')->value('status'));
        } finally {
            DB::purge('refund_migration_batch_test');
            DB::setDefaultConnection($originalConnection);
            File::deleteDirectory($migrationDirectory);
        }
    }
}

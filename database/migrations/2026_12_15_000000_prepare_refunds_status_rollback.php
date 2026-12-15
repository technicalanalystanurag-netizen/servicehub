<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep refund status data valid when the already-applied enum migration is
     * rolled back. The original migration cannot be rewritten because it is
     * already present in migration history.
     */
    public function up(): void
    {
        $this->rebuildRefundsTable(
            'refunds_status_new',
            [
                'not_applicable',
                'requested',
                'under_review',
                'approved',
                'processing',
                'partially_refunded',
                'refunded',
                'rejected',
                'failed',
            ],
            [
                'pending' => 'requested',
                'completed' => 'refunded',
            ],
            'requested',
        );

        $this->ensureSupportingColumns();
        $this->ensureCurrentIndexes();
    }

    /**
     * Convert the current lifecycle statuses back to the legacy enum values
     * expected by the earlier applied migration before it is rolled back.
     */
    public function down(): void
    {
        $this->rebuildRefundsTable(
            'refunds_status_legacy',
            [
                'pending',
                'approved',
                'rejected',
                'processing',
                'completed',
                'failed',
            ],
            [
                'not_applicable' => 'pending',
                'requested' => 'pending',
                'under_review' => 'pending',
                'approved' => 'approved',
                'processing' => 'processing',
                'partially_refunded' => 'processing',
                'refunded' => 'completed',
                'rejected' => 'rejected',
                'failed' => 'failed',
            ],
            'pending',
        );

        $this->ensureCurrentIndexes();
    }

    /**
     * @param  array<int, string>  $statuses
     * @param  array<string, string>  $statusMap
     */
    private function rebuildRefundsTable(
        string $shadowTable,
        array $statuses,
        array $statusMap,
        string $defaultStatus
    ): void {
        if (! Schema::hasTable('refunds')) {
            return;
        }

        // A previously interrupted enum migration can leave either shadow table
        // behind. It is never the authoritative table.
        Schema::dropIfExists('refunds_new');
        Schema::dropIfExists('refunds_old');
        Schema::dropIfExists($shadowTable);

        $hasRequestedAt = Schema::hasColumn('refunds', 'requested_at');
        $hasIsTest = Schema::hasColumn('refunds', 'is_test');

        Schema::disableForeignKeyConstraints();

        try {
            Schema::create($shadowTable, function (Blueprint $table) use (
                $statuses,
                $defaultStatus,
                $hasRequestedAt,
                $hasIsTest
            ): void {
                $table->id();
                $table->foreignId('booking_id')->constrained()->onDelete('cascade');
                $table->decimal('refund_amount', 10, 2);
                $table->string('reason');
                $table->text('customer_notes')->nullable();
                $table->enum('status', $statuses)->default($defaultStatus);
                $table->string('requested_by')->nullable();
                $table->text('admin_notes')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('cashfree_refund_id')->nullable()->unique();
                $table->string('failure_reason')->nullable();
                $table->timestamps();

                if ($hasRequestedAt) {
                    $table->timestamp('requested_at')->nullable();
                }

                if ($hasIsTest) {
                    $table->boolean('is_test')->default(false);
                }
            });

            $columns = [
                'id',
                'booking_id',
                'refund_amount',
                'reason',
                'customer_notes',
                'status',
                'requested_by',
                'admin_notes',
                'approved_by',
                'approved_at',
                'completed_at',
                'cashfree_refund_id',
                'failure_reason',
                'created_at',
                'updated_at',
            ];

            if ($hasRequestedAt) {
                $columns[] = 'requested_at';
            }

            if ($hasIsTest) {
                $columns[] = 'is_test';
            }

            $case = 'CASE status';
            foreach ($statusMap as $from => $to) {
                $case .= " WHEN '{$from}' THEN '{$to}'";
            }
            $case .= ' ELSE status END';

            DB::statement(
                'INSERT INTO '.$shadowTable.' ('.implode(', ', $columns).') '.
                'SELECT '.implode(', ', array_map(
                    fn (string $column): string => $column === 'status' ? $case : $column,
                    $columns
                )).' FROM refunds'
            );

            Schema::drop('refunds');
            Schema::rename($shadowTable, 'refunds');
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * The original enum migration did not copy columns added by later
     * migrations. Restore them after a rollback and reapply cycle.
     */
    private function ensureSupportingColumns(): void
    {
        if (! Schema::hasTable('refunds')) {
            return;
        }

        if (! Schema::hasColumn('refunds', 'requested_at')) {
            Schema::table('refunds', function (Blueprint $table): void {
                $table->timestamp('requested_at')->nullable()->after('requested_by');
            });
        }

        if (! Schema::hasColumn('refunds', 'is_test')) {
            Schema::table('refunds', function (Blueprint $table): void {
                $table->boolean('is_test')->default(false)->after('status');
            });
        }
    }

    /**
     * Add canonical indexes only after the old table has been dropped. SQLite
     * index names are database-global and cannot coexist with the old table's
     * identically named indexes.
     */
    private function ensureCurrentIndexes(): void
    {
        if (! Schema::hasTable('refunds')) {
            return;
        }

        Schema::table('refunds', function (Blueprint $table): void {
            $table->index('reason', 'refunds_reason_index');
            $table->index('status', 'refunds_status_index');
            $table->index(['booking_id', 'status'], 'refunds_booking_id_status_index');
            $table->index(['status', 'created_at'], 'refunds_status_created_at_index');

            if (Schema::hasColumn('refunds', 'requested_at')) {
                $table->index('requested_at', 'refunds_requested_at_index');
            }

            if (Schema::hasColumn('refunds', 'is_test')) {
                $table->index('is_test', 'refunds_is_test_index');
            }
        });
    }
};

<?php

namespace App\Console\Commands;

use App\Models\OperatorBooking;
use App\Services\AuditLogger;
use Illuminate\Console\Command;

/**
 * Detect operator assignments that have timed out (not accepted within deadline).
 * Flags timed-out assignments and alerts admins for reassignment.
 *
 * This command should be run periodically (e.g., every 15 minutes via cron).
 *
 * Schedule example (app/Console/Kernel.php):
 *     $schedule->command('operator:assignment-timeout')->everyFifteenMinutes();
 */
class OperatorAssignmentTimeoutCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'operator:assignment-timeout
        {--dry-run : Perform a dry run without updating the database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Detect operator assignments that have timed out and flag for reassignment';

    public function __construct(
        protected AuditLogger $audit
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $timedOut = OperatorBooking::where('status', 'pending')
            ->whereNotNull('assignment_deadline')
            ->where('assignment_deadline', '<', now())
            ->with(['booking', 'operator'])
            ->get();

        $count = $timedOut->count();

        if ($count === 0) {
            $this->info('No timed-out assignments found.');

            return self::SUCCESS;
        }

        $this->info("Found {$count} timed-out assignment(s).");

        if ($dryRun) {
            $this->warn('Dry run - no changes will be made.');
            foreach ($timedOut as $assignment) {
                $this->line("  - Booking: {$assignment->booking->tracking_code}, Operator: {$assignment->operator->name}, Deadline: {$assignment->assignment_deadline}");
            }

            return self::SUCCESS;
        }

        $flaggedCount = 0;

        foreach ($timedOut as $assignment) {
            try {
                $assignment->update([
                    'status' => 'timeout',
                    'operator_remarks' => trim((string) ($assignment->operator_remarks ?? ''))
                        ."\nAssignment timed out at ".now()->toDateTimeString(),
                ]);

                $this->audit->log(
                    'operator_assignment.timeout',
                    $assignment->booking,
                    "Operator assignment timed out for booking {$assignment->booking->tracking_code}.",
                    [
                        'booking_id' => $assignment->booking->id,
                        'operator_id' => $assignment->operator_id,
                        'operator_name' => $assignment->operator->name,
                        'deadline' => $assignment->assignment_deadline,
                    ]
                );

                $flaggedCount++;
                $this->line("  - Flagged: Booking {$assignment->booking->tracking_code}, Operator {$assignment->operator->name}");
            } catch (\Exception $e) {
                $this->error("  - Failed to flag {$assignment->booking->tracking_code}: {$e->getMessage()}");
            }
        }

        $this->info("Successfully flagged {$flaggedCount} assignment(s) as timed out.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Quotation;
use App\Services\AuditLogger;
use App\Services\QuotationTransitionService;
use Illuminate\Console\Command;

/**
 * Mark sent quotations as expired when their valid_until date has passed.
 *
 * This command should be run periodically (e.g., daily via cron) to ensure
 * quotations that have passed their validity period are marked as expired.
 *
 * Schedule example (app/Console/Kernel.php):
 *     $schedule->command('quotations:expire')->daily();
 */
class QuotationExpirationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quotations:expire
        {--dry-run : Perform a dry run without updating the database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark sent quotations as expired when their validity period has passed';

    public function __construct(
        protected QuotationTransitionService $transitionService,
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

        $expiredQuotations = Quotation::where('status', Quotation::STATUS_SENT)
            ->whereNotNull('valid_until')
            ->where('valid_until', '<', now()->toDateString())
            ->get();

        $count = $expiredQuotations->count();

        if ($count === 0) {
            $this->info('No quotations to expire.');

            return self::SUCCESS;
        }

        $this->info("Found {$count} quotation(s) to expire.");

        if ($dryRun) {
            $this->warn('Dry run - no changes will be made.');
            foreach ($expiredQuotations as $quotation) {
                $this->line("  - {$quotation->reference_number} (booking: {$quotation->booking->tracking_code}, valid until: {$quotation->valid_until})");
            }

            return self::SUCCESS;
        }

        $expiredCount = 0;

        foreach ($expiredQuotations as $quotation) {
            try {
                $this->transitionService->transition(
                    $quotation,
                    Quotation::STATUS_EXPIRED,
                    null, // system actor
                    'system',
                    'Quotation expired automatically due to validity period expiration.'
                );
                $expiredCount++;
                $this->line("  - Expired: {$quotation->reference_number} (booking: {$quotation->booking->tracking_code})");
            } catch (\Exception $e) {
                $this->error("  - Failed to expire {$quotation->reference_number}: {$e->getMessage()}");
            }
        }

        $this->info("Successfully expired {$expiredCount} quotation(s).");

        return self::SUCCESS;
    }
}

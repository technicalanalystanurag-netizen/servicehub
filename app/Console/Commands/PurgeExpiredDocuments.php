<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\DocumentDeletionService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PurgeExpiredDocuments extends Command
{
    protected $signature = 'documents:purge-expired 
                            {--days=30 : Retention period in days after completion}
                            {--dry-run : Show what would be deleted without actually deleting}
                            {--force : Skip confirmation prompt}';

    protected $description = 'Purge expired documents per Digital Shredder Protocol (retention after completion)';

    public function __construct(
        protected DocumentDeletionService $deletionService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $retentionDays = (int) $this->option('days');
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        $this->info('Digital Shredder Protocol - Document Purge Job');
        $this->info("Retention period: {$retentionDays} days after completion");
        $this->info('Mode: '.($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));

        // Find completed bookings older than retention period
        $cutoffDate = Carbon::now()->subDays($retentionDays);

        $bookings = Booking::where('status', 'completed')
            ->where('completed_at', '<', $cutoffDate)
            ->with('documents')
            ->get();

        if ($bookings->isEmpty()) {
            $this->info('No expired documents found.');

            return Command::SUCCESS;
        }

        $totalDocs = $bookings->sum(fn ($b) => $b->documents->count());
        $this->info("Found {$bookings->count()} completed bookings with {$totalDocs} documents older than {$retentionDays} days.");

        if (! $dryRun && ! $force) {
            if (! $this->confirm("Proceed with purging {$totalDocs} documents from {$bookings->count()} bookings?")) {
                $this->info('Cancelled.');

                return Command::SUCCESS;
            }
        }

        $purgedCount = 0;
        $failedCount = 0;
        $errors = [];

        $progressBar = $this->output->createProgressBar($totalDocs);
        $progressBar->start();

        foreach ($bookings as $booking) {
            foreach ($booking->documents as $document) {
                try {
                    if (! $dryRun) {
                        // Delete the encrypted file and keep the row as a
                        // tombstone with a durable audit entry, so the purge
                        // remains provable after the bytes are gone.
                        $this->deletionService->deleteBookingDocument(
                            $document,
                            null,
                            'retention_expired'
                        );
                    }

                    $purgedCount++;

                    Log::info('Document purged (Digital Shredder Protocol)', [
                        'booking_id' => $booking->id,
                        'tracking_code' => $booking->tracking_code,
                        'document_id' => $document->id,
                        'document_type' => $document->document_type,
                        'purged_at' => now()->toISOString(),
                        'retention_days' => $retentionDays,
                    ]);
                } catch (\Exception $e) {
                    $failedCount++;
                    $errors[] = "Booking {$booking->id}, Document {$document->id}: {$e->getMessage()}";
                    Log::error('Document purge failed', [
                        'booking_id' => $booking->id,
                        'document_id' => $document->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                $progressBar->advance();
            }
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->info('Purge completed.');
        $this->info("Purged: {$purgedCount} documents");

        if ($failedCount > 0) {
            $this->error("Failed: {$failedCount} documents");
            foreach ($errors as $error) {
                $this->error("  - {$error}");
            }
        }

        if ($dryRun) {
            $this->warn('This was a dry run. No actual changes were made. Run without --dry-run to execute.');
        }

        return $failedCount > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}

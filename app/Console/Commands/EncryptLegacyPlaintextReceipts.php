<?php

namespace App\Console\Commands;

use App\Services\AuditLogger;
use App\Services\DocumentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Encrypt historical receipt PDFs that are still stored as plaintext.
 *
 * Receipts written before encryption-at-rest existed live under
 * `storage/app/documents_encrypted/receipts/` with the raw `%PDF` magic
 * bytes. The read path can only migrate a receipt that is bound to a stored
 * `booking_documents` row, so an orphaned file is never reached and stays
 * plaintext on disk indefinitely. This sweep walks the receipts prefix and
 * encrypts every plaintext PDF it finds, whether or not a row exists, and
 * records a hash of the path for each file it touched.
 */
class EncryptLegacyPlaintextReceipts extends Command
{
    protected $signature = 'documents:encrypt-legacy-receipts
                            {--dry-run : List what would be encrypted without changing anything}';

    protected $description = 'Encrypt historical plaintext receipt PDFs that are still stored unencrypted';

    /**
     * The directory on the encrypted document disk that holds historical
     * receipts.
     */
    private const RECEIPT_PREFIX = 'receipts';

    public function __construct(
        protected DocumentService $documentService,
        protected AuditLogger $audit
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $paths = Storage::disk('documents_encrypted')->allFiles(self::RECEIPT_PREFIX);

        $encrypted = 0;
        $skipped = 0;

        foreach ($paths as $path) {
            $raw = Storage::disk('documents_encrypted')->get($path);

            // Only a plaintext PDF needs work; an encrypted file starts with
            // the ciphertext envelope, not the PDF magic bytes.
            if (! str_starts_with($raw, '%PDF')) {
                $skipped++;

                continue;
            }

            if ($dryRun) {
                $this->line("Would encrypt: {$path}");
                $encrypted++;

                continue;
            }

            if (! $this->documentService->encryptLegacyPlaintextFile($path)) {
                $this->error("Failed to encrypt: {$path}");

                return self::FAILURE;
            }

            $this->audit->logStrict(
                'document.encrypted',
                null,
                'Historical plaintext receipt encrypted at rest',
                [
                    'path_hash' => hash('sha256', $path),
                    'encrypted_at' => now()->toISOString(),
                ],
                null
            );

            $encrypted++;
        }

        if ($dryRun) {
            $this->info("Dry run: {$encrypted} plaintext receipt(s) would be encrypted, {$skipped} left untouched.");
        } else {
            $this->info("Encrypted {$encrypted} plaintext receipt(s); {$skipped} left untouched.");
        }

        return self::SUCCESS;
    }
}

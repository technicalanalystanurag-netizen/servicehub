<?php

namespace App\Services;

use App\Models\BookingDocument;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentService
{
    private const DISK = 'documents_encrypted';

    private const SIGNED_URL_TTL_MINUTES = 15;

    private const ENCRYPTION_KEY = 'document_encryption';

    /**
     * Prefix that identifies the persisted receipt-document class.
     *
     * Receipts written before encryption-at-rest existed live under this
     * prefix and may still hold plaintext PDF bytes. Only files that are
     * bound to a stored receipt document are eligible for migration.
     */
    private const RECEIPT_PREFIX = 'receipts/';

    private const RECEIPT_DOCUMENT_TYPE = 'receipt';

    private const PDF_MAGIC = '%PDF';

    /**
     * Store an uploaded file with encryption at rest.
     *
     * @param  UploadedFile  $file
     * @return array{path: string, original_name: string, mime_type: string, file_size: int, encrypted_path: string}
     */
    public function storeEncrypted($file, string $bookingId, string $documentType): array
    {
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getMimeType();
        $fileSize = $file->getSize();

        // Generate secure path: documents_encrypted/{bookingId}/{type}/{uuid}.enc
        $encryptedName = Str::uuid().'.enc';
        $relativePath = "{$bookingId}/{$documentType}/{$encryptedName}";

        // Read file content
        $content = file_get_contents($file->getRealPath());

        // Encrypt content using Laravel's Crypt (AES-256-CBC)
        $encryptedContent = Crypt::encryptString($content);

        // Store encrypted content
        $this->writeEncryptedFile($relativePath, $encryptedContent);

        return [
            'path' => $relativePath,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'encrypted_path' => $relativePath,
        ];
    }

    /**
     * Store generated content (for example an official receipt) with encryption at rest.
     *
     * The bytes are encrypted with the same Laravel Crypt contract used for
     * uploaded documents, so the signed download/stream flow can decrypt and
     * serve them without the raw file ever being a readable document.
     *
     * @return array{path: string, original_name: string, mime_type: string, file_size: int, encrypted_path: string}
     */
    public function storeEncryptedContent(
        string $content,
        string $relativeDirectory,
        string $originalName,
        string $mimeType = 'application/pdf'
    ): array {
        $relativePath = trim($relativeDirectory, '/').'/'.Str::uuid().'.enc';

        $this->writeEncryptedFile($relativePath, Crypt::encryptString($content));

        return [
            'path' => $relativePath,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => strlen($content),
            'encrypted_path' => $relativePath,
        ];
    }

    /**
     * Generate a signed URL for temporary document access.
     */
    public function getSignedUrl(string $encryptedPath, ?int $ttlMinutes = null): string
    {
        $ttl = $ttlMinutes ?? self::SIGNED_URL_TTL_MINUTES;

        return URL::temporarySignedRoute(
            'documents.download',
            Carbon::now()->addMinutes($ttl),
            ['encrypted_path' => $encryptedPath]
        );
    }

    /**
     * Determine whether the stored bytes are encrypted with the application key.
     */
    public function isEncryptedAtRest(string $encryptedPath): bool
    {
        if (! Storage::disk(self::DISK)->exists($encryptedPath)) {
            return false;
        }

        try {
            Crypt::decryptString(Storage::disk(self::DISK)->get($encryptedPath));

            return true;
        } catch (Exception) {
            return false;
        }
    }

    /**
     * Encrypt a historical plaintext receipt in place.
     *
     * Only receipts persisted under the receipts/ prefix and bound to a stored
     * receipt document are eligible, so arbitrary plaintext files stay
     * unreachable and are never rewritten.
     */
    public function migrateLegacyPlaintextReceipt(string $encryptedPath): bool
    {
        if (! Storage::disk(self::DISK)->exists($encryptedPath)) {
            return false;
        }

        $raw = Storage::disk(self::DISK)->get($encryptedPath);

        if (! $this->isLegacyPlaintextReceipt($encryptedPath, $raw)) {
            return false;
        }

        $this->encryptStoredContent($encryptedPath, $raw);

        return true;
    }

    /**
     * Encrypt a historical plaintext receipt that has no database binding.
     *
     * The read path can only migrate a receipt that is bound to a stored
     * receipt document, so an orphaned plaintext file is never reached and
     * would stay plaintext on disk forever. This sweeps the receipts prefix
     * and encrypts every plaintext PDF it finds, whether or not a row
     * exists.
     */
    public function encryptLegacyPlaintextFile(string $relativePath): bool
    {
        if (! str_starts_with($relativePath, self::RECEIPT_PREFIX)) {
            return false;
        }

        if (! Storage::disk(self::DISK)->exists($relativePath)) {
            return false;
        }

        $raw = Storage::disk(self::DISK)->get($relativePath);

        if (! str_starts_with($raw, self::PDF_MAGIC)) {
            return false;
        }

        $this->writeEncryptedFile($relativePath, Crypt::encryptString($raw));

        return true;
    }

    /**
     * Decrypt and stream a document for download.
     *
     * The decrypted bytes are streamed straight from memory. No plaintext copy
     * is ever written to the shared temporary directory, so a crashed or
     * interrupted download cannot leave a readable document on disk.
     *
     * @return StreamedResponse
     */
    public function downloadDecrypted(string $encryptedPath)
    {
        if (! Storage::disk(self::DISK)->exists($encryptedPath)) {
            abort(404, 'Document not found');
        }

        $decryptedContent = $this->resolveDecryptedContent($encryptedPath);

        $originalName = $this->extractOriginalName($encryptedPath);

        return response()->streamDownload(function () use ($decryptedContent): void {
            echo $decryptedContent;
        }, $originalName, [
            'Content-Type' => $this->guessMimeType($encryptedPath),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Get decrypted content as stream for inline viewing (PDF/images).
     *
     * @return Response
     */
    public function streamDecrypted(string $encryptedPath)
    {
        if (! Storage::disk(self::DISK)->exists($encryptedPath)) {
            abort(404, 'Document not found');
        }

        $decryptedContent = $this->resolveDecryptedContent($encryptedPath);

        $mimeType = $this->guessMimeType($encryptedPath);

        return response($decryptedContent, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Resolve the readable bytes for a stored document.
     *
     * Encrypted content is decrypted with the application key. A historical
     * plaintext receipt is served as-is and migrated to encrypted storage in
     * place, which keeps its signed URL valid.
     */
    protected function resolveDecryptedContent(string $encryptedPath): string
    {
        $raw = Storage::disk(self::DISK)->get($encryptedPath);

        try {
            return Crypt::decryptString($raw);
        } catch (Exception $e) {
            // Not encrypted with the current application key: this may be a
            // historical plaintext receipt, which is migrated on read.
            Log::warning('Document is not encrypted with the current key', [
                'path' => $encryptedPath,
                'error' => $e->getMessage(),
            ]);
        }

        if ($this->isLegacyPlaintextReceipt($encryptedPath, $raw)) {
            $this->encryptStoredContent($encryptedPath, $raw);

            return $raw;
        }

        Log::error('Document decryption failed', ['path' => $encryptedPath]);

        abort(500, 'Document decryption failed');
    }

    /**
     * Determine whether the stored bytes are a legacy plaintext receipt that
     * may be migrated.
     */
    protected function isLegacyPlaintextReceipt(string $encryptedPath, string $raw): bool
    {
        if (! str_starts_with($encryptedPath, self::RECEIPT_PREFIX)) {
            return false;
        }

        if (! str_starts_with($raw, self::PDF_MAGIC)) {
            return false;
        }

        return BookingDocument::query()
            ->where('file_path', $encryptedPath)
            ->where('document_type', self::RECEIPT_DOCUMENT_TYPE)
            ->exists();
    }

    /**
     * Replace the stored bytes with their encrypted equivalent.
     */
    protected function encryptStoredContent(string $encryptedPath, string $plaintext): void
    {
        $this->writeEncryptedFile($encryptedPath, Crypt::encryptString($plaintext));

        Log::info('Legacy plaintext receipt migrated to encrypted storage', [
            'path' => $encryptedPath,
        ]);
    }

    /**
     * Write encrypted bytes to the encrypted document disk.
     *
     * The filesystem driver reports a failed write by returning false. That
     * result must never be ignored, otherwise the caller would persist a
     * document row for bytes that were never stored.
     */
    protected function writeEncryptedFile(string $relativePath, string $encryptedContent): void
    {
        $disk = Storage::disk(self::DISK);

        $written = $disk->put($relativePath, $encryptedContent);

        if ($written === false || ! $disk->exists($relativePath)) {
            throw new RuntimeException(
                "The encrypted document could not be written to storage (path: {$relativePath})."
            );
        }
    }

    /**
     * Delete an encrypted document.
     */
    public function delete(string $encryptedPath): bool
    {
        return Storage::disk(self::DISK)->delete($encryptedPath);
    }

    /**
     * Check if encrypted document exists.
     */
    public function exists(string $encryptedPath): bool
    {
        return Storage::disk(self::DISK)->exists($encryptedPath);
    }

    /**
     * Get document metadata without decrypting.
     */
    public function getMetadata(string $encryptedPath): ?array
    {
        if (! Storage::disk(self::DISK)->exists($encryptedPath)) {
            return null;
        }

        $pathInfo = pathinfo($encryptedPath);
        $fileSize = Storage::disk(self::DISK)->size($encryptedPath);

        return [
            'encrypted_path' => $encryptedPath,
            'encrypted_name' => $pathInfo['basename'],
            'directory' => $pathInfo['dirname'] ?? '',
            'file_size' => $fileSize,
            'last_modified' => Storage::disk(self::DISK)->lastModified($encryptedPath),
        ];
    }

    /**
     * Extract the original filename for a stored document.
     *
     * The persisted document record is the authoritative source for the
     * original name; the encrypted path only carries an opaque identifier.
     */
    private function extractOriginalName(string $encryptedPath): string
    {
        $document = BookingDocument::query()
            ->where('file_path', $encryptedPath)
            ->first();

        if ($document?->original_name) {
            return $document->original_name;
        }

        $pathInfo = pathinfo($encryptedPath);
        $uuid = $pathInfo['filename']; // filename without .enc

        return "document-{$uuid}";
    }

    /**
     * Resolve the MIME type for a stored document.
     *
     * The persisted document record is authoritative; encrypted paths carry
     * no usable extension, so an unknown document falls back to a safe
     * generic binary type.
     */
    private function guessMimeType(string $encryptedPath): string
    {
        $document = BookingDocument::query()
            ->where('file_path', $encryptedPath)
            ->first();

        if ($document?->mime_type) {
            return $document->mime_type;
        }

        $extension = strtolower(pathinfo($encryptedPath, PATHINFO_EXTENSION));

        if ($extension === 'pdf') {
            return 'application/pdf';
        }

        return 'application/octet-stream';
    }

    /**
     * Generate a secure document access token for API consumers.
     */
    public function generateAccessToken(string $encryptedPath, int $ttlMinutes = 60): string
    {
        $payload = [
            'path' => $encryptedPath,
            'exp' => now()->addMinutes($ttlMinutes)->timestamp,
            'iat' => now()->timestamp,
            'jti' => Str::uuid()->toString(),
        ];

        return Crypt::encryptString(json_encode($payload));
    }

    /**
     * Validate and consume an access token.
     *
     * @return string|null Encrypted path if valid, null if invalid/expired
     */
    public function validateAccessToken(string $token): ?string
    {
        try {
            $decrypted = Crypt::decryptString($token);
            $payload = json_decode($decrypted, true);

            if (! isset($payload['path'], $payload['exp'], $payload['iat'])) {
                return null;
            }

            if ($payload['exp'] < now()->timestamp) {
                return null; // Expired
            }

            if (! Storage::disk(self::DISK)->exists($payload['path'])) {
                return null; // File no longer exists
            }

            return $payload['path'];
        } catch (Exception) {
            return null;
        }
    }
}

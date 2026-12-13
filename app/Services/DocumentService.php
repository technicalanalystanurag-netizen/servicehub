<?php

namespace App\Services;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentService
{
    private const DISK = 'documents_encrypted';

    private const SIGNED_URL_TTL_MINUTES = 15;

    private const ENCRYPTION_KEY = 'document_encryption';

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
        Storage::disk(self::DISK)->put($relativePath, $encryptedContent);

        return [
            'path' => $relativePath,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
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
     * Decrypt and stream a document for download.
     *
     * @return BinaryFileResponse
     */
    public function downloadDecrypted(string $encryptedPath)
    {
        if (! Storage::disk(self::DISK)->exists($encryptedPath)) {
            abort(404, 'Document not found');
        }

        $encryptedContent = Storage::disk(self::DISK)->get($encryptedPath);

        try {
            $decryptedContent = Crypt::decryptString($encryptedContent);
        } catch (Exception $e) {
            \Log::error('Document decryption failed', ['path' => $encryptedPath, 'error' => $e->getMessage()]);
            abort(500, 'Document decryption failed');
        }

        // Create temporary file for download
        $tempPath = sys_get_temp_dir().'/'.Str::uuid().'.tmp';
        file_put_contents($tempPath, $decryptedContent);

        $originalName = $this->extractOriginalName($encryptedPath);

        return response()->download($tempPath, $originalName)->deleteFileAfterSend(true);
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

        $encryptedContent = Storage::disk(self::DISK)->get($encryptedPath);

        try {
            $decryptedContent = Crypt::decryptString($encryptedContent);
        } catch (Exception $e) {
            \Log::error('Document decryption failed', ['path' => $encryptedPath, 'error' => $e->getMessage()]);
            abort(500, 'Document decryption failed');
        }

        $mimeType = $this->guessMimeType($encryptedPath);

        return response($decryptedContent, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
     * Extract original filename from encrypted path structure.
     * Path format: {bookingId}/{type}/{uuid}.enc
     * We store original name in a separate metadata file or infer from booking document record.
     */
    private function extractOriginalName(string $encryptedPath): string
    {
        $pathInfo = pathinfo($encryptedPath);
        $uuid = $pathInfo['filename']; // filename without .enc

        return "document-{$uuid}";
    }

    /**
     * Guess MIME type from encrypted path or fallback.
     */
    private function guessMimeType(string $encryptedPath): string
    {
        $extension = strtolower(pathinfo($encryptedPath, PATHINFO_EXTENSION));

        // Since files are stored as .enc, we need to check metadata
        // For now, default to application/octet-stream
        // In production, you'd store MIME type in a metadata file or database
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

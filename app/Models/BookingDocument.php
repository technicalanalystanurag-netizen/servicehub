<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;

class BookingDocument extends Model
{
    use HasFactory, SoftDeletes;

    private const SIGNED_URL_TTL_MINUTES = 15;

    protected $fillable = [
        'booking_id',
        'document_type',
        'document_label',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'is_verified',
        'verification_note',
        'is_test',
        'deleted_at',
        'deleted_by_type',
        'deleted_by_id',
        'deletion_reason',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'file_size' => 'integer',
        'is_test' => 'boolean',
        'deleted_at' => 'datetime',
        'deleted_by_id' => 'integer',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function url(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if ($this->usesEncryptedStorage()) {
            return $this->signedUrl('documents.download');
        }

        // Legacy public storage documents
        return asset('storage/'.$this->file_path);
    }

    /**
     * Get a signed URL for inline streaming (PDF preview, images).
     */
    public function streamUrl(int $ttlMinutes = 15): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if ($this->usesEncryptedStorage()) {
            return $this->signedUrl('documents.stream', $ttlMinutes);
        }

        return asset('storage/'.$this->file_path);
    }

    /**
     * Determine whether the document must be served through the signed,
     * authorized document route.
     *
     * Receipts are always served through that route so a stored receipt can
     * never fall back to a publicly reachable asset URL.
     */
    private function usesEncryptedStorage(): bool
    {
        if ($this->document_type === 'receipt') {
            return true;
        }

        return str_starts_with($this->file_path, 'booking_documents') ||
            str_starts_with($this->file_path, 'receipts/') ||
            str_contains($this->file_path, '.enc');
    }

    private function signedUrl(string $route, int $ttlMinutes = self::SIGNED_URL_TTL_MINUTES): string
    {
        return URL::temporarySignedRoute(
            $route,
            now()->addMinutes($ttlMinutes),
            ['encrypted_path' => $this->file_path]
        );
    }

    public function scopeByType($query, $type)
    {
        return $query->where('document_type', $type);
    }
}

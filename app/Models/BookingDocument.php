<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingDocument extends Model
{
    use HasFactory;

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
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'file_size' => 'integer',
        'is_test' => 'boolean',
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

        // Check if it's an encrypted path (stored in documents_encrypted disk)
        if (str_starts_with($this->file_path, 'booking_documents') ||
            str_contains($this->file_path, '.enc')) {
            // Generate signed URL for encrypted documents
            return route('documents.download', ['encrypted_path' => $this->file_path], false);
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

        if (str_starts_with($this->file_path, 'booking_documents') ||
            str_contains($this->file_path, '.enc')) {
            return route('documents.stream', ['encrypted_path' => $this->file_path], false);
        }

        return asset('storage/'.$this->file_path);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('document_type', $type);
    }
}

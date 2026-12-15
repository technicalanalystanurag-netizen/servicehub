<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;

class DocumentReplacement extends Model
{
    use HasFactory, SoftDeletes;

    private const SIGNED_URL_TTL_MINUTES = 15;

    protected $fillable = [
        'booking_id',
        'original_document_id',
        'submitted_by_user_id',
        'encrypted_path',
        'original_name',
        'mime_type',
        'file_size',
        'status',
        'citizen_notes',
        'operator_notes',
        'reviewed_by_operator_id',
        'reviewed_at',
        'committed_at',
        'deleted_at',
        'deleted_by_type',
        'deleted_by_id',
        'deletion_reason',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'reviewed_at' => 'datetime',
        'committed_at' => 'datetime',
        'deleted_at' => 'datetime',
        'deleted_by_id' => 'integer',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function originalDocument(): BelongsTo
    {
        return $this->belongsTo(BookingDocument::class, 'original_document_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(Operator::class, 'reviewed_by_operator_id');
    }

    public function scopeStaged($query)
    {
        return $query->where('status', 'staged');
    }

    public function scopeUnderReview($query)
    {
        return $query->where('status', 'under_review');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePendingReview($query)
    {
        return $query->whereIn('status', ['staged', 'under_review']);
    }

    public function getDownloadUrlAttribute(): ?string
    {
        if (! $this->encrypted_path) {
            return null;
        }

        return $this->signedUrl('documents.download');
    }

    public function getStreamUrlAttribute(): ?string
    {
        if (! $this->encrypted_path) {
            return null;
        }

        return $this->signedUrl('documents.stream');
    }

    private function signedUrl(string $route, int $ttlMinutes = self::SIGNED_URL_TTL_MINUTES): string
    {
        return URL::temporarySignedRoute(
            $route,
            now()->addMinutes($ttlMinutes),
            ['encrypted_path' => $this->encrypted_path]
        );
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['staged', 'under_review']);
    }

    public function isFinalized(): bool
    {
        return in_array($this->status, ['approved', 'rejected', 'committed']);
    }
}

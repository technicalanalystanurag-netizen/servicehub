<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_type',
        'actor_id',
        'actor_name',
        'action',
        'subject_type',
        'subject_id',
        'booking_id',
        'description',
        'meta',
        'ip_address',
        'created_at',
        'is_test',
    ];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
        'is_test' => 'boolean',
    ];

    /**
     * Audit records are append-only: updates and deletes are rejected at model level.
     */
    protected static function booted(): void
    {
        static::updating(static fn (): bool => false);
        static::deleting(static fn (): bool => false);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}

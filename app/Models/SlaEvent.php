<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'event_type',
        'stage',
        'occurred_at',
        'due_at',
        'is_breached',
        'breached_at',
        'duration_minutes',
        'sla_minutes',
        'notes',
    ];

    protected $casts = [
        'is_breached' => 'boolean',
        'occurred_at' => 'datetime',
        'due_at' => 'datetime',
        'breached_at' => 'datetime',
        'duration_minutes' => 'integer',
        'sla_minutes' => 'integer',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Check if this SLA event is overdue (not yet breached but past due date).
     */
    public function isOverdue(): bool
    {
        return ! $this->is_breached
            && $this->due_at
            && now()->gt($this->due_at);
    }

    /**
     * Get the breach duration in minutes (how long past the deadline).
     */
    public function getBreachDurationMinutes(): ?int
    {
        if (! $this->is_breached || ! $this->due_at || ! $this->occurred_at) {
            return null;
        }

        return (int) $this->due_at->diffInMinutes($this->occurred_at);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperatorBooking extends Model
{
    use HasFactory;

    /**
     * Assignment states in which the operator is still working the booking.
     *
     * A closed assignment (rejected, completed) must not keep granting
     * access to the booking's identity documents and receipts.
     */
    public const LIVE_STATUSES = [
        'pending',
        'accepted',
        'in_progress',
        'needs_info',
    ];

    protected $fillable = [
        'booking_id',
        'operator_id',
        'status',
        'operator_remarks',
        'accepted_at',
        'completed_at',
        'assignment_deadline',
        'timeout_minutes',
        'is_test',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'completed_at' => 'datetime',
        'assignment_deadline' => 'datetime',
        'timeout_minutes' => 'integer',
        'is_test' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /**
     * Limit the query to assignments that are still live.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeLive($query)
    {
        return $query->whereIn('status', self::LIVE_STATUSES);
    }

    /**
     * Check if the assignment has timed out (not accepted within deadline).
     */
    public function isTimedOut(): bool
    {
        if (! $this->assignment_deadline) {
            return false;
        }

        return $this->status === 'pending' && now()->gt($this->assignment_deadline);
    }

    /**
     * Check if the assignment is nearing deadline (within 30 minutes).
     */
    public function isApproachingDeadline(): bool
    {
        if (! $this->assignment_deadline) {
            return false;
        }

        return $this->status === 'pending'
            && now()->gt($this->assignment_deadline->subMinutes(30))
            && now()->lte($this->assignment_deadline);
    }

    /**
     * Get remaining time until deadline in minutes.
     */
    public function getRemainingMinutes(): ?int
    {
        if (! $this->assignment_deadline) {
            return null;
        }

        if (now()->gt($this->assignment_deadline)) {
            return 0;
        }

        return (int) now()->diffInMinutes($this->assignment_deadline);
    }
}

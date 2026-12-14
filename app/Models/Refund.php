<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'refund_amount',
        'reason',
        'customer_notes',
        'status',
        'requested_by',
        'requested_at',
        'admin_notes',
        'approved_by',
        'approved_at',
        'completed_at',
        'cashfree_refund_id',
        'failure_reason',
        'is_test',
    ];

    protected $casts = [
        'refund_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'completed_at' => 'datetime',
        'requested_at' => 'datetime',
        'is_test' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'requested');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'refunded');
    }

    public function scopePendingOrApproved($query)
    {
        return $query->whereIn('status', ['requested', 'approved', 'processing']);
    }
}

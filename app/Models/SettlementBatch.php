<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SettlementBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_number',
        'operator_id',
        'approved_by',
        'processed_by',
        'gross_service_revenue',
        'operator_payable',
        'company_share',
        'tax_liability',
        'gateway_fees',
        'net_collection',
        'status',
        'notes',
        'reversal_reason',
        'approved_at',
        'processed_at',
    ];

    protected $casts = [
        'gross_service_revenue' => 'decimal:2',
        'operator_payable' => 'decimal:2',
        'company_share' => 'decimal:2',
        'tax_liability' => 'decimal:2',
        'gateway_fees' => 'decimal:2',
        'net_collection' => 'decimal:2',
        'approved_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REVERSED = 'reversed';

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SettlementItem::class);
    }

    public function scopePendingReview($query)
    {
        return $query->where('status', self::STATUS_PENDING_REVIEW);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function generateReference(): string
    {
        return 'SET-'.date('Ymd').'-'.Str::upper(Str::random(6));
    }

    public function canBeApproved(): bool
    {
        return $this->status === self::STATUS_PENDING_REVIEW;
    }

    public function canBeMarkedPaid(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}

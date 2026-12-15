<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PaymentTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'quotation_id',
        'customer_id',
        'gateway_order_id',
        'gateway_payment_id',
        'gateway_reference',
        'amount',
        'currency',
        'status',
        'gateway_response',
        'webhook_signature',
        'webhook_received_at',
        'confirmed_at',
        'confirmed_by',
        'manual_verification_evidence',
        'idempotency_key',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'webhook_received_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUNDED = 'refunded';

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeSuccess($query)
    {
        return $query->where('status', self::STATUS_SUCCESS);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function scopeConfirmed($query)
    {
        return $query->whereNotNull('confirmed_at');
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    public function generateIdempotencyKey(): string
    {
        return 'pay-'.Str::uuid()->toString();
    }
}

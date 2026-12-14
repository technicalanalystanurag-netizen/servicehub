<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettlementItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'settlement_batch_id',
        'booking_id',
        'operator_id',
        'cafe_service_charge',
        'operator_earning',
        'company_share',
        'commission_basis',
        'commission_value',
    ];

    protected $casts = [
        'cafe_service_charge' => 'decimal:2',
        'operator_earning' => 'decimal:2',
        'company_share' => 'decimal:2',
        'commission_value' => 'decimal:2',
    ];

    public function settlementBatch(): BelongsTo
    {
        return $this->belongsTo(SettlementBatch::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}

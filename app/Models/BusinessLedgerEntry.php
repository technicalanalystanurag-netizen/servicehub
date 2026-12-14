<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessLedgerEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'entry_type',
        'booking_id',
        'quotation_id',
        'settlement_batch_id',
        'operator_id',
        'customer_id',
        'amount',
        'currency',
        'direction',
        'description',
        'reference',
        'recorded_at',
        'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'recorded_at' => 'datetime',
    ];

    public const TYPE_CUSTOMER_PAYMENT = 'customer_payment';
    public const TYPE_GOV_FEE_COLLECTED = 'govt_fee_collected';
    public const TYPE_CAFE_REVENUE = 'cafe_revenue';
    public const TYPE_OPERATOR_PAYABLE = 'operator_payable';
    public const TYPE_COMPANY_SHARE = 'company_share';
    public const TYPE_TAX_LIABILITY = 'tax_liability';
    public const TYPE_GATEWAY_FEE = 'gateway_fee';
    public const TYPE_SETTLEMENT_PAID = 'settlement_paid';
    public const TYPE_REVERSAL = 'reversal';

    public const DIRECTION_DEBIT = 'debit';
    public const DIRECTION_CREDIT = 'credit';

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function settlementBatch(): BelongsTo
    {
        return $this->belongsTo(SettlementBatch::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

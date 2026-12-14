<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_id',
        'label',
        'type',
        'amount',
        'note',
        'is_revenue',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_revenue' => 'boolean',
    ];

    public const TYPE_GOV_FEE = 'govt_fee';
    public const TYPE_CAFE_CHARGE = 'cafe_charge';
    public const TYPE_ADDITIONAL = 'additional';
    public const TYPE_TAX = 'tax';
    public const TYPE_DISCOUNT = 'discount';

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function scopeGovtFee($query)
    {
        return $query->where('type', self::TYPE_GOV_FEE);
    }

    public function scopeCafeCharge($query)
    {
        return $query->where('type', self::TYPE_CAFE_CHARGE);
    }

    public function scopeRevenue($query)
    {
        return $query->where('is_revenue', true);
    }

    public function scopeNonRevenue($query)
    {
        return $query->where('is_revenue', false);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Quotation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_number',
        'booking_id',
        'customer_id',
        'service_id',
        'service_description',
        'processing_notes',
        'terms',
        'government_fee',
        'cafe_service_charge',
        'additional_charges',
        'tax_amount',
        'discount_amount',
        'total_payable',
        'currency',
        'valid_until',
        'status',
        'sent_at',
        'accepted_at',
        'declined_at',
        'expired_at',
        'created_by',
        'revised_from',
        'version',
        'accepted_by_ip',
    ];

    protected $casts = [
        'government_fee' => 'decimal:2',
        'cafe_service_charge' => 'decimal:2',
        'additional_charges' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'valid_until' => 'date',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
        'declined_at' => 'datetime',
        'expired_at' => 'datetime',
        'version' => 'integer',
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SENT = 'sent';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REVISED = 'revised';

    public const STATUS_NOT_REQUIRED = 'not_required';

    public const TYPE_GOV_FEE = 'govt_fee';

    public const TYPE_CAFE_CHARGE = 'cafe_charge';

    public const TYPE_ADDITIONAL = 'additional';

    public const TYPE_TAX = 'tax';

    public const TYPE_DISCOUNT = 'discount';

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'revised_from');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Quotation::class, 'revised_from', 'id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('type');
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function scopeSent($query)
    {
        return $query->where('status', self::STATUS_SENT);
    }

    public function scopeAccepted($query)
    {
        return $query->where('status', self::STATUS_ACCEPTED);
    }

    public function scopeDeclined($query)
    {
        return $query->where('status', self::STATUS_DECLINED);
    }

    public function scopeExpired($query)
    {
        return $query->where('status', self::STATUS_EXPIRED);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_SENT, self::STATUS_ACCEPTED]);
    }

    public function scopeForBooking($query, int $bookingId)
    {
        return $query->where('booking_id', $bookingId)->orderByDesc('version');
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function isDeclined(): bool
    {
        return $this->status === self::STATUS_DECLINED;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED || ($this->valid_until && $this->valid_until->isPast());
    }

    public function isNotRequired(): bool
    {
        return $this->status === self::STATUS_NOT_REQUIRED;
    }

    public function requiresCustomerAcceptance(): bool
    {
        return in_array($this->status, [self::STATUS_SENT, self::STATUS_DRAFT], true)
            && ! $this->isExpired();
    }

    public function markAsNotRequired(?string $note = null): void
    {
        $this->update([
            'status' => self::STATUS_NOT_REQUIRED,
        ]);

        // Note: booking status sync handled by QuotationTransitionService
    }

    public function markAsExpired(): void
    {
        if ($this->status === self::STATUS_SENT && ! $this->isExpired()) {
            $this->update([
                'status' => self::STATUS_EXPIRED,
                'expired_at' => now(),
            ]);
        }
    }

    /**
     * Get the pricing breakdown as an array for display/API.
     */
    public function getPricingBreakdown(): array
    {
        return [
            'reference_number' => $this->reference_number,
            'government_fee' => (float) $this->government_fee,
            'cafe_service_charge' => (float) $this->cafe_service_charge,
            'additional_charges' => (float) $this->additional_charges,
            'tax_amount' => (float) $this->tax_amount,
            'discount_amount' => (float) $this->discount_amount,
            'total_payable' => (float) $this->total_payable,
            'currency' => $this->currency,
            'status' => $this->status,
            'valid_until' => $this->valid_until?->format('Y-m-d'),
            'is_government_fee_revenue' => false,
        ];
    }

    public function canBeAccepted(): bool
    {
        return $this->status === self::STATUS_SENT && ! $this->isExpired();
    }

    public function generateReference(): string
    {
        return 'Q-'.date('Ymd').'-'.Str::upper(Str::random(6));
    }

    /**
     * Government fee must never become Digital Cafe revenue. Marked via is_revenue=false on items.
     */
    public function governmentFeeIsRevenue(): bool
    {
        return false;
    }

    public function totalComponents(): array
    {
        return [
            'government_fee' => (float) $this->government_fee,
            'cafe_service_charge' => (float) $this->cafe_service_charge,
            'additional_charges' => (float) $this->additional_charges,
            'tax_amount' => (float) $this->tax_amount,
            'discount_amount' => (float) $this->discount_amount,
            'total_payable' => (float) $this->total_payable,
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

class Service extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'name',
        'hindi_name',
        'slug',
        'category_id',
        'provider_id',
        'short_description',
        'description',
        'document_checklist',
        'price',
        'cafe_service_charge',
        'cafe_charge_approved_at',
        'cafe_charge_approved_by',
        'government_fee',
        'government_fee_note',
        'government_fee_source_url',
        'government_fee_verified_at',
        'eligibility',
        'official_application_url',
        'processing_notes',
        'tax_treatment_note',
        'tax_amount',
        'tax_source_url',
        'tax_verified_at',
        'request_mode',
        'public_approved_at',
        'public_approved_by',
        'verification_status',
        'research_source_url',
        'research_verified_at',
        'is_featured',
        'is_active',
        'duration',
        'is_test',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cafe_service_charge' => 'decimal:2',
        'government_fee' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'cafe_charge_approved_at' => 'datetime',
        'government_fee_verified_at' => 'datetime',
        'tax_verified_at' => 'datetime',
        'research_verified_at' => 'datetime',
        'public_approved_at' => 'datetime',
        'cafe_charge_approved_by' => 'integer',
        'public_approved_by' => 'integer',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'is_test' => 'boolean',
    ];

    public function hasApprovedCafeCharge(): bool
    {
        return $this->cafe_service_charge !== null && $this->cafe_charge_approved_at !== null;
    }

    public function hasVerifiedGovernmentFee(): bool
    {
        return $this->government_fee !== null
            && $this->government_fee_source_url !== null
            && $this->government_fee_verified_at !== null;
    }

    public function hasVerifiedTaxAmount(): bool
    {
        return $this->tax_amount !== null
            && $this->tax_source_url !== null
            && $this->tax_verified_at !== null;
    }

    public function totalPayable(): ?float
    {
        if (! $this->hasApprovedCafeCharge() || ! $this->hasVerifiedGovernmentFee() || ! $this->hasVerifiedTaxAmount()) {
            return null;
        }

        return round(
            (float) $this->government_fee + (float) $this->cafe_service_charge + (float) $this->tax_amount,
            2
        );
    }

    public function isPubliclyAvailable(): bool
    {
        if (! $this->is_active || $this->public_approved_at === null || $this->verification_status !== 'verified') {
            return false;
        }

        $category = $this->relationLoaded('category')
            ? $this->getRelation('category')
            : $this->category()->first();

        return (bool) $category?->is_active;
    }

    public function requiresManualQuote(): bool
    {
        return $this->request_mode === 'manual_quote';
    }

    public function publicationStatusLabel(): string
    {
        if (! $this->is_active) {
            return 'Inactive';
        }

        if ($this->verification_status !== 'verified') {
            return 'Requires verification';
        }

        if ($this->public_approved_at === null) {
            return 'Pending admin approval';
        }

        return $this->isPubliclyAvailable() ? 'Publicly approved' : 'Category disabled';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function publicApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'public_approved_by');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function scopeFeatured($query)
    {
        return $query->active()->where('is_featured', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->whereNotNull('public_approved_at')
            ->where('verification_status', 'verified')
            ->whereHas('category', fn ($category) => $category->where('is_active', true));
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ServiceImage::class)->orderBy('sort_order');
    }

    public function coverImage(): ?ServiceImage
    {
        return $this->images->first();
    }

    public function coverImageUrl(?string $fallback = null): string
    {
        if ($image = $this->coverImage()) {
            return $image->url();
        }

        $mapped = config('images.services.'.$this->slug.'.image');
        if ($mapped) {
            return $mapped;
        }

        $category = $this->relationLoaded('category') ? $this->getRelation('category') : null;
        if ($category && $categoryImage = config('images.category_fallbacks.'.$category->slug)) {
            return $categoryImage;
        }

        return $fallback ?: config('images.fallback', asset('images/hero/service-professionals.jpg'));
    }

    public function coverImageAlt(): string
    {
        if ($alt = config('images.services.'.$this->slug.'.alt')) {
            return $alt;
        }

        $category = $this->relationLoaded('category') ? $this->getRelation('category') : null;

        return $category
            ? 'Original illustration for '.$category->name.' services'
            : 'Original service illustration';
    }

    public function getShortDescriptionAttribute(?string $value): string
    {
        return $value ?: str($this->description)->limit(180)->toString();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'hindi_name' => $this->hindi_name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'price' => $this->price,
            'category_id' => $this->category_id,
            'category_name' => $this->category?->name,
            'is_featured' => $this->is_featured,
            'is_active' => $this->is_active,
            'duration' => $this->duration,
            'request_mode' => $this->request_mode,
        ];
    }

    /**
     * Get the name of the index associated with the model.
     */
    public function searchableAs(): string
    {
        return 'services';
    }

    /**
     * Determine if the model should be searchable.
     */
    public function shouldBeSearchable(): bool
    {
        return $this->is_active && ! $this->is_test && $this->public_approved_at !== null;
    }
}

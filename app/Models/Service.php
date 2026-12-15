<?php

namespace App\Models;

use App\Services\PricingCalculationService;
use App\Services\PricingCalculatorService;
use App\Services\TaxCalculationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;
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
        'pricing_type',
        'tax_jurisdiction',
        'tax_treatment_type',
        'tax_rate',
        'tax_effective_date',
        'discount_eligible',
        'operator_earning_rule',
        'operator_earning_value',
        'refund_policy',
        'sla_hours',
        'response_deadline_hours',
        'processing_deadline_hours',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cafe_service_charge' => 'decimal:2',
        'government_fee' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'operator_earning_value' => 'decimal:2',
        'cafe_charge_approved_at' => 'datetime',
        'government_fee_verified_at' => 'datetime',
        'tax_verified_at' => 'datetime',
        'tax_effective_date' => 'date',
        'research_verified_at' => 'datetime',
        'public_approved_at' => 'datetime',
        'cafe_charge_approved_by' => 'integer',
        'public_approved_by' => 'integer',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'is_test' => 'boolean',
        'discount_eligible' => 'boolean',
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

    /**
     * The approved fixed catalogue price for this service.
     *
     * Manual-quote services never expose a fixed checkout price: their price
     * is set by an admin quotation, not by the catalogue.
     */
    public function totalPayable(): ?float
    {
        if ($this->requiresManualQuote()) {
            return null;
        }

        if (! $this->hasApprovedCafeCharge() || ! $this->hasVerifiedGovernmentFee() || ! $this->hasVerifiedTaxAmount()) {
            return null;
        }

        return app(PricingCalculatorService::class)->calculateComponents(
            (float) $this->government_fee,
            (float) $this->cafe_service_charge,
            0.0,
            (float) $this->tax_amount,
            0.0,
            (string) ($this->tax_treatment_type ?? TaxCalculationService::TREATMENT_NOT_APPLICABLE)
        )['total_payable'];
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
        return $this->request_mode === 'manual_quote' || $this->pricing_type === 'manual_quote';
    }

    /**
     * Whether the persisted pricing mode and request mode describe one coherent
     * pricing mode. A fixed-price service cannot also require a manual quote.
     */
    public function hasConflictingPricingModes(): bool
    {
        return $this->getPricingType() === 'fixed' && $this->request_mode === 'manual_quote';
    }

    /**
     * Why this service cannot be published in the public catalogue, if anything.
     */
    public function catalogueSkipReason(): ?string
    {
        if ($this->hasConflictingPricingModes()) {
            return 'Conflicting pricing mode: a fixed-price service cannot require a manual quote.';
        }

        return null;
    }

    /**
     * Parse the published document checklist into ordered upload slots.
     *
     * The checklist is stored as a newline separated string and may be
     * numbered ("1. Aadhaar Card"). The numbering is stripped so the label
     * reads naturally next to its upload input, and an empty checklist still
     * yields one generic slot so the apply form always has a place to attach
     * a document.
     *
     * @return array<int, array{key: int, label: string}>
     */
    public function documentChecklistItems(): array
    {
        $items = [];

        foreach (preg_split('/\R/u', (string) ($this->document_checklist ?? '')) ?: [] as $line) {
            $label = trim((string) preg_replace('/^\s*\d+[\.\)]\s*/u', '', $line));

            if ($label === '') {
                continue;
            }

            $items[] = ['key' => count($items), 'label' => $label];
        }

        if ($items === []) {
            $items[] = ['key' => 0, 'label' => 'Supporting Document'];
        }

        return $items;
    }

    /**
     * Get the pricing type: 'fixed' or 'manual_quote'.
     */
    public function getPricingType(): string
    {
        return $this->pricing_type ?? 'fixed';
    }

    /**
     * Check if this service uses fixed pricing (no quotation required).
     *
     * A service that requires a manual quote never has a fixed price, even if
     * a legacy row still carries a fixed pricing type.
     */
    public function isFixedPrice(): bool
    {
        return $this->pricing_type === 'fixed' && ! $this->requiresManualQuote();
    }

    /**
     * Get tax calculation description for display.
     */
    public function getTaxDescription(): string
    {
        $taxService = app(TaxCalculationService::class);

        return $taxService->getTaxDescription($this);
    }

    /**
     * Calculate the complete pricing breakdown.
     */
    public function calculatePricing(
        ?float $cafeServiceCharge = null,
        ?float $additionalCharges = null,
        ?float $discount = null
    ): array {
        if ($discount !== null && $discount > 0 && ! $this->allowsDiscount()) {
            throw new InvalidArgumentException('This service is not eligible for a discount.');
        }

        $pricingService = app(PricingCalculationService::class);

        return $pricingService->calculatePricing($this, $cafeServiceCharge, $additionalCharges, $discount);
    }

    /**
     * Calculate operator earning for this service.
     */
    public function calculateOperatorEarning(float $cafeServiceCharge): array
    {
        $pricingService = app(PricingCalculationService::class);

        return $pricingService->calculateOperatorEarning($this, $cafeServiceCharge);
    }

    /**
     * Get admin pricing summary for display in forms.
     */
    public function getAdminPricingSummary(): array
    {
        $pricingService = app(PricingCalculationService::class);

        return $pricingService->getAdminPricingSummary($this);
    }

    /**
     * Check if the service has complete pricing configuration.
     */
    public function hasCompletePricing(): bool
    {
        if ($this->pricing_type === 'manual_quote') {
            return true; // Manual quote services don't need pre-configured pricing
        }

        return $this->hasApprovedCafeCharge()
            && app(TaxCalculationService::class)->isTaxComplete($this);
    }

    /**
     * Check if this service allows discounts.
     */
    public function allowsDiscount(): bool
    {
        return (bool) $this->discount_eligible;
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

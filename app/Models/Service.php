<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'provider_id',
        'description',
        'price',
        'duration',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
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
        return $this->coverImage()?->url() ?? ($fallback ?: asset('images/hero/service-professionals.jpg'));
    }
}

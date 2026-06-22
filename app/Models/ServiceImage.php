<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceImage extends Model
{
    protected $fillable = [
        'service_id',
        'image_path',
        'sort_order',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function url(): string
    {
        return $this->isPublicImage()
            ? asset($this->image_path)
            : asset('storage/'.$this->image_path);
    }

    public function isPublicImage(): bool
    {
        return str_starts_with($this->image_path, 'images/');
    }
}

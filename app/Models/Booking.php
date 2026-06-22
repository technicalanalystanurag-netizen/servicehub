<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'service_id',
        'provider_id',
        'booking_date',
        'booking_time',
        'notes',
        'status',
        'receipt_path',
        'payment_status',
        'payment_reviewed_at',
        'payment_review_note',
        'provider_note',
        'proof_image',
        'proof_status',
        'proof_review_note',
        'proof_submitted_at',
        'proof_reviewed_at',
        'provider_responded_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'payment_reviewed_at' => 'datetime',
            'provider_responded_at' => 'datetime',
            'proof_submitted_at' => 'datetime',
            'proof_reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function proofImageUrl(): ?string
    {
        return $this->proof_image ? asset('storage/'.$this->proof_image) : null;
    }
}

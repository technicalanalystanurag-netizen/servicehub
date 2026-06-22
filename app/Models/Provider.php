<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class Provider extends Authenticatable
{
    use HasFactory, Notifiable;

    public const STATUSES = ['available', 'busy', 'inactive'];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'specialization',
        'description',
        'profile_image',
        'status',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function profileImageUrl(): string
    {
        return $this->profile_image
            ? asset('storage/'.$this->profile_image)
            : asset('images/default-avatar.png');
    }
}

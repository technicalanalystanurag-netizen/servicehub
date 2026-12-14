<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class Operator extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'whatsapp_number',
        'specialization',
        'service_area',
        'skills',
        'password',
        'avatar',
        'is_approved',
        'is_active',
        'approved_at',
        'approved_by',
        'approval_notes',
        'is_test',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
        'is_active' => 'boolean',
        'approved_at' => 'datetime',
        'is_test' => 'boolean',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(OperatorBooking::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true)->where('is_active', true);
    }

    public function scopePending($query)
    {
        return $query->where('is_approved', false);
    }

    /**
     * Get skills as an array.
     */
    public function getSkillsArray(): array
    {
        if (! $this->skills) {
            return [];
        }

        return array_map('trim', explode(',', $this->skills));
    }

    /**
     * Check if operator has a specific skill.
     */
    public function hasSkill(string $skill): bool
    {
        return in_array(strtolower(trim($skill)), array_map('strtolower', $this->getSkillsArray()), true);
    }

    /**
     * Check if operator serves a specific service area.
     */
    public function servesArea(string $area): bool
    {
        if (! $this->service_area) {
            return false;
        }

        return strtolower(trim($this->service_area)) === strtolower(trim($area));
    }

    /**
     * Check if operator is available for assignment (approved, active, no active assignments).
     */
    public function isAvailableForAssignment(): bool
    {
        return $this->is_approved && $this->is_active
            && ! $this->bookings()->whereIn('status', ['accepted', 'in_progress'])->exists();
    }

    /**
     * Get current active assignment count.
     */
    public function getActiveAssignmentCount(): int
    {
        return $this->bookings()->whereIn('status', ['accepted', 'in_progress'])->count();
    }
}

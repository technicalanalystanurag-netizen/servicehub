<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class OperatorFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'whatsapp_number' => fake()->phoneNumber(),
            'specialization' => 'general',
            'password' => static::$password ??= Hash::make('password'),
            'avatar' => null,
            'is_approved' => true,
            'is_active' => true,
            'approved_at' => now(),
            'approved_by' => null,
            'approval_notes' => null,
        ];
    }
}

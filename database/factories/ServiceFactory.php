<?php

namespace Database\Factories;

use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'hindi_name' => fake()->word(),
            'slug' => fake()->unique()->slug(),
            'category_id' => ServiceCategory::factory(),
            'provider_id' => null,
            'short_description' => fake()->sentence(),
            'description' => fake()->sentence(),
            'document_checklist' => 'ID Proof\nPhoto\nSignature',
            'price' => fake()->randomFloat(2, 50, 500),
            'cafe_service_charge' => fake()->randomFloat(2, 50, 500),
            'cafe_charge_approved_at' => now(),
            'cafe_charge_approved_by' => null,
            'tax_amount' => null,
            'tax_source_url' => null,
            'tax_verified_at' => null,
            'request_mode' => 'standard',
            'public_approved_at' => now(),
            'public_approved_by' => null,
            'verification_status' => 'verified',
            'is_featured' => fake()->boolean(),
            'is_active' => true,
            'duration' => fake()->numberBetween(30, 300),
        ];
    }
}

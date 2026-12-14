<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class QuotationFactory extends Factory
{
    protected $model = Quotation::class;

    public function definition(): array
    {
        return [
            'reference_number' => 'Q-'.date('Ymd').'-'.strtoupper(Str::random(6)),
            'booking_id' => Booking::factory(),
            'customer_id' => User::factory(),
            'service_description' => fake()->sentence(),
            'processing_notes' => fake()->sentence(),
            'terms' => fake()->sentence(),
            'government_fee' => fake()->randomFloat(2, 0, 200),
            'cafe_service_charge' => fake()->randomFloat(2, 0, 200),
            'additional_charges' => 0.00,
            'tax_amount' => fake()->randomFloat(2, 0, 50),
            'discount_amount' => 0.00,
            'total_payable' => fake()->randomFloat(2, 50, 500),
            'currency' => 'INR',
            'valid_until' => now()->addDays(7),
            'status' => 'sent',
            'created_by' => User::factory(),
            'version' => 1,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;

class RefundFactory extends Factory
{
    protected $model = Refund::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'refund_amount' => fake()->randomFloat(2, 10, 500),
            'reason' => 'customer_request',
            'status' => 'requested',
            'customer_notes' => fake()->sentence(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Operator;
use App\Models\OperatorBooking;
use Illuminate\Database\Eloquent\Factories\Factory;

class OperatorBookingFactory extends Factory
{
    protected $model = OperatorBooking::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'operator_id' => Operator::factory(),
            'status' => 'accepted',
            'operator_remarks' => fake()->sentence(),
        ];
    }
}

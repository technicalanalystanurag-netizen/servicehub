<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingStatusHistoryFactory extends Factory
{
    protected $model = BookingStatusHistory::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'from_status' => 'pending',
            'to_status' => 'approved',
            'actor_type' => 'admin',
            'actor_id' => User::factory(),
            'actor_name' => fake()->name(),
            'note' => fake()->sentence(),
        ];
    }
}

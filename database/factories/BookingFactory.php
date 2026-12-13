<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'whatsapp_number' => fake()->phoneNumber(),
            'service_id' => Service::factory(),
            'provider_id' => null,
            'tracking_code' => 'EFA-'.strtoupper(Str::random(6)),
            'receipt_number' => 'RCP-'.strtoupper(Str::random(8)),
            'total_amount' => fake()->randomFloat(2, 50, 500),
            'payment_method' => 'pending',
            'booking_date' => fake()->date(),
            'booking_time' => fake()->time(),
            'notes' => fake()->sentence(),
            'customer_notes' => fake()->sentence(),
            'operator_notes' => null,
            'admin_notes' => null,
            'status' => 'pending',
            'receipt_path' => null,
            'payment_status' => 'pending_review',
            'payment_reviewed_at' => null,
            'payment_review_note' => null,
            'provider_note' => null,
            'proof_image' => null,
            'proof_status' => 'pending',
            'proof_review_note' => null,
            'proof_submitted_at' => null,
            'proof_reviewed_at' => null,
            'provider_responded_at' => null,
            'completed_at' => null,
            'whatsapp_notified' => false,
        ];
    }
}

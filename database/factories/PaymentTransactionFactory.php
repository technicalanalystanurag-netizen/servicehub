<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PaymentTransactionFactory extends Factory
{
    protected $model = PaymentTransaction::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'customer_id' => User::factory(),
            'gateway_order_id' => 'cf_order_'.strtoupper(Str::random(8)),
            'gateway_payment_id' => 'cf_pay_'.strtoupper(Str::random(8)),
            'amount' => fake()->randomFloat(2, 50, 500),
            'currency' => 'INR',
            'status' => 'pending',
            'idempotency_key' => 'pay-'.Str::uuid()->toString(),
        ];
    }
}

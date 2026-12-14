<?php

namespace Database\Factories;

use App\Models\Operator;
use App\Models\SettlementBatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SettlementBatchFactory extends Factory
{
    protected $model = SettlementBatch::class;

    public function definition(): array
    {
        return [
            'reference_number' => 'SET-'.date('Ymd').'-'.strtoupper(Str::random(6)),
            'operator_id' => Operator::factory(),
            'gross_service_revenue' => fake()->randomFloat(2, 100, 1000),
            'operator_payable' => fake()->randomFloat(2, 50, 500),
            'company_share' => fake()->randomFloat(2, 20, 200),
            'tax_liability' => fake()->randomFloat(2, 0, 50),
            'gateway_fees' => 0.00,
            'net_collection' => fake()->randomFloat(2, 50, 500),
            'status' => 'pending_review',
        ];
    }
}

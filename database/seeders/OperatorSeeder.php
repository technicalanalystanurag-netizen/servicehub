<?php

namespace Database\Seeders;

use App\Models\Operator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OperatorSeeder extends Seeder
{
    public function run(): void
    {
        $operators = [
            [
                'name' => 'Digital Cafe Desk Operator',
                'email' => 'operator@easyformapply.test',
                'phone' => '+91 92969 75194',
                'whatsapp_number' => '+91 92969 75194',
                'specialization' => 'general',
                'password' => Hash::make('operator123'),
                'is_approved' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Govt Scheme Specialist',
                'email' => 'schemes@easyformapply.test',
                'phone' => '+91 92969 75195',
                'whatsapp_number' => '+91 92969 75195',
                'specialization' => 'schemes',
                'password' => Hash::make('operator123'),
                'is_approved' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Exam Desk Operator',
                'email' => 'exams@easyformapply.test',
                'phone' => '+91 92969 75196',
                'whatsapp_number' => '+91 92969 75196',
                'specialization' => 'exams',
                'password' => Hash::make('operator123'),
                'is_approved' => false,
                'is_active' => true,
            ],
        ];

        foreach ($operators as $operator) {
            Operator::updateOrCreate(
                ['email' => $operator['email']],
                $operator
            );
        }
    }
}

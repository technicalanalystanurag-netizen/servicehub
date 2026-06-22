<?php

namespace Database\Seeders;

use App\Models\Provider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProviderSeeder extends Seeder
{
    public function run(): void
    {
        $providers = [
            [
                'name' => 'AquaFix Plumbing Co.',
                'email' => 'plumbing@servicehub.test',
                'phone' => '+60 12-100 2001',
                'specialization' => 'Plumbing Repair',
                'description' => 'Licensed plumbers for leaks, pipe repairs, faucet replacement, and urgent home plumbing support.',
                'status' => 'available',
            ],
            [
                'name' => 'VoltCare Electrical',
                'email' => 'electrical@servicehub.test',
                'phone' => '+60 12-100 2002',
                'specialization' => 'Electrical Inspection',
                'description' => 'Certified electricians handling inspections, breaker checks, outlet testing, and wiring safety reviews.',
                'status' => 'available',
            ],
            [
                'name' => 'CoolAir Technicians',
                'email' => 'aircon@servicehub.test',
                'phone' => '+60 12-100 2003',
                'specialization' => 'Air Conditioner Service',
                'description' => 'Air-conditioning specialists for cleaning, inspection, refrigerant checks, and performance tune-ups.',
                'status' => 'busy',
            ],
            [
                'name' => 'SparkleHome Cleaning',
                'email' => 'cleaning@servicehub.test',
                'phone' => '+60 12-100 2004',
                'specialization' => 'House Cleaning',
                'description' => 'Professional home cleaning team for kitchens, bathrooms, bedrooms, and recurring cleaning schedules.',
                'status' => 'available',
            ],
            [
                'name' => 'RepairWise Appliances',
                'email' => 'appliance@servicehub.test',
                'phone' => '+60 12-100 2005',
                'specialization' => 'Appliance Repair',
                'description' => 'Technicians for washer, dryer, oven, refrigerator, and small appliance diagnosis and repair.',
                'status' => 'available',
            ],
            [
                'name' => 'BuildRight Assembly',
                'email' => 'assembly@servicehub.test',
                'phone' => '+60 12-100 2006',
                'specialization' => 'Furniture Assembly',
                'description' => 'Furniture assembly workers for beds, shelves, desks, cabinets, and flat-pack installations.',
                'status' => 'inactive',
            ],
            [
                'name' => 'ServiceHub General Crew',
                'email' => 'general@servicehub.test',
                'phone' => '+60 12-100 2007',
                'specialization' => 'General Home Services',
                'description' => 'Multi-skilled provider team for painting, pest control, gardening, IT support, and general household work.',
                'status' => 'available',
            ],
        ];

        foreach ($providers as $provider) {
            Provider::updateOrCreate(['email' => $provider['email']], array_merge($provider, [
                'password' => Hash::make('password'),
            ]));
        }
    }
}

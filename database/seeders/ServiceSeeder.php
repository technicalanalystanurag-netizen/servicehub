<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Provider;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            ['name' => 'Plumbing Repair', 'provider' => 'plumbing@servicehub.test', 'description' => 'Leak detection, pipe fixes, faucet replacement, and emergency plumbing support.', 'price' => 120.00, 'duration' => 90, 'image' => 'images/services/plumbing.jpg'],
            ['name' => 'Electrical Inspection', 'provider' => 'electrical@servicehub.test', 'description' => 'Safety checks, outlet testing, breaker review, and basic electrical troubleshooting.', 'price' => 150.00, 'duration' => 120, 'image' => 'images/services/electrical.jpg'],
            ['name' => 'Air Conditioner Service', 'provider' => 'aircon@servicehub.test', 'description' => 'Filter cleaning, refrigerant checks, coil inspection, and cooling performance tune-up.', 'price' => 180.00, 'duration' => 120, 'image' => 'images/services/aircon.jpg'],
            ['name' => 'House Cleaning', 'provider' => 'cleaning@servicehub.test', 'description' => 'General home cleaning for living areas, bedrooms, bathrooms, and kitchens.', 'price' => 100.00, 'duration' => 180, 'image' => 'images/services/cleaning.jpg'],
            ['name' => 'Appliance Repair', 'provider' => 'appliance@servicehub.test', 'description' => 'Diagnosis and minor repair for washers, dryers, ovens, refrigerators, and small appliances.', 'price' => 160.00, 'duration' => 120, 'image' => 'images/services/appliance-repair.jpg'],
            ['name' => 'Furniture Assembly', 'provider' => 'assembly@servicehub.test', 'description' => 'Assembly for flat-pack furniture, shelving, desks, beds, and storage units.', 'price' => 90.00, 'duration' => 120, 'image' => 'images/services/furniture-assembly.jpg'],
            ['name' => 'Painting Service', 'provider' => 'general@servicehub.test', 'description' => 'Interior wall preparation, touch-ups, and single-room painting service.', 'price' => 250.00, 'duration' => 300],
            ['name' => 'Pest Control', 'provider' => 'general@servicehub.test', 'description' => 'Preventive treatment and targeted pest control for common household pests.', 'price' => 130.00, 'duration' => 90],
            ['name' => 'Gardening Maintenance', 'provider' => 'general@servicehub.test', 'description' => 'Lawn trimming, pruning, cleanup, watering checks, and garden maintenance.', 'price' => 110.00, 'duration' => 150],
            ['name' => 'IT Support Visit', 'provider' => 'general@servicehub.test', 'description' => 'Home office setup, Wi-Fi troubleshooting, device configuration, and software support.', 'price' => 140.00, 'duration' => 120],
        ];

        foreach ($services as $service) {
            $image = $service['image'] ?? null;
            $providerEmail = $service['provider'] ?? null;
            unset($service['image']);
            unset($service['provider']);

            if ($providerEmail) {
                $service['provider_id'] = Provider::where('email', $providerEmail)->value('id');
            }

            $model = Service::updateOrCreate(['name' => $service['name']], $service);

            if ($image && ! $model->images()->exists()) {
                $model->images()->create([
                    'image_path' => $image,
                    'sort_order' => 0,
                ]);
            }

            if ($model->provider_id) {
                $model->bookings()
                    ->whereNull('provider_id')
                    ->update(['provider_id' => $model->provider_id]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $sellers = User::where('role', 'seller')->get();

        foreach ($sellers as $seller) {
            Store::create([
                'user_id' => $seller->id,
                'name' => 'Boutique ' . $seller->name,
                'description' => 'Une boutique de qualité proposant des produits exceptionnels',
                'country' => $seller->country,
                'city' => $seller->city,
                'address' => '123 Rue du Commerce',
                'postal_code' => '75001',
                'status' => 'active',
                'verification_status' => 'verified',
                'business_hours' => [
                    'monday' => ['09:00', '18:00'],
                    'tuesday' => ['09:00', '18:00'],
                    'wednesday' => ['09:00', '18:00'],
                    'thursday' => ['09:00', '18:00'],
                    'friday' => ['09:00', '18:00'],
                    'saturday' => ['10:00', '16:00'],
                    'sunday' => ['closed'],
                ],
                'payment_methods' => ['stripe', 'paypal'],
                'shipping_methods' => ['standard', 'express'],
                'commission_rate' => 15.00,
                'rating' => 4.5,
                'total_reviews' => 25,
            ]);
        }
    }
}

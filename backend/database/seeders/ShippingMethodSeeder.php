<?php

namespace Database\Seeders;

use App\Models\ShippingMethod;
use Illuminate\Database\Seeder;

class ShippingMethodSeeder extends Seeder
{
    public function run(): void
    {
        $shippingMethods = [
            [
                'name' => 'Standard Shipping',
                'carrier' => 'DHL',
                'service_code' => 'DHL_STANDARD',
                'description' => 'Standard international shipping',
                'base_price' => 15.00,
                'price_per_kg' => 5.00,
                'estimated_days_min' => 5,
                'estimated_days_max' => 10,
                'is_express' => false,
                'supported_countries' => ['US', 'CA', 'GB', 'DE', 'FR', 'ES', 'IT'],
                'excluded_countries' => [],
                'weight_limits' => ['min' => 0.1, 'max' => 30],
                'dimension_limits' => ['max_length' => 120, 'max_width' => 80, 'max_height' => 80],
            ],
            [
                'name' => 'Express Shipping',
                'carrier' => 'DHL',
                'service_code' => 'DHL_EXPRESS',
                'description' => 'Fast international shipping',
                'base_price' => 35.00,
                'price_per_kg' => 8.00,
                'estimated_days_min' => 2,
                'estimated_days_max' => 4,
                'is_express' => true,
                'supported_countries' => ['US', 'CA', 'GB', 'DE', 'FR', 'ES', 'IT'],
                'excluded_countries' => [],
                'weight_limits' => ['min' => 0.1, 'max' => 30],
                'dimension_limits' => ['max_length' => 120, 'max_width' => 80, 'max_height' => 80],
            ],
            [
                'name' => 'Economy Shipping',
                'carrier' => 'Postal Service',
                'service_code' => 'POSTAL_ECONOMY',
                'description' => 'Budget-friendly shipping option',
                'base_price' => 8.00,
                'price_per_kg' => 2.50,
                'estimated_days_min' => 10,
                'estimated_days_max' => 20,
                'is_express' => false,
                'supported_countries' => ['US', 'CA', 'GB', 'DE', 'FR', 'ES', 'IT'],
                'excluded_countries' => [],
                'weight_limits' => ['min' => 0.1, 'max' => 5],
                'dimension_limits' => ['max_length' => 60, 'max_width' => 40, 'max_height' => 40],
            ],
            [
                'name' => 'Same Day Delivery',
                'carrier' => 'Local Courier',
                'service_code' => 'LOCAL_SAME_DAY',
                'description' => 'Same day delivery for local orders',
                'base_price' => 25.00,
                'price_per_kg' => 0.00,
                'estimated_days_min' => 0,
                'estimated_days_max' => 1,
                'is_express' => true,
                'supported_countries' => ['FR'],
                'excluded_countries' => [],
                'weight_limits' => ['min' => 0.1, 'max' => 10],
                'dimension_limits' => ['max_length' => 100, 'max_width' => 60, 'max_height' => 60],
            ],
        ];

        foreach ($shippingMethods as $method) {
            ShippingMethod::create($method);
        }
    }
}

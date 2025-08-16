<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Store;
use App\Models\Category;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $stores = Store::all();
        $categories = Category::all();

        $products = [
            [
                'name_en' => 'iPhone 15 Pro',
                'name_fr' => 'iPhone 15 Pro',
                'name_es' => 'iPhone 15 Pro',
                'description_en' => 'Latest iPhone with advanced features and premium design',
                'description_fr' => 'Dernier iPhone avec des fonctionnalités avancées et un design premium',
                'description_es' => 'Último iPhone con funciones avanzadas y diseño premium',
                'short_description_en' => 'Premium smartphone with cutting-edge technology',
                'short_description_fr' => 'Smartphone premium avec une technologie de pointe',
                'short_description_es' => 'Smartphone premium con tecnología de vanguardia',
                'sku' => 'IPHONE15PRO001',
                'price' => 999.00,
                'original_price' => 1099.00,
                'is_negotiable' => true,
                'is_featured' => true,
                'stock_quantity' => 50,
                'unit' => 'piece',
                'weight' => 0.187,
                'origin_country' => 'USA',
                'origin_continent' => 'North America',
                'tags' => ['smartphone', 'apple', 'premium', '5g'],
                'specifications' => [
                    'screen_size' => '6.1 inches',
                    'storage' => '128GB',
                    'color' => 'Titanium',
                    'processor' => 'A17 Pro',
                ],
            ],
            [
                'name_en' => 'MacBook Air M2',
                'name_fr' => 'MacBook Air M2',
                'name_es' => 'MacBook Air M2',
                'description_en' => 'Ultra-thin laptop with powerful M2 chip and all-day battery life',
                'description_fr' => 'Ordinateur portable ultra-fin avec puce M2 puissante et autonomie d\'une journée',
                'description_es' => 'Portátil ultra-delgado con potente chip M2 y batería de todo el día',
                'short_description_en' => 'Powerful and portable laptop for professionals',
                'short_description_fr' => 'Ordinateur portable puissant et portable pour les professionnels',
                'short_description_es' => 'Portátil potente y portátil para profesionales',
                'sku' => 'MACBOOKAIRM2001',
                'price' => 1199.00,
                'original_price' => 1299.00,
                'is_negotiable' => false,
                'is_featured' => true,
                'stock_quantity' => 30,
                'unit' => 'piece',
                'weight' => 1.24,
                'origin_country' => 'USA',
                'origin_continent' => 'North America',
                'tags' => ['laptop', 'apple', 'm2', 'ultrabook'],
                'specifications' => [
                    'screen_size' => '13.6 inches',
                    'storage' => '256GB',
                    'memory' => '8GB',
                    'processor' => 'M2',
                ],
            ],
            [
                'name_en' => 'Nike Air Max 270',
                'name_fr' => 'Nike Air Max 270',
                'name_es' => 'Nike Air Max 270',
                'description_en' => 'Comfortable running shoes with innovative Air Max technology',
                'description_fr' => 'Chaussures de course confortables avec la technologie Air Max innovante',
                'description_es' => 'Zapatillas de running cómodas con innovadora tecnología Air Max',
                'short_description_en' => 'Premium running shoes for maximum comfort',
                'short_description_fr' => 'Chaussures de course premium pour un confort maximum',
                'short_description_es' => 'Zapatillas de running premium para máxima comodidad',
                'sku' => 'NIKEAIRMAX270001',
                'price' => 150.00,
                'original_price' => 180.00,
                'is_negotiable' => true,
                'is_featured' => false,
                'stock_quantity' => 100,
                'unit' => 'pair',
                'weight' => 0.8,
                'origin_country' => 'USA',
                'origin_continent' => 'North America',
                'tags' => ['shoes', 'nike', 'running', 'sports'],
                'specifications' => [
                    'size' => '7-12',
                    'color' => 'Black/White',
                    'material' => 'Mesh and synthetic',
                    'sole' => 'Rubber',
                ],
            ],
        ];

        foreach ($products as $productData) {
            $store = $stores->random();
            $category = $categories->where('slug', 'electronics')->first() ?? $categories->random();
            
            Product::create(array_merge($productData, [
                'store_id' => $store->id,
                'category_id' => $category->id,
                'status' => 'active',
                'is_approved' => true,
            ]));
        }

        // Create additional random products
        for ($i = 0; $i < 20; $i++) {
            $store = $stores->random();
            $category = $categories->random();
            
            Product::create([
                'store_id' => $store->id,
                'category_id' => $category->id,
                'name_en' => 'Product ' . ($i + 1),
                'name_fr' => 'Produit ' . ($i + 1),
                'name_es' => 'Producto ' . ($i + 1),
                'description_en' => 'This is a sample product description for product ' . ($i + 1),
                'description_fr' => 'Ceci est une description de produit exemple pour le produit ' . ($i + 1),
                'description_es' => 'Esta es una descripción de producto de ejemplo para el producto ' . ($i + 1),
                'short_description_en' => 'Sample product ' . ($i + 1),
                'short_description_fr' => 'Produit exemple ' . ($i + 1),
                'short_description_es' => 'Producto ejemplo ' . ($i + 1),
                'sku' => 'PROD' . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'price' => rand(10, 500),
                'is_negotiable' => rand(0, 1),
                'is_featured' => rand(0, 1),
                'stock_quantity' => rand(10, 100),
                'unit' => 'piece',
                'weight' => rand(1, 10) / 10,
                'origin_country' => ['USA', 'France', 'Germany', 'Spain', 'Italy'][array_rand(['USA', 'France', 'Germany', 'Spain', 'Italy'])],
                'origin_continent' => ['North America', 'Europe', 'Asia'][array_rand(['North America', 'Europe', 'Asia'])],
                'status' => 'active',
                'is_approved' => true,
            ]);
        }
    }
}

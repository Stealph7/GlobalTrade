<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name_en' => 'Electronics',
                'name_fr' => 'Électronique',
                'name_es' => 'Electrónica',
                'description_en' => 'Electronic devices and accessories',
                'description_fr' => 'Appareils électroniques et accessoires',
                'description_es' => 'Dispositivos electrónicos y accesorios',
                'slug' => 'electronics',
                'icon' => 'laptop',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'name_en' => 'Fashion',
                'name_fr' => 'Mode',
                'name_es' => 'Moda',
                'description_en' => 'Clothing, shoes and accessories',
                'description_fr' => 'Vêtements, chaussures et accessoires',
                'description_es' => 'Ropa, zapatos y accesorios',
                'slug' => 'fashion',
                'icon' => 'shirt',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name_en' => 'Home & Garden',
                'name_fr' => 'Maison & Jardin',
                'name_es' => 'Hogar & Jardín',
                'description_en' => 'Home decoration and garden supplies',
                'description_fr' => 'Décoration d\'intérieur et fournitures de jardin',
                'description_es' => 'Decoración del hogar y suministros de jardín',
                'slug' => 'home-garden',
                'icon' => 'home',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'name_en' => 'Sports',
                'name_fr' => 'Sports',
                'name_es' => 'Deportes',
                'description_en' => 'Sports equipment and accessories',
                'description_fr' => 'Équipements sportifs et accessoires',
                'description_es' => 'Equipamiento deportivo y accesorios',
                'slug' => 'sports',
                'icon' => 'dumbbell',
                'is_featured' => false,
                'sort_order' => 4,
            ],
            [
                'name_en' => 'Books',
                'name_fr' => 'Livres',
                'name_es' => 'Libros',
                'description_en' => 'Books and educational materials',
                'description_fr' => 'Livres et matériel éducatif',
                'description_es' => 'Libros y materiales educativos',
                'slug' => 'books',
                'icon' => 'book',
                'is_featured' => false,
                'sort_order' => 5,
            ],
            [
                'name_en' => 'Automotive',
                'name_fr' => 'Automobile',
                'name_es' => 'Automotriz',
                'description_en' => 'Car parts and accessories',
                'description_fr' => 'Pièces automobiles et accessoires',
                'description_es' => 'Piezas de automóvil y accesorios',
                'slug' => 'automotive',
                'icon' => 'car',
                'is_featured' => false,
                'sort_order' => 6,
            ],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }

        // Create subcategories for Electronics
        $electronics = Category::where('slug', 'electronics')->first();
        if ($electronics) {
            $subcategories = [
                [
                    'name_en' => 'Smartphones',
                    'name_fr' => 'Smartphones',
                    'name_es' => 'Smartphones',
                    'slug' => 'smartphones',
                    'parent_id' => $electronics->id,
                    'sort_order' => 1,
                ],
                [
                    'name_en' => 'Laptops',
                    'name_fr' => 'Ordinateurs portables',
                    'name_es' => 'Portátiles',
                    'slug' => 'laptops',
                    'parent_id' => $electronics->id,
                    'sort_order' => 2,
                ],
                [
                    'name_en' => 'Tablets',
                    'name_fr' => 'Tablettes',
                    'name_es' => 'Tablets',
                    'slug' => 'tablets',
                    'parent_id' => $electronics->id,
                    'sort_order' => 3,
                ],
            ];

            foreach ($subcategories as $subcategory) {
                Category::create($subcategory);
            }
        }
    }
}

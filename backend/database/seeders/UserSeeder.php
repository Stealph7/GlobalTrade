<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin user
        User::create([
            'name' => 'Admin GLOBALTRade',
            'email' => 'admin@globaltrade.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'email_verified' => true,
            'email_verified_at' => now(),
            'country' => 'France',
            'city' => 'Paris',
            'preferred_language' => 'fr',
        ]);

        // Test seller
        User::create([
            'name' => 'Vendeur Test',
            'email' => 'vendeur@test.com',
            'password' => Hash::make('password123'),
            'role' => 'seller',
            'status' => 'active',
            'email_verified' => true,
            'email_verified_at' => now(),
            'country' => 'France',
            'city' => 'Lyon',
            'preferred_language' => 'fr',
        ]);

        // Test buyer
        User::create([
            'name' => 'Acheteur Test',
            'email' => 'acheteur@test.com',
            'password' => Hash::make('password123'),
            'role' => 'buyer',
            'status' => 'active',
            'email_verified' => true,
            'email_verified_at' => now(),
            'country' => 'Espagne',
            'city' => 'Madrid',
            'preferred_language' => 'es',
        ]);

        // Additional test users
        User::factory(20)->create();
    }
}

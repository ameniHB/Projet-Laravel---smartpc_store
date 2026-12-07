<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Crée les catégories d'accessoires (idempotent).
     */
    public function run(): void
    {
        foreach (['Claviers', 'Souris', 'Ecrans'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}

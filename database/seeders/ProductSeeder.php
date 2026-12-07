<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Crée les accessoires de démonstration, en stock (idempotent).
     */
    public function run(): void
    {
        $categoryIds = Category::whereIn('name', ['Claviers', 'Souris', 'Ecrans'])->pluck('id', 'name');

        $products = [
            ['name' => 'Clavier Logitech', 'price' => 50, 'category' => 'Claviers'],
            ['name' => 'Clavier Razer', 'price' => 100, 'category' => 'Claviers'],
            ['name' => 'Souris Logitech', 'price' => 30, 'category' => 'Souris'],
            ['name' => 'Souris Razer', 'price' => 80, 'category' => 'Souris'],
            ['name' => 'Ecran Samsung', 'price' => 200, 'category' => 'Ecrans'],
            ['name' => 'Ecran LG', 'price' => 250, 'category' => 'Ecrans'],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                [
                    'price' => $product['price'],
                    'stock' => 10,
                    'product_type' => 'accessory',
                    'category_id' => $categoryIds[$product['category']],
                ],
            );
        }
    }
}

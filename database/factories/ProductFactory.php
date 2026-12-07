<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Définit l'état par défaut : un produit actif et en stock.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'product_type' => 'laptop',
            'price' => fake()->randomFloat(2, 50, 5000),
            'stock' => 10,
            'status' => true,
            'category_id' => Category::factory(),
        ];
    }

    /**
     * Produit en rupture de stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (): array => ['stock' => 0]);
    }

    /**
     * Produit désactivé dans le catalogue.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => false]);
    }
}

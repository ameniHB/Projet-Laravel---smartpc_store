<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Commande en attente, sans lignes (à ajouter avec products()->attach()).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'num' => 'CMD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'date' => now()->toDateString(),
            'user_id' => User::factory(),
            'status' => Order::STATUS_PENDING,
            'total' => 0,
            'shipping_name' => fake()->name(),
            'shipping_phone' => '20 123 456',
            'shipping_street' => fake()->streetAddress(),
            'shipping_city' => 'Tunis',
            'shipping_postal_code' => '1000',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn (): array => ['status' => $status]);
    }
}

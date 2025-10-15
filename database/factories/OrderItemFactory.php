<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $unitPriceCents = fake()->numberBetween(1000, 15000);
        $quantity = fake()->numberBetween(1, 5);
        $lineTotalCents = $unitPriceCents * $quantity;

        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'unit_price_cents' => $unitPriceCents,
            'quantity' => $quantity,
            'line_total_cents' => $lineTotalCents,
        ];
    }
}

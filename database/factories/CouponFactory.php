<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->bothify('????##')),
            'description' => fake()->sentence(),
            'discount_percent' => fake()->randomElement([5, 10, 15, 20, 25, 30]),
            'is_active' => fake()->boolean(80),
            'max_redemptions' => fake()->boolean(60) ? fake()->numberBetween(50, 500) : null,
            'expires_at' => fake()->boolean(50) ? fake()->dateTimeBetween('-30 days', '+60 days') : null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => fake()->dateTimeBetween('-60 days', '-1 day'),
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'expires_at' => fake()->dateTimeBetween('now', '+60 days'),
        ]);
    }
}

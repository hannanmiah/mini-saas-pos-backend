<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => \App\Models\Tenant::factory(),
            'customer_id' => \App\Models\Customer::factory(),
            'user_id' => \App\Models\User::factory(),
            'order_number' => 'ORD-'.fake()->unique()->randomNumber(8),
            'status' => fake()->randomElement(['pending', 'paid', 'cancelled']),
            'total_amount' => fake()->randomFloat(2, 10, 1000),
            'tax_amount' => fake()->randomFloat(2, 0, 100),
            'discount_amount' => fake()->randomFloat(2, 0, 50),
            'notes' => fake()->sentence(),
        ];
    }
}

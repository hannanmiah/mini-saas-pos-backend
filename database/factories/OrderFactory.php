<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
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
            'tenant_id' => Tenant::factory(),
            'customer_id' => Customer::factory(),
            'user_id' => User::factory(),
            'order_number' => 'ORD-'.fake()->unique()->randomNumber(8),
            'status' => fake()->randomElement(['pending', 'paid', 'cancelled']),
            'total_amount' => fake()->randomFloat(2, 10, 1000),
            'tax_amount' => fake()->randomFloat(2, 0, 100),
            'discount_amount' => fake()->randomFloat(2, 0, 50),
            'notes' => fake()->sentence(),
        ];
    }
}

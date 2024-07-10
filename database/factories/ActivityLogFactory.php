<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'performer' => fake()->randomElements(['customer', 'admin', 'app'])[0],
            'verb' => fake()->randomElements(['add', 'update', 'delete'])[0],
            'customer_id' => fake()->randomNumber(9),
            'order_id' => 'gid://shopify/DraftOrder/'.fake()->randomNumber(9),
        ];
    }
}

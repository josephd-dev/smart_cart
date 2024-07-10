<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DraftOrder>
 */
class DraftOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => fake()->randomNumber(9),
            'customer_shopify_id' => fake()->randomNumber(9),
            'status' => fake()->randomElements(['draft', 'completed'])[0],
            'tag' => fake()->randomElements(['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'])[0],
        ];
    }
}

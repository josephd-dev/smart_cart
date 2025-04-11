<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shopify_id' => $this->faker->unique()->randomNumber(),
            'shopify_name' => $this->faker->name(),
            'facebook_name' => $this->faker->name(),
            'level' => $this->faker->randomElement(['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5']),
        ];
    }
}

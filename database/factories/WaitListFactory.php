<?php

namespace Database\Factories;

use App\Models\FacebookCustomer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WaitList>
 */
class WaitListFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'facebook_customer_id' => FacebookCustomer::factory(),
            'shopify_product_id' => $this->faker->numberBetween(10000, 999999),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}

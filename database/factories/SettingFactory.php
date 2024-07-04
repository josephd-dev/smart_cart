<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Setting>
 */
class SettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tag1' => fake()->numberBetween(1, 10),
            'tag2' => fake()->numberBetween(1, 10),
            'tag3' => fake()->numberBetween(1, 10),
            'tag4' => fake()->numberBetween(1, 10),
            'tag5' => fake()->numberBetween(1, 10),
        ];
    }
}

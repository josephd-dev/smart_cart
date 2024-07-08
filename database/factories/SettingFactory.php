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
            'lvl1' => fake()->numberBetween(1, 10),
            'lvl2' => fake()->numberBetween(1, 10),
            'lvl3' => fake()->numberBetween(1, 10),
            'lvl4' => fake()->numberBetween(1, 10),
            'lvl5' => fake()->numberBetween(1, 10),
        ];
    }
}

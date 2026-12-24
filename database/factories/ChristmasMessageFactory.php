<?php

namespace Database\Factories;

use App\Models\ChristmasMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChristmasMessage>
 */
class ChristmasMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_name' => fake()->optional()->firstName(),
            'message' => fake()->sentence(10),
            'is_approved' => false,
        ];
    }
}

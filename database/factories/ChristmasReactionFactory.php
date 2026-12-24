<?php

namespace Database\Factories;

use App\Models\ChristmasReaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChristmasReaction>
 */
class ChristmasReactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reaction_type' => fake()->randomElement(ChristmasReaction::TYPES),
            'visitor_token' => fake()->uuid(),
        ];
    }
}

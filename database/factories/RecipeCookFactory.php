<?php

namespace Database\Factories;

use App\Models\Recipe;
use App\Models\RecipeCook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecipeCook>
 */
class RecipeCookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipe_id' => Recipe::factory(),
            'servings' => fake()->numberBetween(1, 6),
            'verdict' => fake()->randomElement([...RecipeCook::VERDICTS, null]),
        ];
    }
}

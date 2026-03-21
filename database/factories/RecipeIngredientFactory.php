<?php

namespace Database\Factories;

use App\Models\Recipe;
use App\Models\RecipeIngredient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecipeIngredient>
 */
class RecipeIngredientFactory extends Factory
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
            'position' => 1,
            'amount' => (string) fake()->numberBetween(1, 3),
            'unit' => fake()->randomElement(['tbsp', 'tsp', 'cup', null]),
            'name' => fake()->words(2, true),
            'notes' => fake()->optional()->words(3, true),
        ];
    }
}

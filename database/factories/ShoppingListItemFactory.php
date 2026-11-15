<?php

namespace Database\Factories;

use App\Models\ShoppingListItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShoppingListItem>
 */
class ShoppingListItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recipe_id' => null,
            'servings' => null,
            'scale' => 1,
            'amount' => (string) fake()->numberBetween(1, 4),
            'unit' => null,
            'name' => fake()->word(),
            'is_checked' => false,
        ];
    }

    public function checked(): static
    {
        return $this->state(['is_checked' => true]);
    }
}

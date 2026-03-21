<?php

namespace Database\Factories;

use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecipeImage>
 */
class RecipeImageFactory extends Factory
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
            'disk' => 'public',
            'path' => 'recipes/'.$this->faker->uuid().'.webp',
            'thumb_path' => 'recipes/'.$this->faker->uuid().'-thumb.webp',
            'alt' => fake()->sentence(4),
            'mime_type' => 'image/webp',
            'size' => fake()->numberBetween(10_000, 500_000),
            'width' => fake()->numberBetween(800, 1600),
            'height' => fake()->numberBetween(600, 1200),
            'position' => 1,
            'is_primary' => true,
        ];
    }
}

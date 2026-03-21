<?php

namespace Tests\Feature\Models;

use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_recipe_images_belong_to_their_recipe(): void
    {
        $image = RecipeImage::factory()->create();

        $this->assertInstanceOf(Recipe::class, $image->recipe);
        $this->assertTrue($image->recipe->is($image->recipe()->firstOrFail()));
    }
}

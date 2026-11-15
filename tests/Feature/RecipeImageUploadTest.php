<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\RecipeImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecipeImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_users_can_create_a_recipe_with_a_primary_image(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $image = UploadedFile::fake()->image('carbonara.jpg', 1800, 1200)->size(512);

        $response = $this->actingAs($user)->post(route('recipes.store'), $this->recipePayload([
            'image' => $image,
            'image_alt' => 'A bowl of carbonara with black pepper',
        ]));

        $recipe = Recipe::query()->with('primaryImage')->firstOrFail();
        $primaryImage = $recipe->primaryImage;

        $response->assertRedirect(route('recipes.show', $recipe));

        $this->assertInstanceOf(RecipeImage::class, $primaryImage);
        $this->assertSame('A bowl of carbonara with black pepper', $primaryImage->alt);
        $this->assertSame('public', $primaryImage->disk);
        $this->assertSame('image/webp', $primaryImage->mime_type);
        $this->assertTrue($primaryImage->is_primary);

        Storage::disk('public')->assertExists($primaryImage->path);
        Storage::disk('public')->assertExists($primaryImage->thumb_path);

        $this->actingAs($user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Show')
                ->where('recipe.primary_image.alt', 'A bowl of carbonara with black pepper')
                ->where('recipe.primary_image.width', 1600)
                ->where('recipe.primary_image.height', 1067),
            );
    }

    public function test_unsupported_image_formats_are_rejected(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('recipes.create'))
            ->post(route('recipes.store'), $this->recipePayload([
                'image' => UploadedFile::fake()->image('animation.gif'),
            ]))
            ->assertRedirect(route('recipes.create'))
            ->assertSessionHasErrors(['image']);

        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_users_can_replace_their_primary_recipe_image(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create();

        $existingImage = RecipeImage::factory()->for($recipe)->create([
            'path' => 'recipes/'.$user->id.'/'.$recipe->id.'/existing.webp',
            'thumb_path' => 'recipes/'.$user->id.'/'.$recipe->id.'/existing-thumb.webp',
            'alt' => 'Old plating',
        ]);

        Storage::disk('public')->put($existingImage->path, 'old-image');
        Storage::disk('public')->put($existingImage->thumb_path, 'old-thumb');

        $replacement = UploadedFile::fake()->image('replacement.jpg', 1200, 900)->size(256);

        $this->actingAs($user)->patch(route('recipes.update', $recipe), $this->recipePayload([
            'image' => $replacement,
            'image_alt' => 'Fresh plating with herbs',
        ]));

        $primaryImage = Recipe::query()
            ->with('primaryImage')
            ->findOrFail($recipe->id)
            ->primaryImage;

        $this->assertInstanceOf(RecipeImage::class, $primaryImage);
        $this->assertSame($existingImage->id, $primaryImage->id);
        $this->assertSame('Fresh plating with herbs', $primaryImage->alt);
        $this->assertNotSame($existingImage->path, $primaryImage->path);
        $this->assertNotSame($existingImage->thumb_path, $primaryImage->thumb_path);

        Storage::disk('public')->assertMissing($existingImage->path);
        Storage::disk('public')->assertMissing($existingImage->thumb_path);
        Storage::disk('public')->assertExists($primaryImage->path);
        Storage::disk('public')->assertExists($primaryImage->thumb_path);
    }

    public function test_users_can_remove_a_primary_recipe_image_without_replacing_it(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create();
        $image = RecipeImage::factory()->for($recipe)->create([
            'path' => 'recipes/'.$user->id.'/'.$recipe->id.'/to-remove.webp',
            'thumb_path' => 'recipes/'.$user->id.'/'.$recipe->id.'/to-remove-thumb.webp',
        ]);

        Storage::disk('public')->put($image->path, 'image');
        Storage::disk('public')->put($image->thumb_path, 'thumb');

        $this->actingAs($user)->patch(route('recipes.update', $recipe), $this->recipePayload([
            'remove_image' => true,
            'image_alt' => '',
        ]));

        $this->assertDatabaseMissing('recipe_images', [
            'id' => $image->id,
        ]);
        Storage::disk('public')->assertMissing($image->path);
        Storage::disk('public')->assertMissing($image->thumb_path);
    }

    public function test_deleting_a_recipe_removes_its_primary_image_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create();
        $image = RecipeImage::factory()->for($recipe)->create([
            'path' => 'recipes/'.$user->id.'/'.$recipe->id.'/delete-me.webp',
            'thumb_path' => 'recipes/'.$user->id.'/'.$recipe->id.'/delete-me-thumb.webp',
        ]);

        Storage::disk('public')->put($image->path, 'image');
        Storage::disk('public')->put($image->thumb_path, 'thumb');

        $this->actingAs($user)
            ->delete(route('recipes.destroy', $recipe))
            ->assertRedirect(route('recipes.index'));

        $this->assertDatabaseMissing('recipes', [
            'id' => $recipe->id,
        ]);
        $this->assertDatabaseMissing('recipe_images', [
            'id' => $image->id,
        ]);
        Storage::disk('public')->assertMissing($image->path);
        Storage::disk('public')->assertMissing($image->thumb_path);
    }

    private function recipePayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'title' => 'Weeknight Carbonara',
            'description' => 'Fast pasta for weeknights.',
            'servings' => 4,
            'prep_minutes' => 15,
            'cook_minutes' => 20,
            'status' => 'draft',
            'visibility' => 'private',
            'image' => null,
            'image_alt' => '',
            'remove_image' => false,
            'cookbook_ids' => [],
            'ingredients' => [
                [
                    'amount' => '200',
                    'unit' => 'g',
                    'name' => 'Pancetta',
                    'notes' => '',
                ],
            ],
            'steps' => [
                [
                    'instruction' => 'Cook everything together.',
                ],
            ],
        ], $overrides);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Cookbook;
use App\Models\Recipe;
use App\Models\RecipeImage;
use App\Models\RecipeIngredient;
use App\Models\RecipeStep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CookbookManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login_for_cookbook_pages()
    {
        $response = $this->get(route('cookbooks.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_users_can_view_their_cookbook_index()
    {
        $user = User::factory()->create();

        Cookbook::factory()
            ->for($user)
            ->create([
                'name' => 'Weeknight Dinners',
            ]);

        Cookbook::factory()->create([
            'name' => 'Hidden Cookbook',
        ]);

        $this->actingAs($user)
            ->get(route('cookbooks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('cookbooks/Index')
                ->has('cookbooks', 1)
                ->where('cookbooks.0.name', 'Weeknight Dinners')
            );
    }

    public function test_users_can_create_cookbooks_and_attach_their_own_recipes()
    {
        $user = User::factory()->create();
        $recipes = Recipe::factory()
            ->count(2)
            ->for($user)
            ->has(RecipeIngredient::factory()->count(2), 'ingredients')
            ->has(RecipeStep::factory()->count(2), 'steps')
            ->create();

        $response = $this->actingAs($user)->post(route('cookbooks.store'), [
            'name' => 'Dinner Rotation',
            'recipe_ids' => $recipes->pluck('id')->all(),
        ]);

        $cookbook = Cookbook::query()->firstOrFail();

        $response->assertRedirect(route('cookbooks.edit', $cookbook));

        $this->assertDatabaseHas('cookbooks', [
            'id' => $cookbook->id,
            'user_id' => $user->id,
            'name' => 'Dinner Rotation',
        ]);
        $this->assertDatabaseHas('cookbook_recipe', [
            'cookbook_id' => $cookbook->id,
            'recipe_id' => $recipes[0]->id,
        ]);
        $this->assertDatabaseHas('cookbook_recipe', [
            'cookbook_id' => $cookbook->id,
            'recipe_id' => $recipes[1]->id,
        ]);
    }

    public function test_users_can_update_cookbooks_and_sync_recipe_membership()
    {
        $user = User::factory()->create();
        $cookbook = Cookbook::factory()->for($user)->create([
            'name' => 'Old Name',
        ]);
        $initialRecipe = Recipe::factory()->for($user)->create();
        $updatedRecipes = Recipe::factory()->count(2)->for($user)->create();

        $cookbook->recipes()->attach($initialRecipe);

        $response = $this->actingAs($user)->patch(route('cookbooks.update', $cookbook), [
            'name' => 'New Name',
            'recipe_ids' => $updatedRecipes->pluck('id')->all(),
        ]);

        $response->assertRedirect(route('cookbooks.edit', $cookbook));

        $this->assertDatabaseHas('cookbooks', [
            'id' => $cookbook->id,
            'name' => 'New Name',
        ]);
        $this->assertDatabaseMissing('cookbook_recipe', [
            'cookbook_id' => $cookbook->id,
            'recipe_id' => $initialRecipe->id,
        ]);
        $this->assertDatabaseHas('cookbook_recipe', [
            'cookbook_id' => $cookbook->id,
            'recipe_id' => $updatedRecipes[0]->id,
        ]);
        $this->assertDatabaseHas('cookbook_recipe', [
            'cookbook_id' => $cookbook->id,
            'recipe_id' => $updatedRecipes[1]->id,
        ]);
    }

    public function test_users_can_view_their_cookbook()
    {
        $user = User::factory()->create();
        $cookbook = Cookbook::factory()->for($user)->create([
            'name' => 'Weekend Projects',
        ]);
        $recipe = Recipe::factory()
            ->for($user)
            ->has(RecipeIngredient::factory()->count(2), 'ingredients')
            ->has(RecipeStep::factory()->count(2), 'steps')
            ->create([
                'title' => 'Braised Beef',
            ]);

        $cookbook->recipes()->attach($recipe);
        RecipeImage::factory()->for($recipe)->create([
            'alt' => 'Braised beef in a shallow bowl',
        ]);

        $this->actingAs($user)
            ->get(route('cookbooks.show', $cookbook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('cookbooks/Show')
                ->where('cookbook.name', 'Weekend Projects')
                ->has('cookbook.recipes', 1)
                ->where('cookbook.recipes.0.title', 'Braised Beef')
                ->where('cookbook.recipes.0.primary_image.alt', 'Braised beef in a shallow bowl')
            );
    }

    public function test_cookbook_index_includes_cover_images_from_linked_recipes()
    {
        $user = User::factory()->create();
        $cookbook = Cookbook::factory()->for($user)->create();
        $recipe = Recipe::factory()->for($user)->create();

        RecipeImage::factory()->for($recipe)->create([
            'alt' => 'Tomato pasta with basil',
        ]);

        $cookbook->recipes()->attach($recipe);

        $this->actingAs($user)
            ->get(route('cookbooks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('cookbooks', 1)
                ->has('cookbooks.0.cover_images', 1)
                ->where('cookbooks.0.cover_images.0.alt', 'Tomato pasta with basil')
            );
    }

    public function test_deleting_a_cookbook_detaches_its_recipes()
    {
        $cookbook = Cookbook::factory()->create();
        $recipe = Recipe::factory()->for($cookbook->user)->create();

        $cookbook->recipes()->attach($recipe);

        $cookbook->delete();

        $this->assertDatabaseMissing('cookbooks', [
            'id' => $cookbook->id,
        ]);
        $this->assertDatabaseHas('recipes', [
            'id' => $recipe->id,
        ]);
        $this->assertDatabaseCount('cookbook_recipe', 0);
    }

    public function test_users_cannot_manage_other_users_cookbooks()
    {
        $user = User::factory()->create();
        $cookbook = Cookbook::factory()->create();

        $this->actingAs($user)
            ->get(route('cookbooks.show', $cookbook))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('cookbooks.edit', $cookbook))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('cookbooks.update', $cookbook), [
                'name' => 'Blocked',
                'recipe_ids' => [],
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('cookbooks.destroy', $cookbook))
            ->assertForbidden();
    }

    public function test_cookbook_creation_rejects_other_users_recipes()
    {
        $user = User::factory()->create();
        $foreignRecipe = Recipe::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('cookbooks.create'))
            ->post(route('cookbooks.store'), [
                'name' => 'Dinner Rotation',
                'recipe_ids' => [$foreignRecipe->id],
            ]);

        $response
            ->assertRedirect(route('cookbooks.create'))
            ->assertSessionHasErrors(['recipe_ids.0']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Cookbook;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\RecipeStep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecipeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login_for_recipe_pages()
    {
        $response = $this->get(route('recipes.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_users_can_view_their_recipe_index()
    {
        $user = User::factory()->create();

        Recipe::factory()
            ->for($user)
            ->has(RecipeIngredient::factory()->count(2), 'ingredients')
            ->has(RecipeStep::factory()->count(2), 'steps')
            ->create([
                'title' => 'Tomato Pasta',
            ]);

        Recipe::factory()->create([
            'title' => 'Private Recipe',
        ]);

        $this->actingAs($user)
            ->get(route('recipes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Index')
                ->has('recipes', 1)
                ->where('recipes.0.title', 'Tomato Pasta')
                ->where('recipes.0.ingredients_count', 2)
                ->where('recipes.0.steps_count', 2),
            );
    }

    public function test_users_can_view_their_recipe_show_page()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create([
            'title' => 'Lemon Pasta',
            'servings' => 4,
        ]);

        $recipe->ingredients()->createMany([
            [
                'position' => 1,
                'amount' => '1/2',
                'unit' => 'cup',
                'name' => 'Parmesan',
                'notes' => 'Finely grated.',
            ],
            [
                'position' => 2,
                'amount' => '2',
                'unit' => 'tbsp',
                'name' => 'Olive oil',
                'notes' => null,
            ],
        ]);

        $recipe->steps()->create([
            'position' => 1,
            'instruction' => 'Stir everything together.',
        ]);

        $this->actingAs($user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Show')
                ->where('recipe.title', 'Lemon Pasta')
                ->where('recipe.servings', 4)
                ->where('recipe.ingredients.0.amount', '1/2')
                ->where('recipe.ingredients.1.amount', '2')
                ->where('recipe.steps.0.instruction', 'Stir everything together.'),
            );
    }

    public function test_users_can_open_cook_mode_for_their_recipe()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create(['title' => 'Lemon Pasta']);

        $recipe->steps()->create([
            'position' => 1,
            'instruction' => 'Boil the pasta for 9 minutes.',
        ]);

        $this->actingAs($user)
            ->get(route('recipes.cook', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Cook')
                ->where('recipe.title', 'Lemon Pasta')
                ->where('recipe.steps.0.instruction', 'Boil the pasta for 9 minutes.'),
            );
    }

    public function test_users_cannot_cook_other_users_recipes()
    {
        $recipe = Recipe::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('recipes.cook', $recipe))
            ->assertForbidden();
    }

    public function test_recipe_show_page_handles_missing_servings()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create([
            'servings' => null,
        ]);

        $recipe->ingredients()->create([
            'position' => 1,
            'amount' => 'about 1',
            'unit' => null,
            'name' => 'Lemon',
            'notes' => null,
        ]);

        $recipe->steps()->create([
            'position' => 1,
            'instruction' => 'Taste and adjust.',
        ]);

        $this->actingAs($user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Show')
                ->where('recipe.servings', null)
                ->where('recipe.ingredients.0.amount', 'about 1'),
            );
    }

    public function test_users_can_create_recipes()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('recipes.store'), $this->recipePayload([
            'status' => 'published',
            'visibility' => 'public',
            'notes' => 'Double the cumin.',
        ]));

        $recipe = Recipe::query()->firstOrFail();

        $response->assertRedirect(route('recipes.show', $recipe));

        $this->assertDatabaseHas('recipes', [
            'id' => $recipe->id,
            'user_id' => $user->id,
            'title' => 'Weeknight Chili',
            'notes' => 'Double the cumin.',
            'status' => 'published',
            'visibility' => 'public',
        ]);

        $this->assertNotNull($recipe->fresh()->published_at);
        $this->assertDatabaseCount('recipe_ingredients', 2);
        $this->assertDatabaseCount('recipe_steps', 2);
        $this->assertDatabaseCount('cookbook_recipe', 0);
    }

    public function test_zero_prep_and_cook_minutes_are_kept()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('recipes.store'), $this->recipePayload([
            'prep_minutes' => 0,
            'cook_minutes' => 0,
        ]));

        $this->assertDatabaseHas('recipes', [
            'prep_minutes' => 0,
            'cook_minutes' => 0,
        ]);
    }

    public function test_users_can_create_recipes_in_multiple_cookbooks()
    {
        $user = User::factory()->create();
        $cookbooks = Cookbook::factory()->count(2)->for($user)->create();

        $this->actingAs($user)->post(route('recipes.store'), $this->recipePayload([
            'cookbook_ids' => $cookbooks->pluck('id')->all(),
        ]));

        $recipe = Recipe::query()->firstOrFail();

        $this->assertCount(2, $recipe->fresh()->cookbooks);
        $this->assertDatabaseHas('cookbook_recipe', [
            'cookbook_id' => $cookbooks[0]->id,
            'recipe_id' => $recipe->id,
        ]);
        $this->assertDatabaseHas('cookbook_recipe', [
            'cookbook_id' => $cookbooks[1]->id,
            'recipe_id' => $recipe->id,
        ]);
    }

    public function test_users_can_update_their_recipes()
    {
        $user = User::factory()->create();

        $recipe = Recipe::factory()
            ->for($user)
            ->has(RecipeIngredient::factory()->count(2), 'ingredients')
            ->has(RecipeStep::factory()->count(2), 'steps')
            ->create([
                'title' => 'Old Chili',
            ]);

        $response = $this->actingAs($user)->patch(route('recipes.update', $recipe), [
            'title' => 'Updated Chili',
            'description' => 'More depth and a longer simmer.',
            'servings' => 6,
            'prep_minutes' => 20,
            'cook_minutes' => 60,
            'status' => 'draft',
            'visibility' => 'private',
            'ingredients' => [
                [
                    'amount' => '2',
                    'unit' => 'cups',
                    'name' => 'Beans',
                    'notes' => '',
                ],
            ],
            'steps' => [
                [
                    'instruction' => 'Simmer gently for one hour.',
                ],
            ],
        ]);

        $response->assertRedirect(route('recipes.edit', $recipe));

        $this->assertDatabaseHas('recipes', [
            'id' => $recipe->id,
            'title' => 'Updated Chili',
            'status' => 'draft',
            'visibility' => 'private',
        ]);

        $this->assertDatabaseCount('recipe_ingredients', 1);
        $this->assertDatabaseCount('recipe_steps', 1);
        $this->assertDatabaseHas('recipe_ingredients', [
            'recipe_id' => $recipe->id,
            'position' => 1,
            'name' => 'Beans',
        ]);
    }

    public function test_users_can_update_their_recipe_cookbook_membership()
    {
        $user = User::factory()->create();
        $initialCookbook = Cookbook::factory()->for($user)->create();
        $updatedCookbooks = Cookbook::factory()->count(2)->for($user)->create();

        $recipe = Recipe::factory()
            ->for($user)
            ->has(RecipeIngredient::factory()->count(2), 'ingredients')
            ->has(RecipeStep::factory()->count(2), 'steps')
            ->create();

        $recipe->cookbooks()->attach($initialCookbook);

        $this->actingAs($user)->patch(route('recipes.update', $recipe), $this->recipePayload([
            'cookbook_ids' => $updatedCookbooks->pluck('id')->all(),
        ]));

        $this->assertDatabaseMissing('cookbook_recipe', [
            'cookbook_id' => $initialCookbook->id,
            'recipe_id' => $recipe->id,
        ]);
        $this->assertDatabaseHas('cookbook_recipe', [
            'cookbook_id' => $updatedCookbooks[0]->id,
            'recipe_id' => $recipe->id,
        ]);
        $this->assertDatabaseHas('cookbook_recipe', [
            'cookbook_id' => $updatedCookbooks[1]->id,
            'recipe_id' => $recipe->id,
        ]);
    }

    public function test_deleting_a_recipe_cascades_to_its_ingredients_and_steps()
    {
        $cookbook = Cookbook::factory()->create();
        $recipe = Recipe::factory()
            ->has(RecipeIngredient::factory()->count(2), 'ingredients')
            ->has(RecipeStep::factory()->count(2), 'steps')
            ->create();

        $recipe->cookbooks()->attach($cookbook);
        $recipe->delete();

        $this->assertDatabaseMissing('recipes', [
            'id' => $recipe->id,
        ]);
        $this->assertDatabaseCount('recipe_ingredients', 0);
        $this->assertDatabaseCount('recipe_steps', 0);
        $this->assertDatabaseCount('cookbook_recipe', 0);
    }

    public function test_users_cannot_manage_other_users_recipes()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($user)
            ->get(route('recipes.edit', $recipe))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('recipes.update', $recipe), $this->recipePayload())
            ->assertForbidden();
    }

    public function test_recipe_creation_requires_a_title_ingredient_and_step()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('recipes.create'))
            ->post(route('recipes.store'), [
                'title' => '',
                'description' => '',
                'servings' => '',
                'prep_minutes' => '',
                'cook_minutes' => '',
                'status' => 'draft',
                'visibility' => 'private',
                'cookbook_ids' => [],
                'ingredients' => [
                    [
                        'amount' => '',
                        'unit' => '',
                        'name' => '',
                        'notes' => '',
                    ],
                ],
                'steps' => [
                    [
                        'instruction' => '',
                    ],
                ],
            ]);

        $response
            ->assertRedirect(route('recipes.create'))
            ->assertSessionHasErrors([
                'title',
                'ingredients.0.name',
                'steps.0.instruction',
            ]);
    }

    public function test_recipe_creation_rejects_other_users_cookbooks()
    {
        $user = User::factory()->create();
        $foreignCookbook = Cookbook::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('recipes.create'))
            ->post(route('recipes.store'), $this->recipePayload([
                'cookbook_ids' => [$foreignCookbook->id],
            ]));

        $response
            ->assertRedirect(route('recipes.create'))
            ->assertSessionHasErrors(['cookbook_ids.0']);
    }

    private function recipePayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'title' => 'Weeknight Chili',
            'description' => 'A reliable pot of chili for cold evenings.',
            'servings' => 4,
            'prep_minutes' => 15,
            'cook_minutes' => 45,
            'status' => 'draft',
            'visibility' => 'private',
            'cookbook_ids' => [],
            'ingredients' => [
                [
                    'amount' => '1',
                    'unit' => 'tbsp',
                    'name' => 'Olive oil',
                    'notes' => '',
                ],
                [
                    'amount' => '500',
                    'unit' => 'g',
                    'name' => 'Ground beef',
                    'notes' => '',
                ],
            ],
            'steps' => [
                [
                    'instruction' => 'Brown the beef in olive oil.',
                ],
                [
                    'instruction' => 'Add the remaining ingredients and simmer.',
                ],
            ],
        ], $overrides);
    }
}

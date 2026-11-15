<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\RecipeCook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecipeCookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_finishing_a_cook_logs_it_and_appends_the_note()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create([
            'notes' => 'Use the big pan.',
        ]);

        $this->actingAs($user)
            ->post(route('recipes.cooks.store', $recipe), [
                'servings' => 2,
                'verdict' => RecipeCook::VERDICT_TWEAKS,
                'note' => '  Less chilli next time.  ',
            ])
            ->assertRedirect(route('recipes.show', $recipe));

        $this->assertDatabaseHas('recipe_cooks', [
            'recipe_id' => $recipe->id,
            'servings' => 2,
            'verdict' => RecipeCook::VERDICT_TWEAKS,
        ]);
        $this->assertSame("Use the big pan.\n\nLess chilli next time.", $recipe->fresh()->notes);
    }

    public function test_a_cook_without_a_note_leaves_the_notes_alone()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create(['notes' => null]);

        $this->actingAs($user)
            ->post(route('recipes.cooks.store', $recipe), ['verdict' => null, 'note' => ''])
            ->assertRedirect(route('recipes.show', $recipe));

        $this->assertDatabaseCount('recipe_cooks', 1);
        $this->assertNull($recipe->fresh()->notes);
    }

    public function test_the_verdict_must_be_a_known_one()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('recipes.cooks.store', $recipe), ['verdict' => 'delicious'])
            ->assertSessionHasErrors('verdict');

        $this->assertDatabaseCount('recipe_cooks', 0);
    }

    public function test_users_cannot_log_cooks_on_other_users_recipes()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($user)
            ->post(route('recipes.cooks.store', $recipe))
            ->assertForbidden();

        $this->assertDatabaseCount('recipe_cooks', 0);
    }

    public function test_the_recipe_page_shows_notes_and_cook_history()
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($user)->create(['notes' => 'Crowd the pan less.']);

        RecipeCook::factory()->for($recipe)->create(['created_at' => now()->subWeek()]);
        RecipeCook::factory()->for($recipe)->create([
            'verdict' => RecipeCook::VERDICT_AGAIN,
            'created_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('recipes.show', $recipe))
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Show')
                ->where('recipe.notes', 'Crowd the pan less.')
                ->where('recipe.cooks_count', 2)
                ->where('recipe.last_cook.verdict', RecipeCook::VERDICT_AGAIN)
            );
    }
}

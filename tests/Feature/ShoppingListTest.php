<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\ShoppingListItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShoppingListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_users_see_only_their_own_list()
    {
        $user = User::factory()->create(['staples' => ['salt']]);
        ShoppingListItem::factory()->for($user)->create(['name' => 'Oat milk']);
        ShoppingListItem::factory()->create(['name' => 'Someone else’s eggs']);

        $this->actingAs($user)
            ->get(route('shopping-list.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('shopping-list/Index')
                ->has('items', 1)
                ->where('items.0.name', 'Oat milk')
                ->where('staples', ['salt'])
            );
    }

    public function test_adding_a_recipe_scales_it_and_adding_again_replaces_it()
    {
        $user = User::factory()->create();
        $recipe = $this->recipeWithIngredients($user, servings: 4);

        $this->actingAs($user)
            ->post(route('shopping-list.recipes.store', $recipe), ['servings' => 2])
            ->assertRedirect();

        $this->assertDatabaseCount('shopping_list_items', 2);
        $this->assertDatabaseHas('shopping_list_items', [
            'user_id' => $user->id,
            'recipe_id' => $recipe->id,
            'servings' => 2,
            'scale' => 0.5,
            'amount' => '300',
            'unit' => 'g',
            'name' => 'Cherry tomatoes',
        ]);

        $this->actingAs($user)
            ->post(route('shopping-list.recipes.store', $recipe), ['servings' => 8]);

        $this->assertDatabaseCount('shopping_list_items', 2);
        $this->assertDatabaseHas('shopping_list_items', ['servings' => 8, 'scale' => 2]);

        $this->actingAs($user)
            ->get(route('recipes.show', $recipe))
            ->assertInertia(fn (Assert $page) => $page->where('isOnShoppingList', true));
    }

    public function test_users_cannot_add_other_users_recipes()
    {
        $user = User::factory()->create();
        $recipe = $this->recipeWithIngredients(User::factory()->create(), servings: 2);

        $this->actingAs($user)
            ->post(route('shopping-list.recipes.store', $recipe))
            ->assertForbidden();

        $this->assertDatabaseCount('shopping_list_items', 0);
    }

    public function test_removing_a_recipe_keeps_everything_else()
    {
        $user = User::factory()->create();
        $recipe = $this->recipeWithIngredients($user, servings: 2);
        $this->actingAs($user)->post(route('shopping-list.recipes.store', $recipe));
        $typedIn = ShoppingListItem::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete(route('shopping-list.recipes.destroy', $recipe))
            ->assertRedirect();

        $this->assertDatabaseCount('shopping_list_items', 1);
        $this->assertModelExists($typedIn);
    }

    public function test_users_can_add_tick_and_clear_their_own_items()
    {
        $user = User::factory()->create();
        $someoneElses = ShoppingListItem::factory()->create();

        $this->actingAs($user)
            ->post(route('shopping-list.items.store'), ['amount' => '2', 'name' => 'lemons'])
            ->assertRedirect();

        $lemons = $user->shoppingListItems()->sole();

        $this->actingAs($user)
            ->patch(route('shopping-list.items.check'), [
                'ids' => [$lemons->id, $someoneElses->id],
                'is_checked' => true,
            ])
            ->assertRedirect();

        $this->assertTrue($lemons->fresh()->is_checked);
        $this->assertFalse($someoneElses->fresh()->is_checked);

        ShoppingListItem::factory()->for($user)->create(['name' => 'Still needed']);
        ShoppingListItem::factory()->checked()->create();

        $this->actingAs($user)
            ->delete(route('shopping-list.items.clear'))
            ->assertRedirect();

        $this->assertModelMissing($lemons);
        $this->assertSame(['Still needed'], $user->shoppingListItems()->pluck('name')->all());
        $this->assertDatabaseCount('shopping_list_items', 3);
    }

    private function recipeWithIngredients(User $user, int $servings): Recipe
    {
        $recipe = Recipe::factory()->for($user)->create(['servings' => $servings]);

        $recipe->ingredients()->createMany([
            ['position' => 1, 'amount' => '300', 'unit' => 'g', 'name' => 'Cherry tomatoes'],
            ['position' => 2, 'amount' => '3', 'unit' => 'cloves', 'name' => 'Garlic'],
        ]);

        return $recipe;
    }

    public function test_skipped_staples_can_be_added_anyway()
    {
        $user = User::factory()->create();
        $salt = ShoppingListItem::factory()->for($user)->create(['name' => 'salt']);
        $theirs = ShoppingListItem::factory()->create(['name' => 'salt']);

        $this->actingAs($user)
            ->patch(route('shopping-list.items.keep-staples'), ['ids' => [$salt->id, $theirs->id]])
            ->assertRedirect();

        $this->assertTrue($salt->fresh()->keep_staple);
        $this->assertFalse($theirs->fresh()->keep_staple);
    }
}

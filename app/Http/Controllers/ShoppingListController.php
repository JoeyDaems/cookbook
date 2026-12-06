<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\ShoppingListItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The signed-in user's shopping list. Rows are stored as added; merging
 * ("3 + 4 cloves garlic") and aisle grouping happen on the client.
 */
class ShoppingListController extends Controller
{
    public function index(Request $request): Response
    {
        $items = $request->user()
            ->shoppingListItems()
            ->with('recipe:id,title')
            ->orderBy('id')
            ->get()
            ->map(fn (ShoppingListItem $item): array => [
                'id' => $item->id,
                'recipe' => $item->recipe ? [
                    'id' => $item->recipe->id,
                    'title' => $item->recipe->title,
                ] : null,
                'servings' => $item->servings,
                'scale' => $item->scale,
                'amount' => $item->amount,
                'unit' => $item->unit,
                'name' => $item->name,
                'is_checked' => $item->is_checked,
                'keep_staple' => $item->keep_staple,
            ])
            ->all();

        return Inertia::render('shopping-list/Index', [
            'items' => $items,
            'staples' => $request->user()->staples ?? [],
        ]);
    }

    /**
     * Put a recipe's ingredients on the list for the given servings. Adding a
     * recipe that is already there replaces its rows, so the servings update.
     */
    public function addRecipe(Request $request, Recipe $recipe): RedirectResponse
    {
        $this->authorize('view', $recipe);

        $validated = $request->validate([
            'servings' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $servings = $validated['servings'] ?? $recipe->servings;
        $scale = $recipe->servings && $servings ? $servings / $recipe->servings : 1;
        $user = $request->user();

        DB::transaction(function () use ($user, $recipe, $servings, $scale): void {
            $user->shoppingListItems()->where('recipe_id', $recipe->id)->delete();

            $user->shoppingListItems()->createMany(
                $recipe->ingredients
                    ->map(fn (RecipeIngredient $ingredient): array => [
                        'recipe_id' => $recipe->id,
                        'servings' => $servings,
                        'scale' => $scale,
                        'amount' => $ingredient->amount,
                        'unit' => $ingredient->unit,
                        'name' => $ingredient->name,
                    ])
                    ->all()
            );
        });

        return back();
    }

    public function removeRecipe(Request $request, Recipe $recipe): RedirectResponse
    {
        $request->user()->shoppingListItems()->where('recipe_id', $recipe->id)->delete();

        return back();
    }

    public function addItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'string', 'max:50'],
            'unit' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->shoppingListItems()->create($validated);

        return back();
    }

    /**
     * Tick or untick rows. A merged line on the list sends all of its row ids.
     */
    public function check(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
            'is_checked' => ['required', 'boolean'],
        ]);

        $request->user()
            ->shoppingListItems()
            ->whereIn('id', $validated['ids'])
            ->update(['is_checked' => $validated['is_checked']]);

        return back();
    }

    /**
     * Show recipe rows that were left off as staples ("Add them anyway").
     */
    public function keepStaples(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $request->user()
            ->shoppingListItems()
            ->whereIn('id', $validated['ids'])
            ->update(['keep_staple' => true]);

        return back();
    }

    public function clearChecked(Request $request): RedirectResponse
    {
        $request->user()->shoppingListItems()->where('is_checked', true)->delete();

        return back();
    }
}

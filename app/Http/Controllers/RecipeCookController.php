<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecipeCookRequest;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class RecipeCookController extends Controller
{
    /**
     * Log that the recipe was cooked. A note from the finish screen is
     * appended to the recipe's own notes, so there is one place to read them.
     */
    public function store(StoreRecipeCookRequest $request, Recipe $recipe): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($recipe, $validated): void {
            $recipe->cooks()->create([
                'servings' => $validated['servings'] ?? null,
                'verdict' => $validated['verdict'] ?? null,
            ]);

            $note = trim($validated['note'] ?? '');

            if ($note !== '') {
                $recipe->update([
                    'notes' => trim(($recipe->notes ?? '')."\n\n".$note),
                ]);
            }
        });

        return to_route('recipes.show', $recipe);
    }
}

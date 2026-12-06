<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCookbookRequest;
use App\Http\Requests\UpdateCookbookRequest;
use App\Models\Cookbook;
use App\Models\Recipe;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CookbookController extends Controller
{
    /**
     * How many recipe photos make up a cookbook's cover on the index page.
     */
    private const COVER_IMAGE_COUNT = 3;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Cookbook::class);

        $cookbooks = $request->user()
            ->cookbooks()
            ->with('recipes.primaryImage')
            ->withCount('recipes')
            ->latest('updated_at')
            ->get()
            ->map(fn (Cookbook $cookbook): array => [
                'id' => $cookbook->id,
                'name' => $cookbook->name,
                'recipes_count' => $cookbook->recipes_count,
                'cover_images' => $cookbook->recipes
                    ->map(fn (Recipe $recipe): ?array => $recipe->primaryImage?->toPayload($recipe->title))
                    ->filter()
                    ->take(self::COVER_IMAGE_COUNT)
                    ->values()
                    ->all(),
                'updated_at' => $cookbook->updated_at,
            ])
            ->all();

        return Inertia::render('cookbooks/Index', [
            'cookbooks' => $cookbooks,
        ]);
    }

    public function store(StoreCookbookRequest $request): RedirectResponse
    {
        $cookbook = DB::transaction(function () use ($request): Cookbook {
            $validated = $request->validated();

            $cookbook = $request->user()->cookbooks()->create([
                'name' => $validated['name'],
            ]);

            $cookbook->recipes()->sync($validated['recipe_ids'] ?? []);

            return $cookbook;
        });

        return to_route('cookbooks.show', $cookbook);
    }

    public function show(Request $request, Cookbook $cookbook): Response
    {
        $this->authorize('view', $cookbook);

        return Inertia::render('cookbooks/Show', [
            'cookbook' => $this->cookbookData($cookbook),
            'availableRecipes' => $this->availableRecipes($request),
        ]);
    }

    public function update(UpdateCookbookRequest $request, Cookbook $cookbook): RedirectResponse
    {
        DB::transaction(function () use ($request, $cookbook): void {
            $validated = $request->validated();

            $cookbook->update([
                'name' => $validated['name'],
            ]);

            $cookbook->recipes()->sync($validated['recipe_ids'] ?? []);
        });

        return to_route('cookbooks.show', $cookbook);
    }

    public function destroy(Cookbook $cookbook): RedirectResponse
    {
        $this->authorize('delete', $cookbook);

        $cookbook->delete();

        return to_route('cookbooks.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function cookbookData(Cookbook $cookbook): array
    {
        $cookbook->load(['recipes' => fn (Relation $query) => $this->withSummaryData($query)]);

        return [
            'id' => $cookbook->id,
            'name' => $cookbook->name,
            'created_at' => $cookbook->created_at,
            'updated_at' => $cookbook->updated_at,
            'recipes' => $cookbook->recipes
                ->map(fn (Recipe $recipe): array => $this->recipeSummary($recipe))
                ->all(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function availableRecipes(Request $request): array
    {
        return $this->withSummaryData($request->user()->recipes())
            ->get()
            ->map(fn (Recipe $recipe): array => $this->recipeSummary($recipe))
            ->all();
    }

    /**
     * Eager load what recipeSummary() reads, newest first.
     *
     * @template TRelation of Relation
     *
     * @param  TRelation  $query
     * @return TRelation
     */
    private function withSummaryData(Relation $query): Relation
    {
        return $query
            ->with('primaryImage')
            ->withCount(['ingredients', 'steps'])
            ->latest('updated_at');
    }

    /**
     * @return array<string, mixed>
     */
    private function recipeSummary(Recipe $recipe): array
    {
        return [
            'id' => $recipe->id,
            'title' => $recipe->title,
            'description' => $recipe->description,
            'servings' => $recipe->servings,
            'prep_minutes' => $recipe->prep_minutes,
            'cook_minutes' => $recipe->cook_minutes,
            'status' => $recipe->status,
            'visibility' => $recipe->visibility,
            'ingredients_count' => $recipe->ingredients_count,
            'steps_count' => $recipe->steps_count,
            'primary_image' => $recipe->primaryImage?->toPayload($recipe->title),
            'updated_at' => $recipe->updated_at,
        ];
    }
}

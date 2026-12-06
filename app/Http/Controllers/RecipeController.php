<?php

namespace App\Http\Controllers;

use App\Actions\Recipes\DownloadRecipeImage;
use App\Actions\Recipes\ReadRecipeWithClaude;
use App\Actions\Recipes\SyncRecipePrimaryImage;
use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\Cookbook;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\RecipeStep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class RecipeController extends Controller
{
    public function __construct(
        private SyncRecipePrimaryImage $syncRecipePrimaryImage,
        private DownloadRecipeImage $downloadRecipeImage,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Recipe::class);

        $recipes = $request->user()
            ->recipes()
            ->with(['cookbooks:id,name', 'primaryImage'])
            ->withCount(['ingredients', 'steps'])
            ->latest('updated_at')
            ->get()
            ->map(fn (Recipe $recipe): array => [
                ...$this->recipeSummary($recipe),
                'ingredients_count' => $recipe->ingredients_count,
                'steps_count' => $recipe->steps_count,
            ])
            ->all();

        return Inertia::render('recipes/Index', [
            'recipes' => $recipes,
        ]);
    }

    public function create(Request $request, ReadRecipeWithClaude $claude): Response
    {
        $this->authorize('create', Recipe::class);

        return Inertia::render('recipes/Create', [
            'availableCookbooks' => $this->availableCookbooks($request),
            'importedRecipe' => $request->session()->get('importedRecipe'),
            'canReadPhotos' => $claude->isAvailable(),
        ]);
    }

    public function store(StoreRecipeRequest $request): RedirectResponse
    {
        $recipe = $this->persist($request, new Recipe(['user_id' => $request->user()->id]));

        return to_route('recipes.show', $recipe);
    }

    public function show(Request $request, Recipe $recipe): Response
    {
        $this->authorize('view', $recipe);

        return Inertia::render('recipes/Show', [
            'recipe' => $this->recipeData($recipe),
            'isOnShoppingList' => $request->user()->shoppingListItems()->where('recipe_id', $recipe->id)->exists(),
        ]);
    }

    /**
     * Full-screen, step-by-step cook mode for a recipe.
     */
    public function cook(Recipe $recipe): Response
    {
        $this->authorize('view', $recipe);

        return Inertia::render('recipes/Cook', [
            'recipe' => $this->recipeData($recipe),
        ]);
    }

    public function edit(Request $request, Recipe $recipe): Response
    {
        $this->authorize('update', $recipe);

        return Inertia::render('recipes/Edit', [
            'recipe' => $this->recipeData($recipe),
            'availableCookbooks' => $this->availableCookbooks($request),
        ]);
    }

    public function update(UpdateRecipeRequest $request, Recipe $recipe): RedirectResponse
    {
        $this->persist($request, $recipe);

        return to_route('recipes.edit', $recipe);
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        $this->authorize('delete', $recipe);

        DB::transaction(function () use ($recipe): void {
            $filesToDelete = $this->syncRecipePrimaryImage->filesForRecipe($recipe->load('images'));

            $recipe->delete();

            DB::afterCommit(fn () => $this->syncRecipePrimaryImage->cleanup($filesToDelete));
        });

        return to_route('recipes.index');
    }

    /**
     * Save the recipe with its ingredients, steps, cookbooks, and image in one transaction.
     *
     * Newly stored image files are removed again if anything fails; replaced files are
     * only deleted once the transaction has committed.
     */
    private function persist(StoreRecipeRequest|UpdateRecipeRequest $request, Recipe $recipe): Recipe
    {
        $validated = $request->validated();
        $storedFiles = [];

        // An imported recipe's cover arrives as a link; an upload always wins.
        $image = $request->file('image') ?? (filled($validated['image_url'] ?? null)
            ? $this->downloadRecipeImage->download($validated['image_url'])
            : null);

        try {
            return DB::transaction(function () use ($recipe, $validated, $image, &$storedFiles): Recipe {
                $recipe->fill($this->recipeAttributes($validated, $recipe))->save();

                $this->syncRecipeDetails($recipe, $validated);
                $recipe->cookbooks()->sync($validated['cookbook_ids'] ?? []);

                $imageSync = $this->syncRecipePrimaryImage->sync(
                    $recipe,
                    $image,
                    $validated['image_alt'] ?? null,
                    (bool) ($validated['remove_image'] ?? false),
                );

                $storedFiles = $imageSync['stored'];

                DB::afterCommit(fn () => $this->syncRecipePrimaryImage->cleanup($imageSync['deleted']));

                return $recipe;
            });
        } catch (Throwable $throwable) {
            $this->syncRecipePrimaryImage->cleanup($storedFiles);

            throw $throwable;
        } finally {
            if ($image !== null && $image !== $request->file('image')) {
                @unlink($image->getPathname());
            }
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function recipeAttributes(array $validated, Recipe $recipe): array
    {
        $isPublished = $validated['status'] === Recipe::STATUS_PUBLISHED;

        return [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'source_url' => $validated['source_url'] ?? null,
            'servings' => $validated['servings'] ?? null,
            'prep_minutes' => $validated['prep_minutes'] ?? null,
            'cook_minutes' => $validated['cook_minutes'] ?? null,
            'status' => $validated['status'],
            'visibility' => $validated['visibility'],
            'published_at' => $isPublished ? ($recipe->published_at ?? now()) : null,
        ];
    }

    /**
     * Replace the ingredients and steps with the submitted rows, keeping their order.
     *
     * @param  array<string, mixed>  $validated
     */
    private function syncRecipeDetails(Recipe $recipe, array $validated): void
    {
        $recipe->ingredients()->delete();
        $recipe->steps()->delete();

        $recipe->ingredients()->createMany(
            collect($validated['ingredients'])
                ->values()
                ->map(fn (array $ingredient, int $index): array => [
                    'position' => $index + 1,
                    'amount' => $ingredient['amount'] ?? null,
                    'unit' => $ingredient['unit'] ?? null,
                    'name' => $ingredient['name'],
                    'notes' => $ingredient['notes'] ?? null,
                ])
                ->all()
        );

        $recipe->steps()->createMany(
            collect($validated['steps'])
                ->values()
                ->map(fn (array $step, int $index): array => [
                    'position' => $index + 1,
                    'instruction' => $step['instruction'],
                ])
                ->all()
        );
    }

    /**
     * Fields shared by the recipe list and detail payloads.
     *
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
            'published_at' => $recipe->published_at,
            'updated_at' => $recipe->updated_at,
            'primary_image' => $recipe->primaryImage?->toPayload($recipe->title),
            'cookbooks' => $recipe->cookbooks
                ->map(fn (Cookbook $cookbook): array => [
                    'id' => $cookbook->id,
                    'name' => $cookbook->name,
                ])
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function recipeData(Recipe $recipe): array
    {
        $recipe->load(['ingredients', 'steps', 'cookbooks', 'primaryImage', 'latestCook']);
        $recipe->loadCount('cooks');

        return [
            ...$this->recipeSummary($recipe),
            'created_at' => $recipe->created_at,
            'notes' => $recipe->notes,
            'source_url' => $recipe->source_url,
            'cooks_count' => $recipe->cooks_count,
            'last_cook' => $recipe->latestCook ? [
                'verdict' => $recipe->latestCook->verdict,
                'cooked_at' => $recipe->latestCook->created_at,
            ] : null,
            'ingredients' => $recipe->ingredients
                ->map(fn (RecipeIngredient $ingredient): array => [
                    'id' => $ingredient->id,
                    'position' => $ingredient->position,
                    'amount' => $ingredient->amount,
                    'unit' => $ingredient->unit,
                    'name' => $ingredient->name,
                    'notes' => $ingredient->notes,
                ])
                ->all(),
            'steps' => $recipe->steps
                ->map(fn (RecipeStep $step): array => [
                    'id' => $step->id,
                    'position' => $step->position,
                    'instruction' => $step->instruction,
                ])
                ->all(),
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function availableCookbooks(Request $request): array
    {
        return $request->user()
            ->cookbooks()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Cookbook $cookbook): array => [
                'id' => $cookbook->id,
                'name' => $cookbook->name,
            ])
            ->all();
    }
}

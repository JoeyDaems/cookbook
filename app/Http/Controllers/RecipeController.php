<?php

namespace App\Http\Controllers;

use App\Actions\Recipes\SyncRecipePrimaryImage;
use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\Cookbook;
use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class RecipeController extends Controller
{
    public function __construct(
        private SyncRecipePrimaryImage $syncRecipePrimaryImage,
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
            ->map(fn (Recipe $recipe): array => $this->recipeListData($recipe))
            ->all();

        return Inertia::render('recipes/Index', [
            'recipes' => $recipes,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Recipe::class);

        return Inertia::render('recipes/Create', [
            'availableCookbooks' => $this->availableCookbooks(request()),
        ]);
    }

    public function store(StoreRecipeRequest $request): RedirectResponse
    {
        $storedFiles = [];
        $filesToDelete = [];

        try {
            $recipe = DB::transaction(function () use ($request, &$storedFiles, &$filesToDelete): Recipe {
                $validated = $request->validated();

                $recipe = $request->user()->recipes()->create(
                    $this->recipeAttributes($validated)
                );

                $this->syncRecipeDetails($recipe, $validated);
                $recipe->cookbooks()->sync($validated['cookbook_ids'] ?? []);

                $imageSync = $this->syncRecipePrimaryImage->sync(
                    $recipe,
                    $request->file('image'),
                    $validated['image_alt'] ?? null,
                    (bool) ($validated['remove_image'] ?? false),
                );

                $storedFiles = $imageSync['stored'];
                $filesToDelete = $imageSync['deleted'];

                DB::afterCommit(fn () => $this->syncRecipePrimaryImage->cleanup($filesToDelete));

                return $recipe;
            });
        } catch (Throwable $throwable) {
            $this->syncRecipePrimaryImage->cleanup($storedFiles);

            throw $throwable;
        }

        return to_route('recipes.edit', $recipe);
    }

    public function show(Recipe $recipe): Response
    {
        $this->authorize('view', $recipe);

        $recipe->load(['ingredients', 'steps', 'cookbooks', 'primaryImage']);

        return Inertia::render('recipes/Show', [
            'recipe' => $this->recipeData($recipe),
        ]);
    }

    public function edit(Recipe $recipe): Response
    {
        $this->authorize('update', $recipe);

        $recipe->load(['ingredients', 'steps', 'cookbooks', 'primaryImage']);

        return Inertia::render('recipes/Edit', [
            'recipe' => $this->recipeData($recipe),
            'availableCookbooks' => $this->availableCookbooks(request()),
        ]);
    }

    public function update(UpdateRecipeRequest $request, Recipe $recipe): RedirectResponse
    {
        $this->authorize('update', $recipe);

        $storedFiles = [];
        $filesToDelete = [];

        try {
            DB::transaction(function () use ($request, $recipe, &$storedFiles, &$filesToDelete): void {
                $validated = $request->validated();

                $recipe->update($this->recipeAttributes($validated, $recipe));
                $this->syncRecipeDetails($recipe, $validated);
                $recipe->cookbooks()->sync($validated['cookbook_ids'] ?? []);

                $imageSync = $this->syncRecipePrimaryImage->sync(
                    $recipe,
                    $request->file('image'),
                    $validated['image_alt'] ?? null,
                    (bool) ($validated['remove_image'] ?? false),
                );

                $storedFiles = $imageSync['stored'];
                $filesToDelete = $imageSync['deleted'];

                DB::afterCommit(fn () => $this->syncRecipePrimaryImage->cleanup($filesToDelete));
            });
        } catch (Throwable $throwable) {
            $this->syncRecipePrimaryImage->cleanup($storedFiles);

            throw $throwable;
        }

        return to_route('recipes.edit', $recipe);
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        $this->authorize('delete', $recipe);

        DB::transaction(function () use ($recipe): void {
            $recipe->load('images');

            $filesToDelete = $this->syncRecipePrimaryImage->filesForRecipe($recipe);

            $recipe->delete();

            DB::afterCommit(fn () => $this->syncRecipePrimaryImage->cleanup($filesToDelete));
        });

        return to_route('recipes.index');
    }

    private function recipeListData(Recipe $recipe): array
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
            'ingredients_count' => $recipe->ingredients_count,
            'steps_count' => $recipe->steps_count,
            'primary_image' => $this->imageData($recipe->primaryImage, $recipe->title),
            'cookbooks' => $recipe->cookbooks
                ->map(fn (Cookbook $cookbook): array => [
                    'id' => $cookbook->id,
                    'name' => $cookbook->name,
                ])
                ->all(),
            'updated_at' => $recipe->updated_at,
        ];
    }

    private function recipeAttributes(array $validated, ?Recipe $recipe = null): array
    {
        $status = $validated['status'];

        return [
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'servings' => $validated['servings'] ?: null,
            'prep_minutes' => $validated['prep_minutes'] ?: null,
            'cook_minutes' => $validated['cook_minutes'] ?: null,
            'status' => $status,
            'visibility' => $validated['visibility'],
            'published_at' => $status === Recipe::STATUS_PUBLISHED
                ? $recipe?->published_at ?? now()
                : null,
        ];
    }

    private function syncRecipeDetails(Recipe $recipe, array $validated): void
    {
        $recipe->ingredients()->delete();
        $recipe->steps()->delete();

        $recipe->ingredients()->createMany(
            collect($validated['ingredients'])
                ->values()
                ->map(fn (array $ingredient, int $index): array => [
                    'position' => $index + 1,
                    'amount' => $ingredient['amount'] ?: null,
                    'unit' => $ingredient['unit'] ?: null,
                    'name' => $ingredient['name'],
                    'notes' => $ingredient['notes'] ?: null,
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

    private function recipeData(Recipe $recipe): array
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
            'created_at' => $recipe->created_at,
            'updated_at' => $recipe->updated_at,
            'primary_image' => $this->imageData($recipe->primaryImage, $recipe->title),
            'cookbooks' => $recipe->cookbooks
                ->map(fn (Cookbook $cookbook): array => [
                    'id' => $cookbook->id,
                    'name' => $cookbook->name,
                ])
                ->all(),
            'ingredients' => $recipe->ingredients
                ->map(fn ($ingredient): array => [
                    'id' => $ingredient->id,
                    'position' => $ingredient->position,
                    'amount' => $ingredient->amount,
                    'unit' => $ingredient->unit,
                    'name' => $ingredient->name,
                    'notes' => $ingredient->notes,
                ])
                ->all(),
            'steps' => $recipe->steps
                ->map(fn ($step): array => [
                    'id' => $step->id,
                    'position' => $step->position,
                    'instruction' => $step->instruction,
                ])
                ->all(),
        ];
    }

    private function availableCookbooks(Request $request): array
    {
        return $request->user()
            ->cookbooks()
            ->orderBy('name')
            ->get()
            ->map(fn (Cookbook $cookbook): array => [
                'id' => $cookbook->id,
                'name' => $cookbook->name,
            ])
            ->all();
    }

    private function imageData(?RecipeImage $image, string $fallbackAlt): ?array
    {
        if (! $image instanceof RecipeImage) {
            return null;
        }

        return [
            'id' => $image->id,
            'url' => $this->storageUrl($image->disk, $image->path),
            'thumb_url' => $this->storageUrl($image->disk, $image->thumb_path),
            'alt' => $image->alt ?: $fallbackAlt,
            'width' => $image->width,
            'height' => $image->height,
        ];
    }

    private function storageUrl(string $disk, string $path): string
    {
        if ($disk === 'public') {
            return '/storage/'.ltrim($path, '/');
        }

        return Storage::disk($disk)->url($path);
    }
}

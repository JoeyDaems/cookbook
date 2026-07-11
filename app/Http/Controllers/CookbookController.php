<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCookbookRequest;
use App\Http\Requests\UpdateCookbookRequest;
use App\Models\Cookbook;
use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CookbookController extends Controller
{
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
                    ->map(fn (Recipe $recipe): ?array => $this->imageData($recipe->primaryImage, $recipe->title))
                    ->filter()
                    ->take(3)
                    ->values()
                    ->all(),
                'updated_at' => $cookbook->updated_at,
            ])
            ->all();

        return Inertia::render('cookbooks/Index', [
            'cookbooks' => $cookbooks,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Cookbook::class);

        return Inertia::render('cookbooks/Create', [
            'availableRecipes' => $this->availableRecipes($request),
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

        return to_route('cookbooks.edit', $cookbook);
    }

    public function show(Cookbook $cookbook): Response
    {
        $this->authorize('view', $cookbook);

        $cookbook->load([
            'recipes' => fn ($query) => $query
                ->with('primaryImage')
                ->withCount(['ingredients', 'steps'])
                ->latest('updated_at'),
        ]);

        return Inertia::render('cookbooks/Show', [
            'cookbook' => $this->cookbookData($cookbook),
        ]);
    }

    public function edit(Request $request, Cookbook $cookbook): Response
    {
        $this->authorize('update', $cookbook);

        $cookbook->load([
            'recipes' => fn ($query) => $query
                ->withCount(['ingredients', 'steps'])
                ->latest('updated_at'),
        ]);

        return Inertia::render('cookbooks/Edit', [
            'cookbook' => $this->cookbookData($cookbook),
            'availableRecipes' => $this->availableRecipes($request),
        ]);
    }

    public function update(UpdateCookbookRequest $request, Cookbook $cookbook): RedirectResponse
    {
        $this->authorize('update', $cookbook);

        DB::transaction(function () use ($request, $cookbook): void {
            $validated = $request->validated();

            $cookbook->update([
                'name' => $validated['name'],
            ]);

            $cookbook->recipes()->sync($validated['recipe_ids'] ?? []);
        });

        return to_route('cookbooks.edit', $cookbook);
    }

    public function destroy(Cookbook $cookbook): RedirectResponse
    {
        $this->authorize('delete', $cookbook);

        $cookbook->delete();

        return to_route('cookbooks.index');
    }

    private function cookbookData(Cookbook $cookbook): array
    {
        return [
            'id' => $cookbook->id,
            'name' => $cookbook->name,
            'created_at' => $cookbook->created_at,
            'updated_at' => $cookbook->updated_at,
            'recipes' => $cookbook->recipes
                ->map(fn (Recipe $recipe): array => [
                    'id' => $recipe->id,
                    'title' => $recipe->title,
                    'description' => $recipe->description,
                    'status' => $recipe->status,
                    'visibility' => $recipe->visibility,
                    'ingredients_count' => $recipe->ingredients_count,
                    'steps_count' => $recipe->steps_count,
                    'primary_image' => $this->imageData($recipe->primaryImage, $recipe->title),
                    'updated_at' => $recipe->updated_at,
                ])
                ->all(),
        ];
    }

    private function availableRecipes(Request $request): array
    {
        return $request->user()
            ->recipes()
            ->with('primaryImage')
            ->withCount(['ingredients', 'steps'])
            ->latest('updated_at')
            ->get()
            ->map(fn (Recipe $recipe): array => [
                'id' => $recipe->id,
                'title' => $recipe->title,
                'description' => $recipe->description,
                'status' => $recipe->status,
                'visibility' => $recipe->visibility,
                'ingredients_count' => $recipe->ingredients_count,
                'steps_count' => $recipe->steps_count,
                'primary_image' => $this->imageData($recipe->primaryImage, $recipe->title),
                'updated_at' => $recipe->updated_at,
            ])
            ->all();
    }

    private function imageData(?RecipeImage $image, string $fallbackAlt): ?array
    {
        if ($image === null) {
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

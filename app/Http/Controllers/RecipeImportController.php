<?php

namespace App\Http\Controllers;

use App\Actions\Recipes\ReadRecipeFromUrl;
use App\Actions\Recipes\ReadRecipeWithClaude;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;

class RecipeImportController extends Controller
{
    /**
     * Read a recipe from a link and open it in the editor, ready to check and save.
     */
    public function store(Request $request, ReadRecipeFromUrl $reader): RedirectResponse
    {
        $this->authorize('create', Recipe::class);

        $validated = $request->validate([
            'url' => ['required', 'url:http,https', 'max:2048'],
        ]);

        return $this->openInEditor(
            $reader->read($validated['url']),
            'url',
            "We couldn't find a recipe on that page. You can still paste it in by hand.",
        );
    }

    /**
     * Read a recipe from a photo of a page or card.
     */
    public function storePhoto(Request $request, ReadRecipeWithClaude $reader): RedirectResponse
    {
        $this->authorize('create', Recipe::class);

        $validated = $request->validate([
            'photo' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp'])->max('5mb')],
        ]);

        return $this->openInEditor(
            $reader->fromPhoto($validated['photo']),
            'photo',
            "We couldn't read a recipe in that photo. Try one that's sharper, with the whole page in view.",
        );
    }

    /**
     * Read a recipe from text pasted from anywhere: an email, a note, a message.
     */
    public function storeText(Request $request, ReadRecipeWithClaude $reader): RedirectResponse
    {
        $this->authorize('create', Recipe::class);

        $validated = $request->validate([
            'text' => ['required', 'string', 'max:20000'],
        ]);

        return $this->openInEditor(
            $reader->fromText($validated['text']),
            'text',
            "We couldn't find a recipe in that text. You can still type it in by hand.",
        );
    }

    /**
     * Open the editor filled in with what was read, noting where it came from
     * ("url", "photo" or "text"), or explain on the field why nothing was found.
     *
     * @param  array<string, mixed>|null  $recipe
     */
    private function openInEditor(?array $recipe, string $field, string $failure): RedirectResponse
    {
        if ($recipe === null) {
            throw ValidationException::withMessages([$field => $failure]);
        }

        return to_route('recipes.create')->with('importedRecipe', [...$recipe, 'read_from' => $field]);
    }
}

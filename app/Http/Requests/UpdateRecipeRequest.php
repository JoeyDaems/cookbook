<?php

namespace App\Http\Requests;

use App\Concerns\RecipeValidationRules;
use App\Models\Recipe;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRecipeRequest extends FormRequest
{
    use RecipeValidationRules;

    public function authorize(): bool
    {
        $recipe = $this->route('recipe');

        return $recipe instanceof Recipe && ($this->user()?->can('update', $recipe) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->recipeRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->recipeMessages();
    }
}

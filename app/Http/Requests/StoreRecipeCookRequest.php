<?php

namespace App\Http\Requests;

use App\Models\Recipe;
use App\Models\RecipeCook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecipeCookRequest extends FormRequest
{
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
        return [
            'servings' => ['nullable', 'integer', 'min:1', 'max:99'],
            'verdict' => ['nullable', 'string', Rule::in(RecipeCook::VERDICTS)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

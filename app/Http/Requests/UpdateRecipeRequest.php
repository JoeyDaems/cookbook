<?php

namespace App\Http\Requests;

use App\Models\Recipe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UpdateRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $recipe = $this->route('recipe');

        return $recipe instanceof Recipe
            ? $this->user()?->can('update', $recipe) ?? false
            : false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'servings' => ['nullable', 'integer', 'min:1', 'max:99'],
            'prep_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'cook_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'status' => ['required', 'string', Rule::in(Recipe::STATUSES)],
            'visibility' => ['required', 'string', Rule::in(Recipe::VISIBILITIES)],
            'image' => ['nullable', File::image()->max('5mb')],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'remove_image' => ['nullable', 'boolean'],
            'cookbook_ids' => ['array'],
            'cookbook_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('cookbooks', 'id')->where(
                    fn ($query) => $query->where('user_id', $this->user()?->id)
                ),
            ],
            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.amount' => ['nullable', 'string', 'max:50'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:50'],
            'ingredients.*.name' => ['required', 'string', 'max:255'],
            'ingredients.*.notes' => ['nullable', 'string', 'max:255'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.instruction' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Give your recipe a title.',
            'ingredients.required' => 'Add at least one ingredient.',
            'ingredients.min' => 'Add at least one ingredient.',
            'ingredients.*.name.required' => 'Each ingredient needs a name.',
            'cookbook_ids.*.exists' => 'Select only cookbooks from your own library.',
            'steps.required' => 'Add at least one step.',
            'steps.min' => 'Add at least one step.',
            'steps.*.instruction.required' => 'Each step needs an instruction.',
        ];
    }
}

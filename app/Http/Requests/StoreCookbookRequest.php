<?php

namespace App\Http\Requests;

use App\Models\Cookbook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCookbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Cookbook::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'recipe_ids' => ['array'],
            'recipe_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('recipes', 'id')->where(
                    fn ($query) => $query->where('user_id', $this->user()?->id)
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Give your cookbook a name.',
            'recipe_ids.*.exists' => 'Select only recipes from your own library.',
        ];
    }
}

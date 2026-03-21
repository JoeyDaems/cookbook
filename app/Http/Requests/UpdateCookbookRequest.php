<?php

namespace App\Http\Requests;

use App\Models\Cookbook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCookbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cookbook = $this->route('cookbook');

        return $cookbook instanceof Cookbook
            ? $this->user()?->can('update', $cookbook) ?? false
            : false;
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

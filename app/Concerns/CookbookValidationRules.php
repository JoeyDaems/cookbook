<?php

namespace App\Concerns;

use Illuminate\Validation\Rule;

trait CookbookValidationRules
{
    /**
     * Get the validation rules shared by cookbook create and update requests.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function cookbookRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'recipe_ids' => ['array'],
            'recipe_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('recipes', 'id')->where('user_id', $this->user()?->id),
            ],
        ];
    }

    /**
     * Get the custom validation messages for cookbook requests.
     *
     * @return array<string, string>
     */
    protected function cookbookMessages(): array
    {
        return [
            'name.required' => 'Give your cookbook a name.',
            'recipe_ids.*.exists' => 'Select only recipes from your own library.',
        ];
    }
}

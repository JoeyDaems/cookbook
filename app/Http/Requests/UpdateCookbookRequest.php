<?php

namespace App\Http\Requests;

use App\Concerns\CookbookValidationRules;
use App\Models\Cookbook;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCookbookRequest extends FormRequest
{
    use CookbookValidationRules;

    public function authorize(): bool
    {
        $cookbook = $this->route('cookbook');

        return $cookbook instanceof Cookbook && ($this->user()?->can('update', $cookbook) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->cookbookRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->cookbookMessages();
    }
}

<?php

namespace App\Http\Requests;

use App\Concerns\CookbookValidationRules;
use App\Models\Cookbook;
use Illuminate\Foundation\Http\FormRequest;

class StoreCookbookRequest extends FormRequest
{
    use CookbookValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Cookbook::class) ?? false;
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

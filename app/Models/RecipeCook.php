<?php

namespace App\Models;

use Database\Factories\RecipeCookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One time a recipe was cooked, logged from the finish screen of cook mode.
 */
#[Fillable([
    'recipe_id',
    'servings',
    'verdict',
])]
class RecipeCook extends Model
{
    public const VERDICT_AGAIN = 'again';

    public const VERDICT_TWEAKS = 'tweaks';

    public const VERDICTS = [
        self::VERDICT_AGAIN,
        self::VERDICT_TWEAKS,
    ];

    /** @use HasFactory<RecipeCookFactory> */
    use HasFactory;

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    protected function casts(): array
    {
        return [
            'servings' => 'integer',
        ];
    }
}

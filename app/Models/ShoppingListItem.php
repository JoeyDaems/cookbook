<?php

namespace App\Models;

use Database\Factories\ShoppingListItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row on a user's shopping list: either an ingredient copied from a
 * recipe (with the scale for the servings picked) or something typed in.
 * Matching rows are merged for display on the client, and recipe rows for
 * the user's staples are left off unless `keep_staple` says to show them.
 */
#[Fillable([
    'recipe_id',
    'servings',
    'scale',
    'amount',
    'unit',
    'name',
    'is_checked',
])]
class ShoppingListItem extends Model
{
    /** @use HasFactory<ShoppingListItemFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    protected function casts(): array
    {
        return [
            'servings' => 'integer',
            'scale' => 'float',
            'is_checked' => 'boolean',
            'keep_staple' => 'boolean',
        ];
    }
}

<?php

namespace App\Models;

use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'title',
    'description',
    'notes',
    'source_url',
    'servings',
    'prep_minutes',
    'cook_minutes',
    'status',
    'visibility',
    'published_at',
])]
class Recipe extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const VISIBILITY_PRIVATE = 'private';

    public const VISIBILITY_PUBLIC = 'public';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
    ];

    public const VISIBILITIES = [
        self::VISIBILITY_PRIVATE,
        self::VISIBILITY_PUBLIC,
    ];

    /** @use HasFactory<RecipeFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class)->orderBy('position');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(RecipeStep::class)->orderBy('position');
    }

    public function cookbooks(): BelongsToMany
    {
        return $this->belongsToMany(Cookbook::class);
    }

    public function cooks(): HasMany
    {
        return $this->hasMany(RecipeCook::class);
    }

    public function latestCook(): HasOne
    {
        return $this->hasOne(RecipeCook::class)->latestOfMany();
    }

    public function images(): HasMany
    {
        return $this->hasMany(RecipeImage::class)->orderBy('position');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(RecipeImage::class)->where('is_primary', true);
    }

    protected function casts(): array
    {
        return [
            'servings' => 'integer',
            'prep_minutes' => 'integer',
            'cook_minutes' => 'integer',
            'published_at' => 'datetime',
        ];
    }
}

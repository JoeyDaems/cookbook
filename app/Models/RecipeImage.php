<?php

namespace App\Models;

use Database\Factories\RecipeImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'recipe_id',
    'disk',
    'path',
    'thumb_path',
    'alt',
    'mime_type',
    'size',
    'width',
    'height',
    'position',
    'is_primary',
])]
class RecipeImage extends Model
{
    /** @use HasFactory<RecipeImageFactory> */
    use HasFactory;

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * Shape the image for the frontend, falling back to the recipe title for alt text.
     *
     * @return array{id: int, url: string, thumb_url: string, alt: string, width: int, height: int}
     */
    public function toPayload(string $fallbackAlt): array
    {
        return [
            'id' => $this->id,
            'url' => $this->storageUrl($this->path),
            'thumb_url' => $this->storageUrl($this->thumb_path),
            'alt' => $this->alt ?: $fallbackAlt,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }

    /**
     * Public-disk URLs stay relative so they work regardless of APP_URL.
     */
    private function storageUrl(string $path): string
    {
        if ($this->disk === 'public') {
            return '/storage/'.ltrim($path, '/');
        }

        return Storage::disk($this->disk)->url($path);
    }

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'position' => 'integer',
            'is_primary' => 'boolean',
        ];
    }
}

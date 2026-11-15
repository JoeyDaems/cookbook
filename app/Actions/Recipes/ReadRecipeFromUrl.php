<?php

namespace App\Actions\Recipes;

use App\Concerns\GuardsPublicUrls;
use DateInterval;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Reads a recipe from a web page through the schema.org Recipe data
 * (JSON-LD) that most recipe sites publish for search engines, so the life
 * story and the ads never come along.
 */
class ReadRecipeFromUrl
{
    use GuardsPublicUrls;

    /**
     * @return array{title: string, description: ?string, servings: ?int, prep_minutes: ?int, cook_minutes: ?int, ingredients: list<string>, steps: list<string>, image_url: ?string, source_url: string}|null
     */
    public function read(string $url): ?array
    {
        if (! $this->isPublicUrl($url)) {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; CookbookImporter/1.0)'])
                ->get($url);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $recipe = $this->findRecipe($response->body());

        if ($recipe === null || $this->text($recipe['name'] ?? null) === null) {
            return null;
        }

        return [
            'title' => $this->text($recipe['name']),
            'description' => $this->text($recipe['description'] ?? null),
            'servings' => $this->servings($recipe['recipeYield'] ?? null),
            'prep_minutes' => $this->minutes($recipe['prepTime'] ?? null),
            'cook_minutes' => $this->minutes($recipe['cookTime'] ?? null),
            'ingredients' => $this->lines($recipe['recipeIngredient'] ?? []),
            'steps' => $this->steps($recipe['recipeInstructions'] ?? []),
            'image_url' => $this->imageUrl($recipe['image'] ?? null),
            'source_url' => $url,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRecipe(string $html): ?array
    {
        preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $matches);

        foreach ($matches[1] as $json) {
            $recipe = $this->recipeIn(json_decode(html_entity_decode(trim($json)), true));

            if ($recipe !== null) {
                return $recipe;
            }
        }

        return null;
    }

    /**
     * Find the Recipe node in JSON-LD, which may be a list or wrapped in an @graph.
     *
     * @return array<string, mixed>|null
     */
    private function recipeIn(mixed $node): ?array
    {
        if (! is_array($node)) {
            return null;
        }

        if (in_array('Recipe', (array) ($node['@type'] ?? []), true)) {
            return $node;
        }

        foreach (array_is_list($node) ? $node : (array) ($node['@graph'] ?? []) as $child) {
            $recipe = $this->recipeIn($child);

            if ($recipe !== null) {
                return $recipe;
            }
        }

        return null;
    }

    /**
     * Steps arrive as one string, a list of strings, HowToSteps, or
     * HowToSections that hold more steps.
     *
     * @return list<string>
     */
    private function steps(mixed $instructions): array
    {
        if (is_string($instructions)) {
            return $this->lines(preg_split('/\R+/', $instructions) ?: []);
        }

        $steps = [];

        foreach ((array) $instructions as $instruction) {
            $steps = [...$steps, ...match (true) {
                is_array($instruction) && isset($instruction['itemListElement']) => $this->steps($instruction['itemListElement']),
                is_array($instruction) => $this->lines([$instruction['text'] ?? $instruction['name'] ?? null]),
                default => $this->lines([$instruction]),
            }];
        }

        return $steps;
    }

    /**
     * @param  array<int, mixed>  $values
     * @return list<string>
     */
    private function lines(mixed $values): array
    {
        return array_values(array_filter(array_map($this->text(...), (array) $values)));
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5)) ?? '');

        return $text === '' ? null : $text;
    }

    /**
     * The first photo, given as a URL, a list of URLs, or ImageObjects.
     */
    private function imageUrl(mixed $image): ?string
    {
        $first = is_array($image) && array_is_list($image) ? ($image[0] ?? null) : $image;
        $url = is_array($first) ? ($first['url'] ?? null) : $first;

        return is_string($url) && preg_match('#^https?://#i', $url) ? $url : null;
    }

    /**
     * "4", "4 servings", ["4", "4 servings"] or 4 → 4.
     */
    private function servings(mixed $yield): ?int
    {
        foreach ((array) $yield as $value) {
            if (preg_match('/\d+/', (string) $value, $match)) {
                $servings = (int) $match[0];

                return $servings >= 1 && $servings <= 99 ? $servings : null;
            }
        }

        return null;
    }

    /**
     * ISO 8601 durations like "PT1H15M" → 75.
     */
    private function minutes(mixed $duration): ?int
    {
        if (! is_string($duration) || $duration === '') {
            return null;
        }

        try {
            $interval = new DateInterval(preg_replace('/\.\d+/', '', $duration) ?? $duration);
        } catch (Exception) {
            return null;
        }

        $minutes = $interval->d * 1440 + $interval->h * 60 + $interval->i;

        return $minutes > 0 && $minutes <= 1440 ? $minutes : null;
    }
}

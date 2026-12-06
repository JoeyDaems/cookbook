<?php

namespace App\Actions\Recipes;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Illuminate\Http\UploadedFile;

/**
 * Reads a recipe from a photo (a cookbook page, a handwritten card) or from
 * pasted text by asking Claude to transcribe it into our draft shape.
 *
 * Only the photo or text is sent to Anthropic; nothing about the user.
 * Needs ANTHROPIC_API_KEY; see `isAvailable()`. The SDK client is bound in
 * AppServiceProvider.
 */
class ReadRecipeWithClaude
{
    private const PROMPT = <<<'PROMPT'
        Transcribe the recipe in this %s into the given JSON shape, faithfully: keep the author's wording, quantities and units, and fix only obvious scanning errors.

        - ingredients: one line per ingredient, written the way you'd say it ("2 tbsp olive oil, divided"). Leave out section headings.
        - steps: one instruction per step, without numbering.
        - servings, prep_minutes, cook_minutes: only when stated; otherwise null.
        - description: a sentence from the recipe's own introduction if it has one; otherwise null.
        - If there is no recipe here, set is_recipe to false and leave the rest empty.
        PROMPT;

    public function isAvailable(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * @return array{title: string, description: ?string, servings: ?int, prep_minutes: ?int, cook_minutes: ?int, ingredients: list<string>, steps: list<string>, image_url: null, source_url: null}|null
     */
    public function fromPhoto(UploadedFile $photo): ?array
    {
        return $this->read([
            [
                'type' => 'image',
                'source' => [
                    'type' => 'base64',
                    'media_type' => $photo->getMimeType(),
                    'data' => base64_encode($photo->getContent()),
                ],
            ],
            ['type' => 'text', 'text' => sprintf(self::PROMPT, 'photo')],
        ]);
    }

    /**
     * @return array{title: string, description: ?string, servings: ?int, prep_minutes: ?int, cook_minutes: ?int, ingredients: list<string>, steps: list<string>, image_url: null, source_url: null}|null
     */
    public function fromText(string $text): ?array
    {
        return $this->read([
            ['type' => 'text', 'text' => "<recipe>\n{$text}\n</recipe>"],
            ['type' => 'text', 'text' => sprintf(self::PROMPT, 'text')],
        ]);
    }

    /**
     * Returns null when Claude can't be reached, declines, or finds no recipe.
     *
     * @param  list<array<string, mixed>>  $content
     * @return array<string, mixed>|null
     */
    private function read(array $content): ?array
    {
        if (! $this->isAvailable()) {
            return null;
        }

        try {
            $message = app(Client::class)->beta->messages->create(
                model: config('services.anthropic.model'),
                maxTokens: 16000,
                messages: [['role' => 'user', 'content' => $content]],
                outputConfig: [
                    'effort' => 'medium',
                    'format' => ['type' => 'json_schema', 'schema' => $this->schema()],
                ],
                // Lets the API retry on another model if this one declines.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (APIConnectionException) {
            return null;
        } catch (APIStatusException $exception) {
            // A bad key or request is ours to fix, so it's reported; the user just sees "couldn't read".
            report($exception);

            return null;
        }

        if ($message->stopReason !== 'end_turn') {
            return null;
        }

        $text = collect($message->content)->firstWhere('type', 'text')?->text;
        $recipe = is_string($text) ? json_decode($text, true) : null;

        if (! is_array($recipe) || ! ($recipe['is_recipe'] ?? false) || blank($recipe['title'] ?? null)) {
            return null;
        }

        return [
            'title' => trim($recipe['title']),
            'description' => filled($recipe['description'] ?? null) ? trim($recipe['description']) : null,
            'servings' => $this->between($recipe['servings'] ?? null, 1, 99),
            'prep_minutes' => $this->between($recipe['prep_minutes'] ?? null, 1, 1440),
            'cook_minutes' => $this->between($recipe['cook_minutes'] ?? null, 1, 1440),
            'ingredients' => $this->lines($recipe['ingredients'] ?? []),
            'steps' => $this->lines($recipe['steps'] ?? []),
            'image_url' => null,
            'source_url' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        $nullableInteger = ['type' => ['integer', 'null']];
        $lines = ['type' => 'array', 'items' => ['type' => 'string']];

        return [
            'type' => 'object',
            'properties' => [
                'is_recipe' => ['type' => 'boolean'],
                'title' => ['type' => 'string'],
                'description' => ['type' => ['string', 'null']],
                'servings' => $nullableInteger,
                'prep_minutes' => $nullableInteger,
                'cook_minutes' => $nullableInteger,
                'ingredients' => $lines,
                'steps' => $lines,
            ],
            'required' => ['is_recipe', 'title', 'description', 'servings', 'prep_minutes', 'cook_minutes', 'ingredients', 'steps'],
            'additionalProperties' => false,
        ];
    }

    private function between(mixed $value, int $min, int $max): ?int
    {
        return is_int($value) && $value >= $min && $value <= $max ? $value : null;
    }

    /**
     * @return list<string>
     */
    private function lines(mixed $values): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $line): string => is_string($line) ? trim($line) : '',
            (array) $values,
        )));
    }
}

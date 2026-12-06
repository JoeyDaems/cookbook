<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Models\User;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

class RecipeImportWithClaudeTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{request: RequestInterface}> */
    private array $sentToClaude = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.model' => 'claude-opus-5-5']);
    }

    public function test_a_photo_is_read_into_the_editor_without_sending_who_took_it()
    {
        $user = User::factory()->create(['email' => 'cook@example.com']);

        $this->claudeSays([
            'is_recipe' => true,
            'title' => "Nan's scones",
            'description' => null,
            'servings' => 8,
            'prep_minutes' => 10,
            'cook_minutes' => 0,
            'ingredients' => ['225 g self-raising flour', ' 55 g butter ', ''],
            'steps' => ['Rub the butter into the flour.', 'Bake.'],
        ]);

        $this->actingAs($user)
            ->post(route('recipes.import.photo'), ['photo' => UploadedFile::fake()->image('card.jpg')])
            ->assertRedirect(route('recipes.create'));

        $this->assertCount(1, $this->sentToClaude);
        $request = $this->sentToClaude[0]['request'];
        $body = (string) $request->getBody();
        $payload = json_decode($body, true);

        $this->assertSame('Bearer test-key', $request->getHeaderLine('Authorization'));
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $request->getHeaderLine('anthropic-beta'));
        $this->assertSame('claude-opus-5-5', $payload['model']);
        $this->assertSame('default', $payload['fallbacks']);
        $this->assertSame('image/jpeg', $payload['messages'][0]['content'][0]['source']['media_type']);
        $this->assertStringNotContainsString('cook@example.com', $body);

        $this->actingAs($user)
            ->get(route('recipes.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('canReadPhotos', true)
                ->where('importedRecipe', [
                    'title' => "Nan's scones",
                    'description' => null,
                    'servings' => 8,
                    'prep_minutes' => 10,
                    'cook_minutes' => null,
                    'ingredients' => ['225 g self-raising flour', '55 g butter'],
                    'steps' => ['Rub the butter into the flour.', 'Bake.'],
                    'image_url' => null,
                    'source_url' => null,
                    'read_from' => 'photo',
                ])
            );
    }

    public function test_text_without_a_recipe_explains_itself()
    {
        $this->claudeSays([
            'is_recipe' => false,
            'title' => '',
            'description' => null,
            'servings' => null,
            'prep_minutes' => null,
            'cook_minutes' => null,
            'ingredients' => [],
            'steps' => [],
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('recipes.import.text'), ['text' => 'See you on Sunday!'])
            ->assertSessionHasErrors('text');
    }

    public function test_photo_and_text_reading_is_off_without_an_api_key()
    {
        config(['services.anthropic.key' => null]);
        $this->claudeSays([]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('recipes.import.text'), ['text' => '2 eggs. Whisk.'])
            ->assertSessionHasErrors('text');

        $this->assertSame([], $this->sentToClaude);

        $this->actingAs($user)
            ->get(route('recipes.create'))
            ->assertInertia(fn (Assert $page) => $page->where('canReadPhotos', false));
    }

    public function test_one_address_gets_fifty_reads_a_day_however_many_accounts_it_uses()
    {
        config(['services.anthropic.key' => null]);
        $accounts = User::factory()->count(6)->create();

        foreach ($accounts->take(5) as $user) {
            for ($read = 0; $read < 10; $read++) {
                $this->actingAs($user)
                    ->post(route('recipes.import.text'), ['text' => '2 eggs. Whisk.'])
                    ->assertRedirect();
            }
        }

        $this->actingAs($accounts->last())
            ->post(route('recipes.import.text'), ['text' => '2 eggs. Whisk.'])
            ->assertTooManyRequests();
    }

    /**
     * Swap the SDK's HTTP transport for one that answers with a Messages API
     * response whose text block is the given JSON, and records what was sent.
     *
     * @param  array<string, mixed>  $recipe
     */
    private function claudeSays(array $recipe): void
    {
        $handler = HandlerStack::create(new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'id' => 'msg_test',
                'type' => 'message',
                'role' => 'assistant',
                'model' => 'claude-opus-5-5',
                'stop_reason' => 'end_turn',
                'stop_sequence' => null,
                'content' => [
                    ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'],
                    ['type' => 'text', 'text' => json_encode($recipe)],
                ],
                'usage' => ['input_tokens' => 1, 'output_tokens' => 1],
            ])),
        ]));
        $handler->push(Middleware::history($this->sentToClaude));

        $this->app->instance(Client::class, new Client(
            apiKey: 'test-key',
            requestOptions: ['transporter' => new GuzzleClient(['handler' => $handler]), 'maxRetries' => 0],
        ));
    }
}

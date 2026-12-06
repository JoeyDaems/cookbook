<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecipeImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_link_opens_the_editor_filled_in_from_the_recipe_data()
    {
        $user = User::factory()->create();
        $jsonLd = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'WebPage', 'name' => 'A long story about stew'],
                [
                    '@type' => ['Recipe'],
                    'name' => 'Charred leek &amp; white bean stew',
                    'description' => '<p>The stew I make when the weather turns.</p>',
                    'recipeYield' => ['4', '4 servings'],
                    'prepTime' => 'PT15M',
                    'cookTime' => 'PT1H5M',
                    'image' => [['@type' => 'ImageObject', 'url' => 'https://93.184.215.14/stew.jpg']],
                    'recipeIngredient' => ['3 large leeks', ' 2 tins white beans ', ''],
                    'recipeInstructions' => [
                        ['@type' => 'HowToSection', 'name' => 'Stew', 'itemListElement' => [
                            ['@type' => 'HowToStep', 'text' => 'Char the leeks.'],
                            ['@type' => 'HowToStep', 'text' => 'Add the   beans.'],
                        ]],
                        'Serve.',
                    ],
                ],
            ],
        ]);

        Http::fake([
            '93.184.215.14/*' => Http::response("<html><head><script type=\"application/ld+json\">{$jsonLd}</script></head><body>…</body></html>"),
        ]);

        $this->actingAs($user)
            ->post(route('recipes.import'), ['url' => 'https://93.184.215.14/leek-stew'])
            ->assertRedirect(route('recipes.create'));

        $this->actingAs($user)
            ->get(route('recipes.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('recipes/Create')
                ->where('importedRecipe', [
                    'title' => 'Charred leek & white bean stew',
                    'description' => 'The stew I make when the weather turns.',
                    'servings' => 4,
                    'prep_minutes' => 15,
                    'cook_minutes' => 65,
                    'ingredients' => ['3 large leeks', '2 tins white beans'],
                    'steps' => ['Char the leeks.', 'Add the beans.', 'Serve.'],
                    'image_url' => 'https://93.184.215.14/stew.jpg',
                    'source_url' => 'https://93.184.215.14/leek-stew',
                    'read_from' => 'url',
                ])
            );
    }

    public function test_a_page_without_recipe_data_explains_itself()
    {
        Http::fake(['93.184.215.14/*' => Http::response('<html><body>Just a blog post.</body></html>')]);

        $this->actingAs(User::factory()->create())
            ->from(route('recipes.create'))
            ->post(route('recipes.import'), ['url' => 'https://93.184.215.14/blog'])
            ->assertRedirect(route('recipes.create'))
            ->assertSessionHasErrors('url');
    }

    public function test_local_addresses_are_never_fetched()
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('recipes.import'), ['url' => 'http://127.0.0.1/admin'])
            ->assertSessionHasErrors('url');

        Http::assertNothingSent();
    }

    public function test_a_redirect_to_a_local_address_is_not_followed()
    {
        Http::fake([
            '93.184.215.14/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('recipes.import'), ['url' => 'https://93.184.215.14/leek-stew'])
            ->assertSessionHasErrors('url');

        Http::assertSentCount(1);
    }

    public function test_a_redirect_to_another_public_page_is_followed()
    {
        $jsonLd = json_encode(['@type' => 'Recipe', 'name' => 'Leek stew']);

        Http::fake([
            '93.184.215.14/old' => Http::response('', 301, ['Location' => '/leek-stew']),
            '93.184.215.14/leek-stew' => Http::response("<script type=\"application/ld+json\">{$jsonLd}</script>"),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('recipes.import'), ['url' => 'https://93.184.215.14/old'])
            ->assertRedirect(route('recipes.create'))
            ->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request->url() === 'https://93.184.215.14/leek-stew');
    }

    public function test_the_source_link_is_saved_with_the_recipe()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('recipes.store'), [
            'title' => 'Leek stew',
            'status' => 'draft',
            'visibility' => 'private',
            'source_url' => 'https://93.184.215.14/leek-stew',
            'ingredients' => [['name' => 'Leeks']],
            'steps' => [['instruction' => 'Cook.']],
        ]);

        $this->assertDatabaseHas('recipes', [
            'user_id' => $user->id,
            'source_url' => 'https://93.184.215.14/leek-stew',
        ]);
    }

    public function test_an_imported_cover_photo_is_downloaded_when_the_recipe_is_saved()
    {
        Storage::fake('public');
        $user = User::factory()->create();

        Http::fake([
            '93.184.215.14/*' => Http::response(UploadedFile::fake()->image('stew.jpg', 1200, 800)->getContent()),
        ]);

        $this->actingAs($user)->post(route('recipes.store'), [
            ...$this->recipePayload(),
            'image_url' => 'https://93.184.215.14/stew.jpg',
        ])->assertRedirect();

        $image = Recipe::query()->sole()->primaryImage;

        $this->assertNotNull($image);
        Storage::disk('public')->assertExists([$image->path, $image->thumb_path]);
    }

    public function test_a_cover_photo_that_is_not_an_image_is_skipped()
    {
        Storage::fake('public');

        Http::fake(['93.184.215.14/*' => Http::response('<html>Not found</html>')]);

        $this->actingAs(User::factory()->create())->post(route('recipes.store'), [
            ...$this->recipePayload(),
            'image_url' => 'https://93.184.215.14/missing.jpg',
        ])->assertRedirect();

        $this->assertNull(Recipe::query()->sole()->primaryImage);
    }

    /**
     * @return array<string, mixed>
     */
    private function recipePayload(): array
    {
        return [
            'title' => 'Leek stew',
            'status' => 'draft',
            'visibility' => 'private',
            'ingredients' => [['name' => 'Leeks']],
            'steps' => [['instruction' => 'Cook.']],
        ];
    }
}

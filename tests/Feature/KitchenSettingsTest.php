<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KitchenSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_staples_are_tidied_and_saved()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('kitchen.update'), ['staples' => [' Olive Oil ', 'salt', 'SALT']])
            ->assertRedirect(route('kitchen.edit'));

        $this->assertSame(['olive oil', 'salt'], $user->fresh()->staples);

        $this->actingAs($user)
            ->get(route('kitchen.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Kitchen')
                ->where('staples', ['olive oil', 'salt'])
            );
    }

    public function test_every_staple_can_be_removed()
    {
        $user = User::factory()->create(['staples' => ['salt']]);

        $this->actingAs($user)
            ->patch(route('kitchen.update'), ['staples' => []])
            ->assertSessionHasNoErrors();

        $this->assertSame([], $user->fresh()->staples);
    }
}

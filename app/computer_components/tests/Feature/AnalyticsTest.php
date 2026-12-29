<?php

namespace Tests\Feature;

use App\Models\SavedBuild;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components', 'services.google.analytics_id' => 'G-TEST123']);
    }

    public function test_visitors_are_counted_only_with_an_id(): void
    {
        $this->get('/')->assertOk()->assertSee('data-id="G-TEST123"', false)->assertSee('data-consent hidden', false)->assertDontSee('googletagmanager');
        $this->get('/privacy')->assertOk()->assertSee('id="analytics"', false)->assertSee('data-analytics-state', false)->assertDontSee('no analytics');
        config(['services.google.analytics_id' => null]);
        $this->get('/')->assertOk()->assertDontSee('analytics.js')->assertDontSee('data-consent', false);
        $this->get('/privacy')->assertOk()->assertSee('We use no analytics')->assertDontSee('Google Analytics');
    }

    public function test_only_a_new_build_is_counted_as_saved(): void
    {
        $url = SavedBuild::forceCreate(['title' => 'Mine', 'fingerprint' => 'f', 'parts' => ['cpu' => ['id' => 1, 'name' => 'Gone']]])->url();
        $this->withSession(['saved' => 'new'])->get($url)->assertSee('is saved')->assertSee('data-new-build', false);
        $this->withSession(['saved' => 'changed'])->get($url)->assertSee('is saved')->assertDontSee('data-new-build', false);
    }

    public function test_admins_and_private_builds_are_not_counted(): void
    {
        $owner = User::factory()->create();
        $build = fn (bool $isPrivate) => SavedBuild::forceCreate(['title' => 'Mine', 'fingerprint' => "f$isPrivate", 'parts' => ['cpu' => ['id' => 1, 'name' => 'Gone']], 'is_private' => $isPrivate, 'user_id' => $owner->id])->url();
        $this->actingAs($owner)->get($build(false))->assertOk()->assertSee('analytics.js');
        $this->get($build(true))->assertOk()->assertDontSee('analytics.js');
        $this->get(route('builds.edit', SavedBuild::firstWhere('is_private', true)->id))->assertOk()->assertDontSee('analytics.js');
        $this->actingAs(User::factory()->create()->forceFill(['is_admin' => true]))->get('/')->assertOk()->assertDontSee('analytics.js');
    }
}

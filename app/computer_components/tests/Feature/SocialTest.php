<?php

namespace Tests\Feature;

use App\Models\Cpu;
use App\Models\SavedBuild;
use App\Models\User;
use App\Services\SocialCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
    }

    public function test_every_page_has_a_preview(): void
    {
        $this->assertSame([SocialCard::WIDTH, SocialCard::HEIGHT], array_slice(getimagesize(public_path('themes/frontend/computer_components/images/social.png')), 0, 2));
        foreach (['/', '/builder', '/builds', '/guides', '/guides/gpu-power-supply-and-length', '/about', '/support', '/privacy', '/processors', '/cases'] as $page) {
            $tags = $this->tags($page);
            $this->assertStringNotContainsString('| BuildYourPC', $tags['og:title'], $page);
            $this->assertNotSame('', $tags['og:title'], $page);
            $this->assertGreaterThan(40, strlen($tags['og:description']), $page);
            $this->assertSame(rtrim(url($page), '/'), $tags['og:url'], $page);
            $this->assertStringContainsString('/images/social.png', $tags['og:image'], $page);
            $this->assertSame('summary_large_image', $tags['twitter:card'], $page);
        }
    }

    public function test_a_link_to_the_builder_names_the_parts(): void
    {
        $cpu = $this->cpu();
        $tags = $this->tags("/builder?cpu=$cpu->id&step=summary");
        $this->assertSame('PC build: Ryzen 5 "5600"', $tags['og:title']);
        $this->assertSame('Ryzen 5 "5600".', $tags['og:description']);
        $this->get("/builder?cpu=$cpu->id&step=summary")->assertSee('data-share="'.url("/builder?cpu=$cpu->id").'"', false);
        $this->get('/builder?step=summary')->assertDontSee('data-share', false);
    }

    public function test_the_picture_of_a_build(): void
    {
        $saved = $this->build('<b>My "PC"</b> 🎮 ігри');
        $tags = $this->tags($saved->url());
        $this->assertSame('<b>My "PC"</b> 🎮 ігри', $tags['og:title']);
        $this->assertSame(url("/builds/$saved->id/card.png?v={$saved->updated_at->timestamp}"), $tags['og:image']);
        $picture = $this->get($tags['og:image'])->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('public', $picture->headers->get('Cache-Control'));
        $this->assertSame([1200, 630], array_slice(getimagesizefromstring($picture->getContent()), 0, 2));
        foreach (['🎮', str_repeat('W', 80), str_repeat('long words ', 7)] as $title) { // nothing to draw, nothing to break, many lines
            $this->get('/builds/'.$this->build($title)->id.'/card.png')->assertOk();
        }
        $this->get('/builds/999/card.png')->assertNotFound();
    }

    public function test_a_private_build_has_no_picture(): void
    {
        $owner = User::factory()->create();
        $saved = $this->build('Secret', ['is_private' => true, 'user_id' => $owner->id]);
        $this->actingAs($owner)->get($saved->url())->assertOk()->assertDontSee('card.png')->assertDontSee('data-share', false);
        $this->get("/builds/$saved->id/card.png")->assertNotFound();
    }

    public function test_about_and_llms(): void
    {
        $this->cpu();
        $this->get('/about')->assertOk()->assertSee('processors, 0 memory modules')->assertSee('"@type":"AboutPage"', false)->assertSee('<time datetime="'.now()->toDateString(), false);
        $this->get('/')->assertSee('"@type":"Organization"', false);
        $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# BuildYourPC', false)->assertSee('- [Processors]('.url('/processors').'): ', false)->assertSee("manufacturers' own", false);
        $this->get('/sitemap.xml')->assertSee(url('/about'));
    }

    private function cpu(): Cpu
    {
        return Cpu::forceCreate(['key' => 'a', 'brand' => 'AMD', 'model' => '5600', 'name' => 'Ryzen 5 "5600"', 'socket' => 'AM4']);
    }

    private function build(string $title, array $values = []): SavedBuild
    {
        return SavedBuild::forceCreate($values + ['title' => $title, 'fingerprint' => sha1($title), 'parts' => [
            'cpu' => ['id' => 1, 'name' => 'Ryzen 5 5600'], 'gpu' => ['id' => 2, 'name' => str_repeat('A very long name of a card ', 5)]]]);
    }

    /** @return array<string, string> */
    private function tags(string $page): array
    {
        $html = $this->get($page)->assertOk()->getContent();
        preg_match_all('/<meta (?:property|name)="((?:og|twitter):[^"]*)" content="([^"]*)">/', $html, $found);

        return array_map(html_entity_decode(...), array_combine($found[1], $found[2]));
    }
}

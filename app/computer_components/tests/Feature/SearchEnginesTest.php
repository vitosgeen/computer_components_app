<?php

namespace Tests\Feature;

use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\SavedBuild;
use App\Services\Builder\PartPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** What the pages tell search engines about themselves. */
class SearchEnginesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
    }

    #[DataProvider('pages')]
    public function test_pages_have_a_description_and_an_address(string $path): void
    {
        $html = $this->get($path)->assertOk()->assertDontSee('noindex')->getContent();
        $this->assertSame(1, preg_match_all('/<meta name="description" content="[^"]{50,200}">/', $html));
        $this->assertSame(1, substr_count($html, '<link rel="canonical" href="'.url($path).'">'));
        $this->get("$path?utm_source=x&fbclid=y")->assertOk()->assertDontSee('noindex')->assertSee('<link rel="canonical" href="'.url($path).'">', false);
    }

    public static function pages(): array
    {
        return [['/'], ['/builder'], ['/guides'], ['/guides/gpu-power-supply-and-length'], ['/support'], ['/about'], ['/builds']];
    }

    public function test_the_home_page_tells_the_name_of_the_site(): void
    {
        [$site, $owner] = $this->data('/');
        $this->assertSame(['WebSite', 'BuildYourPC', url('/')], [$site['@type'], $site['name'], $site['url']]);
        $this->assertSame(['Organization', $site['publisher']['@id']], [$owner['@type'], $owner['@id']]);
    }

    public function test_the_path_to_a_part(): void
    {
        $maker = Manufacturer::forceCreate(['name' => 'MSI'])->id;
        foreach ([1, 2, 3] as $i) {
            $card = GraphicsCard::forceCreate(['manufacturer_id' => $maker, 'link' => "$i", 'name' => "Trio </script> \"$i\"", 'gpu' => 'Radeon RX 9070']);
        }
        [$path] = $this->data(PartPage::url($card));
        $this->assertSame('BreadcrumbList', $path['@type']);
        $this->assertSame([[1, 'Graphics cards', url('/graphics-cards')], [2, 'Radeon RX 9070', url('/graphics-cards/radeon-rx-9070')], [3, 'MSI Trio </script> "3"', PartPage::url($card)]],
            array_map(fn (array $step) => [$step['position'], $step['name'], $step['item']], $path['itemListElement']));
        $this->assertSame(['Graphics cards', 'Radeon RX 9070'], array_column($this->data('/graphics-cards/radeon-rx-9070')[0]['itemListElement'], 'name'));
        $this->assertSame([], $this->data('/graphics-cards'));
        $this->assertSame([url('/guides'), url('/guides/gpu-power-supply-and-length')], array_column($this->data('/guides/gpu-power-supply-and-length')[0]['itemListElement'], 'item'));
    }

    public function test_saved_builds(): void
    {
        $parts = array_fill_keys(['cpu', 'board', 'memory', 'storage'], ['id' => 1, 'name' => 'Gone']);
        foreach (['Builds', 'My </script> PC'] as $title) {
            $saved = SavedBuild::forceCreate(['title' => $title, 'parts' => $parts, 'fingerprint' => sha1($title)]);
            $this->assertSame([['Builds', url('/builds')], [$title, $saved->url()]],
                array_map(fn (array $step) => [$step['name'], $step['item']], $this->data($saved->url())[0]['itemListElement']));
        }
        $this->get('/builds?page=2')->assertNotFound();
    }

    /** @return list<array> */
    private function data(string $address): array
    {
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $this->get($address)->assertOk()->getContent(), $found);

        return array_map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $found[1]);
    }
}

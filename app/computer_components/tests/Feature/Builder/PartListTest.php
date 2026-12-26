<?php

namespace Tests\Feature\Builder;

use App\Models\Cpu;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\StorageDevice;
use App\Services\Builder\PartPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        foreach (['ASUS', 'MSI', 'ASROCK'] as $name) {
            Manufacturer::forceCreate(['name' => $name]);
        }
        for ($i = 1; $i <= 32; $i++) {
            $this->board('ASUS', "AM5 board $i", 'AM5', 'B650', 'DDR5');
        }
        foreach ([1, 2, 3] as $i) {
            $this->board('MSI', "Intel board $i", 'LGA1700', $i === 1 ? 'Z790' : 'B760', 'DDR4');
        }
        $this->board('ASROCK', 'Hidden board', 'AM5', 'X870', 'DDR5');
        foreach (['AM3', 'AM3+'] as $socket) {
            foreach ([1, 2, 3] as $i) {
                $cpu = Cpu::create(['key' => "$socket$i", 'brand' => 'AMD', 'model' => "$i", 'name' => "CPU $socket no $i", 'socket' => $socket]);
                Motherboard::first()->cpus()->attach($cpu);
            }
        }
        foreach ([1, 2, 3, 4] as $i) {
            $memory = Memory::create(['key' => "$i", 'vendor' => 'Kingston', 'part_number' => "KF$i", 'type' => $i === 4 ? 'DDR4' : 'DDR5']);
            $memory->forceFill(['boards_count' => $i * 100])->save();
        }
        StorageDevice::create(['key' => 's', 'vendor' => 'WD', 'model' => 'SN850X', 'type' => 'M.2 SSD'])->forceFill(['boards_count' => 1])->save();
    }

    public function test_every_kind_has_a_list(): void
    {
        $this->get('/motherboards')->assertOk()->assertSee('<h1>Motherboards</h1>', false)->assertSee('35 motherboards')
            ->assertSee('<link rel="canonical" href="'.url('/motherboards').'">', false)
            ->assertDontSee('noindex')->assertDontSee('Hidden board')->assertDontSee('class="pcb"', false)
            ->assertSee('href="'.url('/motherboards/am5').'"', false)->assertSee('href="'.url('/motherboards/asus').'"', false)
            ->assertDontSee('/motherboards/z790"', false); // a single board is not a section
        $this->get('/processors')->assertOk()->assertSee('CPU AM3 no 1');
        $this->get('/memory')->assertOk()->assertSee('KF1');
        $this->get('/drives')->assertOk()->assertSee('SN850X')->assertSee(PartPage::url(StorageDevice::first()), false);
    }

    public function test_sections(): void
    {
        $this->get('/motherboards/am5')->assertOk()->assertSee('<h1>AM5 motherboards</h1>', false)->assertSee('<title>AM5 motherboards: supported processors, memory and drives | BuildYourPC</title>', false)
            ->assertSee('32 motherboards with the AM5 socket and DDR5 memory')->assertDontSee('Intel board')
            ->assertSee('Chipsets for AM5')->assertSee('/motherboards/b650"', false)
            ->assertSee('/motherboards/am5?sort=name"', false);
        $this->get('/motherboards/b650')->assertOk()->assertSee('32 motherboards on the B650 chipset with the AM5 socket, for DDR5 memory');
        $this->get('/motherboards/msi')->assertOk()->assertSee('MSI motherboards')->assertSee('Intel board 1')->assertDontSee('AM5 board');
        $this->get('/processors/am3')->assertOk()->assertSee('CPU AM3 no 1')->assertDontSee('CPU AM3+ no 1');
        $this->get('/processors/am3-plus')->assertOk()->assertSee('CPU AM3+ no 1')->assertDontSee('CPU AM3 no 1');
        $this->get('/memory/ddr5')->assertOk()->assertSee('KF1')->assertDontSee('KF4');
        $this->get('/motherboards/AM5?sort=name')->assertStatus(301)->assertRedirect('/motherboards/am5?sort=name');
        foreach ([1, 2, 3] as $i) {
            $this->board('MSI', "Old board $i", 'AM3+', '970', 'DDR3');
        }
        $this->get('/motherboards')->assertDontSee('/motherboards/970"', false);
        $this->get('/motherboards?chipset=970')->assertOk()->assertSee('Old board 1');
        foreach (['/motherboards/am9', '/motherboards/z790', '/motherboards/asrock', '/drives/am5', '/motherboards/am5?page=9'] as $address) {
            $this->get($address)->assertNotFound();
        }
    }

    public function test_search_engines_are_kept_off_filters_and_orders(): void
    {
        $asus = Manufacturer::firstWhere('name', 'ASUS')->id;
        $this->get('/motherboards?q=&socket=am5&maker=&sort=')->assertRedirect('/motherboards/am5');
        $this->get("/motherboards?maker=$asus&sort=-name")->assertRedirect('/motherboards/asus?sort=-name');
        foreach (["/motherboards?socket=AM5&maker=$asus", '/motherboards?q=board', '/motherboards/am5?sort=name', '/motherboards?chipset=Z790', '/builder?step=board'] as $address) {
            $this->get($address)->assertOk()->assertSee('noindex, follow')->assertDontSee('rel="canonical"', false);
        }
        $this->get('/motherboards/am5?page=2')->assertOk()->assertSee('AM5 motherboards, page 2')->assertDontSee('noindex')
            ->assertSee('<link rel="canonical" href="'.url('/motherboards/am5?page=2').'">', false);
        $this->get('/motherboards/am5?chipset=B760')->assertOk()->assertSee('noindex, follow'); // no such AM5 boards: the filter is dropped
        $this->get('/builder')->assertDontSee('noindex');
    }

    public function test_a_part_leads_to_its_section(): void
    {
        $this->get(PartPage::url(Motherboard::first()))->assertSee('href="'.url('/motherboards/am5').'"', false);
        $this->get(PartPage::url(StorageDevice::first()))->assertOk()->assertSee('href="'.url('/drives').'"', false);
    }

    public function test_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'));
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        preg_match_all('~<loc>(.*?)</loc>~', $xml, $found);
        $urls = $found[1];
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertSame($urls, array_unique($urls));
        foreach (['/motherboards', '/motherboards/am5', '/processors/am3-plus', '/memory/ddr5', '/drives'] as $path) {
            $this->assertContains(url($path), $urls);
        }
        $this->assertContains(PartPage::url(Motherboard::first()), $urls);
        $this->assertContains(PartPage::url(Memory::firstWhere('key', '2')), $urls);
        $this->assertNotContains(PartPage::url(Memory::firstWhere('key', '1')), $urls);
        $this->assertStringNotContainsString('hidden-board', $xml);
    }

    private function board(string $maker, string $title, string $socket, string $chipset, string $memory): void
    {
        Motherboard::forceCreate(['manufacturer_id' => Manufacturer::firstWhere('name', $maker)->id, 'title' => $title, 'socket' => $socket,
            'chipset' => $chipset, 'memory_type' => $memory, 'memory_slots' => 4]);
    }
}

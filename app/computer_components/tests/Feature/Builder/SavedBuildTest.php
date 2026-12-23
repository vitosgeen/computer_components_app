<?php

namespace Tests\Feature\Builder;

use App\Models\Cpu;
use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\Memory;
use App\Models\Motherboard;
use App\Models\SavedBuild;
use App\Models\StorageDevice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedBuildTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, int> */
    private array $parts;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        $maker = Manufacturer::forceCreate(['name' => 'MSI'])->id;
        $cpu = Cpu::create(['key' => 'c', 'brand' => 'AMD', 'model' => 'Ryzen', 'name' => 'Ryzen 9 7900X', 'socket' => 'AM5']);
        $board = Motherboard::forceCreate(['manufacturer_id' => $maker, 'title' => 'Board', 'link' => 'https://x.test/b', 'socket' => 'AM5', 'memory_type' => 'DDR5']);
        $board->cpus()->attach($cpu);
        $card = GraphicsCard::create(['manufacturer_id' => $maker, 'name' => 'Trio', 'link' => 'https://x.test/g', 'gpu' => 'GeForce RTX 5090', 'length_mm' => 300]);
        $this->parts = [
            'cpu' => $cpu->id,
            'board' => $board->id,
            'memory' => Memory::create(['key' => 'm', 'vendor' => 'ADATA', 'part_number' => 'M', 'size' => '2x24GB', 'type' => 'DDR5'])->id,
            'storage' => StorageDevice::create(['key' => 's', 'vendor' => 'APACER', 'model' => 'AS', 'type' => 'SATA SSD'])->id,
            'gpu' => $card->id,
        ];
    }

    public function test_only_a_good_complete_build_has_the_button(): void
    {
        $this->get(route('builder', $this->parts))->assertOk()->assertSee('>Save build</a>', false)->assertSee(e(route('builds.create', $this->parts)), false);
        $this->get(route('builds.create', $this->parts))->assertOk()->assertSee('value="Ryzen 9 7900X and GeForce RTX 5090"', false)->assertSee('MSI Trio');

        $unfinished = array_diff_key($this->parts, ['memory' => 1]);
        $wrong = ['cpu' => Cpu::create(['key' => 'i', 'brand' => 'Intel', 'model' => 'i', 'name' => 'Core', 'socket' => 'LGA1700'])->id] + $this->parts;
        foreach ([$unfinished, $wrong] as $parts) {
            $this->get(route('builder', $parts))->assertOk()->assertDontSee('>Save build</a>', false);
            $this->get(route('builds.create', $parts))->assertRedirect();
            $this->post(route('builds.store'), $parts + ['title' => 'A build'])->assertRedirect();
        }
        $this->assertSame(0, SavedBuild::count());
    }

    public function test_anyone_saves_a_build_and_everyone_sees_it(): void
    {
        $this->get('/builds')->assertOk()->assertSee('Nobody has saved a build yet');
        $post = $this->parts + ['title' => 'Мій <b>ПК</b>', 'comment' => "First line\n<script>alert(1)</script>"];
        $this->post(route('builds.store'), $post)->assertRedirect(SavedBuild::sole()->url());
        $saved = SavedBuild::sole();
        $this->assertSame($this->parts, $saved->ids());
        $this->get($saved->url())->assertOk()->assertSee('Your build is saved')->assertSee('Мій <b>ПК</b>')->assertDontSee('<script>alert', false)
            ->assertSee('Ryzen 9 7900X')->assertSee('APACER AS')->assertSee(e(route('builder', $this->parts + ['step' => 'summary'])), false)
            ->assertDontSee('Choose a power supply')->assertDontSee('>Delete<', false);
        $this->get("/builds/$saved->id")->assertStatus(301)->assertRedirect($saved->url());
        $this->get('/builds')->assertOk()->assertSee($saved->url())->assertSee('MSI Trio')->assertDontSee('<b>ПК', false);
        $this->get('/sitemap.xml')->assertSee($saved->url());

        $this->post(route('builds.store'), $post); // pressed twice
        $this->post(route('builds.store'), ['title' => 'Another title'] + $post);
        $this->assertSame(2, SavedBuild::count());
    }

    public function test_spam_is_refused(): void
    {
        foreach (['https://spam.test', 'www.spam', 'Buy at cheap-pc.shop now', 'SPAM.RU'] as $text) {
            $this->post(route('builds.store'), $this->parts + ['title' => 'Good title', 'comment' => $text])->assertSessionHasErrors('comment');
            $this->post(route('builds.store'), $this->parts + ['title' => $text])->assertSessionHasErrors('title');
        }
        $this->post(route('builds.store'), $this->parts + ['title' => 'ab'])->assertSessionHasErrors('title');
        $this->post(route('builds.store'), $this->parts + ['title' => ['a']])->assertSessionHasErrors('title');
        $this->post(route('builds.store'), $this->parts + ['title' => 'Broken', 'comment' => "https://spam.test\xFF"])->assertSessionHasErrors('comment');
        $form = route('builds.create', $this->parts);
        $this->post(route('builds.store'), $this->parts + ['title' => ['a'], 'comment' => ['b']]);
        $this->get($form)->assertOk()->assertSee('Save your build');
        $this->post(route('builds.store'), $this->parts + ['title' => 'My title', 'comment' => 'see www.spam']);
        $this->get($form)->assertOk()->assertSee('Links are not allowed here')->assertSee('value="My title"', false);
        $this->post(route('builds.store'), $this->parts + ['title' => 'A bot', 'website' => 'x'])->assertRedirect('/builds');
        $this->assertSame(0, SavedBuild::count());
        $this->post(route('builds.store'), $this->parts + ['title' => 'Quiet PC', 'comment' => 'Ryzen at 5.2 GHz, 1.5 TB. Runs Node.js, costs 1.000'])->assertSessionHasNoErrors();
        $this->assertSame(1, SavedBuild::count());
        foreach (range(1, 8) as $i) {
            $last = $this->post(route('builds.store'), $this->parts + ['title' => "Build $i"]);
        }
        $last->assertStatus(429);
    }

    public function test_a_part_that_is_gone_keeps_its_name(): void
    {
        $this->post(route('builds.store'), $this->parts + ['title' => 'Old build']);
        GraphicsCard::query()->delete();
        $this->get(SavedBuild::sole()->url())->assertOk()->assertSee('MSI Trio')->assertSee('It is no longer on the site');
        $this->get('/builds')->assertOk()->assertSee('MSI Trio');
    }

    public function test_only_an_admin_deletes(): void
    {
        $this->post(route('builds.store'), $this->parts + ['title' => 'A build']);
        $saved = SavedBuild::sole();
        $this->delete(route('builds.destroy', $saved->id))->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->delete(route('builds.destroy', $saved->id))->assertForbidden();
        $admin = User::factory()->create()->forceFill(['is_admin' => true]);
        $this->actingAs($admin)->get($saved->url())->assertSee('>Delete<', false);
        $this->delete(route('builds.destroy', $saved->id))->assertRedirect('/builds');
        $this->assertSame(0, SavedBuild::count());
    }
}

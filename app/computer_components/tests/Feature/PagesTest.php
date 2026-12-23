<?php

namespace Tests\Feature;

use App\Models\Cooler;
use App\Models\GraphicsCard;
use App\Models\Manufacturer;
use App\Models\PcCase;
use App\Models\PowerSupply;
use App\Models\User;
use App\Services\Builder\PartPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components']);
        $this->withoutVite();
    }

    public function test_menu_pages_open_and_no_link_leads_nowhere(): void
    {
        foreach (['/', '/builder', '/motherboards', '/processors', '/memory', '/drives', '/coolers', '/guides', '/support', '/builds'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('href="#"', false);
        }
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found');
    }

    public function test_the_home_page_leads_to_the_parts_and_to_whole_example_builds(): void
    {
        $maker = Manufacturer::forceCreate(['name' => 'MSI'])->id;
        $example = config('builder.examples.gaming');
        $part = fn (string $slot, array $more = []) => $more + ['manufacturer_id' => $maker, 'name' => $slot, 'link' => $example[$slot]];
        $ids = [
            'cooler' => Cooler::create($part('cooler'))->id,
            'gpu' => GraphicsCard::create($part('gpu', ['gpu' => 'GeForce RTX 5060', 'length_mm' => 225]))->id,
            'psu' => PowerSupply::create($part('psu', ['watts' => 650]))->id,
            'case' => PcCase::create($part('case', ['max_gpu_mm' => 390]))->id,
        ];
        PcCase::create(['manufacturer_id' => $maker, 'name' => 'Old case without limits', 'link' => 'https://x.test/old']);

        $home = $this->get('/')->assertOk()->assertSee(e(route('builder', $ids)), false)->assertDontSee('$')->assertDontSee('budget');
        foreach (array_keys(PartPage::KINDS) as $kind) {
            $home->assertSee('href="'.route('parts', $kind).'"', false);
        }
        $home->assertSee('Cases <small>1</small>', false)->assertSee('Memory <small>0</small>', false);
    }

    public function test_a_name_does_not_make_an_admin(): void
    {
        $this->post('/register', ['name' => 'admin', 'email' => 'a@example.com', 'password' => 'password-1', 'password_confirmation' => 'password-1',
            'is_admin' => true]);
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk();
        $this->get('/admin/manufacturers')->assertForbidden();
        $this->patch('/profile', ['name' => 'admin', 'email' => 'a@example.com', 'is_admin' => true]);
        $this->assertFalse(User::firstWhere('email', 'a@example.com')->is_admin);
    }

    public function test_an_admin_sees_manufacturers(): void
    {
        Manufacturer::forceCreate(['name' => 'MSI']);
        $admin = User::factory()->create()->forceFill(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/manufacturers')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Manufacturers/Index')->where('manufacturers.0.motherboards_count', 0));
    }
}

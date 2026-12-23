<?php

namespace Tests\Feature;

use App\Models\Manufacturer;
use App\Models\User;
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

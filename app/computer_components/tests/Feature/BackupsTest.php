<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BackupsTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components', 'app.asks_folder' => $this->folder = sys_get_temp_dir().'/asks-'.uniqid()]);
        File::makeDirectory("$this->folder/request", recursive: true);
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_only_an_admin_asks_for_a_copy(): void
    {
        touch("$this->folder/connected");
        $this->get('/admin/backups')->assertRedirect('/login');
        $this->post('/admin/backups')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/backups')->assertForbidden();
        $this->post('/admin/backups')->assertForbidden();
        $this->assertFileDoesNotExist("$this->folder/request/asked");
        $this->admin()->post('/admin/backups')->assertRedirect('/admin/backups');
        $this->assertFileExists("$this->folder/request/asked");
    }

    public function test_the_page_tells_how_it_goes(): void
    {
        $this->admin();
        $this->page(['connected' => false, 'busy' => false, 'sent' => null]);
        $this->post('/admin/backups')->assertStatus(409);
        touch("$this->folder/connected");
        $this->page(['connected' => true, 'busy' => false, 'stuck' => false, 'failed' => null, 'sent' => null]);

        touch("$this->folder/request/asked");
        file_put_contents("$this->folder/not-made", "An old fault.\n");
        $this->page(['busy' => true, 'failed' => null]);
        unlink("$this->folder/request/asked");
        unlink("$this->folder/not-made");
        file_put_contents("$this->folder/packed", "b.tar.gz.enc\n");
        file_put_contents("$this->folder/sent", "a.tar.gz.enc\n");
        $this->page(['busy' => true, 'sent.name' => 'a.tar.gz.enc']);
        touch("$this->folder/packed", time() - 3600);
        $this->page(['busy' => false, 'stuck' => true]);
        file_put_contents("$this->folder/not-sent", "It could not be sent.\n");
        $this->page(['busy' => false, 'stuck' => false, 'failed' => 'It could not be sent.']);
        unlink("$this->folder/not-sent");
        file_put_contents("$this->folder/sent", "b.tar.gz.enc\n");
        touch("$this->folder/sent", 1798300000);
        $this->page(['busy' => false, 'stuck' => false, 'failed' => null, 'sent.name' => 'b.tar.gz.enc', 'sent.at' => date(DATE_ATOM, 1798300000)]);
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->create()->forceFill(['is_admin' => true]));
    }

    private function page(array $props): TestResponse
    {
        return $this->get('/admin/backups')->assertOk()->assertInertia(function ($page) use ($props) {
            $page->component('Admin/Backups');
            foreach ($props as $key => $value) {
                $page->where($key, $value);
            }
        });
    }
}

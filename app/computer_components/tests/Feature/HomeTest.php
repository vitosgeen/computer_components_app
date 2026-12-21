<?php

namespace Tests\Feature;

use App\Models\Cpu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_examples_open_in_the_builder_with_the_parts_we_have(): void
    {
        config(['themes.frontend' => 'computer_components']);
        $cpu = Cpu::create(['key' => config('builder.examples.creator.cpu'), 'brand' => 'AMD', 'model' => 'X', 'name' => 'X', 'socket' => 'AM5']);

        $this->get('/')->assertOk()->assertSee('Creator Powerhouse')
            ->assertSee('href="'.route('builder', ['cpu' => $cpu->id]).'"', false);
    }

    public function test_every_photo_of_the_page_exists(): void
    {
        config(['themes.frontend' => 'computer_components']);
        preg_match_all('#<img[^>]+src="[^"]*(/themes/[^"?]+)#', $this->get('/')->getContent(), $images);
        $this->assertCount(12, $images[1]);
        foreach ($images[1] as $image) {
            $this->assertFileExists(public_path($image));
        }
    }
}

<?php

namespace Tests\Feature\Builder;

use App\Models\Manufacturer;
use App\Models\Motherboard;
use App\Services\Thumbnail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MakeThumbnailsTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO = 'https://photos.test/big.png';

    private const BROKEN = 'https://photos.test/broken.png';

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->usePublicPath(sys_get_temp_dir().'/thumbs-test-'.getmypid());
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob(public_path('thumbs/*')) ?: []);
        @rmdir(public_path('thumbs'));
        @rmdir(public_path());
        parent::tearDown();
    }

    public function test_it_makes_small_copies_once(): void
    {
        $maker = Manufacturer::forceCreate(['name' => 'MSI']);
        foreach ([self::PHOTO, self::BROKEN, 'https://static.gigabyte.com/a', 'https://www.colorfulgroup.com/a.png'] as $image) {
            Motherboard::forceCreate(['manufacturer_id' => $maker->id, 'title' => $image, 'link' => $image, 'socket' => 'AM5', 'image' => $image]);
        }
        $photo = imagecreatetruecolor(1000, 500);
        ob_start();
        imagepng($photo);
        Http::preventStrayRequests();
        Http::fake([self::PHOTO => Http::response(ob_get_clean()), self::BROKEN => Http::response('<html>')]);

        $this->artisan('app:make-thumbnails')->assertSuccessful();

        $this->assertSame([160, 80], array_slice(getimagesize(Thumbnail::path(self::PHOTO)), 0, 2));
        $this->assertStringContainsString('/thumbs/', Motherboard::firstWhere('image', self::PHOTO)->thumbnail());
        $this->assertNull(Motherboard::firstWhere('image', self::BROKEN)->thumbnail());

        $this->artisan('app:make-thumbnails')->assertSuccessful();
        Http::assertSentCount(3); // both photos, then only the one that failed
    }
}

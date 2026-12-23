<?php

namespace App\Console\Commands;

use App\Models\Cooler;
use App\Models\GraphicsCard;
use App\Models\Motherboard;
use App\Models\PcCase;
use App\Models\PowerSupply;
use App\Services\Thumbnail;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class MakeThumbnails extends Command
{
    private const AT_ONCE = 4;

    protected $signature = 'app:make-thumbnails';

    protected $description = 'Make small local copies of photos of motherboards, graphics cards, power supplies, cases and coolers whose site has no small version';

    public function handle(): int
    {
        $images = collect([Motherboard::class, GraphicsCard::class, PowerSupply::class, PcCase::class, Cooler::class])
            ->flatMap(fn (string $model) => $model::pickable()->whereNotNull('image')->get())
            ->filter(fn (Motherboard|GraphicsCard|PowerSupply|PcCase|Cooler $part) => $part->needsLocalThumbnail())
            ->pluck('image')->unique()->reject(fn (string $image) => is_file(Thumbnail::path($image)))->values();
        $this->info($images->count().' photos to make small');

        $failed = 0;
        $bar = $this->output->createProgressBar($images->count());
        foreach ($images->chunk(self::AT_ONCE) as $chunk) {
            $chunk = $chunk->values();
            $responses = Http::pool(fn (Pool $pool) => $chunk->map(fn (string $image) => $pool->timeout(60)->get($image))->all());
            foreach ($chunk as $i => $image) {
                $response = $responses[$i];
                if (! $response instanceof Response || ! $response->successful() || ! Thumbnail::make($image, $response->body())) {
                    $failed++;
                    $this->newLine();
                    $this->warn("Not made: $image");
                }
                $bar->advance();
            }
        }
        $bar->finish();
        $this->newLine();
        $this->info('Made '.($images->count() - $failed).", not made $failed. Run again to retry those.");

        return self::SUCCESS;
    }
}

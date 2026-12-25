<?php

namespace App\Console\Commands;

use App\Models\Price;
use App\Services\Prices\BestBuy;
use App\Services\Prices\PartMatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ImportPrices extends Command
{
    protected $signature = 'app:import-prices
        {--dry-run : Only show what would be matched, save nothing}
        {--show=0 : Show this many matched and unmatched products of each kind}';

    protected $description = 'Read prices of our parts at Best Buy';

    public function handle(BestBuy $shop): int
    {
        // first, so that old prices go even when the shop does not answer
        Price::where('shop', 'bestbuy')->where('checked_at', '<=', now()->subHours(config('shops.bestbuy.keep_hours')))->delete();
        try {
            foreach (config('shops.bestbuy.categories') as $kind => $category) {
                $this->import($shop, $kind, $category);
            }
        } catch (Throwable $e) {
            $this->error('Import stopped: '.$e->getMessage());
            report($e);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function import(BestBuy $shop, string $kind, string $category): void
    {
        $matcher = new PartMatcher($kind);
        $rows = $matched = $unmatched = [];
        $checkedAt = now();
        foreach ($shop->products($category) as $product) {
            $ids = $matcher->find($product);
            if ($ids === []) {
                $unmatched[$product['sku']] = "{$product['name']} [{$product['model']}]";

                continue;
            }
            $matched[$product['sku']] = "{$product['name']} [{$product['model']}] => $kind ".implode(', ', $ids);
            foreach ($ids as $id) {
                $rows[$id.' '.$product['sku']] = ['shop' => 'bestbuy', 'kind' => $kind, 'part_id' => $id, 'checked_at' => $checkedAt,
                    'name' => Str::limit($product['name'], 250)] + array_diff_key($product, ['maker' => 1, 'model' => 1]);
            }
        }
        if ($matched === [] && $unmatched === []) {
            throw new RuntimeException("Best Buy has no products of $kind in $category, its prices were left as they are");
        }

        if (! $this->option('dry-run')) {
            DB::transaction(function () use ($kind, $rows) {
                Price::where('shop', 'bestbuy')->where('kind', $kind)->delete();
                foreach (array_chunk($rows, 500) as $chunk) {
                    Price::insert($chunk);
                }
            });
        }

        $this->info(sprintf('%-8s %4d products, %4d matched; %d of our %d parts have a price', $kind, count($matched) + count($unmatched),
            count($matched), count(array_unique(array_column($rows, 'part_id'))), $matcher->count()));
        foreach (['matched' => $matched, 'not matched' => $unmatched] as $title => $names) {
            foreach (array_slice($names, 0, (int) $this->option('show')) as $name) {
                $this->line("  $title: $name");
            }
        }
    }
}

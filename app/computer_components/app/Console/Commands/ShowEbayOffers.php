<?php

namespace App\Console\Commands;

use App\Services\Prices\EbayOffers;
use App\Services\Prices\PartMatcher;
use Illuminate\Console\Command;
use RuntimeException;

class ShowEbayOffers extends Command
{
    protected $signature = 'app:ebay-offers {kind : cpu, board, memory, storage, gpu, psu, case or cooler} {id* : Ids of the parts}';

    protected $description = 'Show what eBay offers for our parts, to check the search';

    public function handle(EbayOffers $offers): int
    {
        $kind = $this->argument('kind');
        if (! isset(PartMatcher::KINDS[$kind])) {
            $this->error('There is no such kind of parts: '.$kind);

            return self::FAILURE;
        }
        try {
            foreach ($this->argument('id') as $id) {
                $this->info("$kind $id");
                foreach ($offers->of($kind, (int) $id) ?: [['price' => 0, 'shipping' => null, 'title' => 'no offers', 'url' => '']] as $offer) {
                    $this->line(sprintf('  $%.2f + %s  %s  %s', $offer['price'], $offer['shipping'] ?? '?', $offer['title'], $offer['url']));
                }
            }
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

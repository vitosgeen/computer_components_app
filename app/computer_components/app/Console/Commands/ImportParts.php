<?php

namespace App\Console\Commands;

use App\Services\Parser\PartsImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportParts extends Command
{
    protected $signature = 'app:import-parts {--without-boards : Only graphics cards, power supplies, cases and coolers, which takes seconds}';

    protected $description = "Import motherboards, the parts on their lists, graphics cards, power supplies, cases and coolers from the parser's API";

    public function handle(PartsImporter $importer): int
    {
        $started = microtime(true);
        try {
            $importer->import(function (string $table, int $rows) use ($started) {
                $this->info(sprintf('%-28s %9s rows  %5ds', $table, number_format($rows), microtime(true) - $started));
            }, ! $this->option('without-boards'));
        } catch (Throwable $e) {
            $this->error('Import stopped: '.$e->getMessage());
            report($e);

            return self::FAILURE;
        }
        if (! $this->option('without-boards')) {
            $this->call('app:count-boards');
        }
        $this->info('Done.');

        return self::SUCCESS;
    }
}

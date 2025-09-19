<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncProductAttributes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-product-attributes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync product attributes with their values and links';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting product attribute synchronization...');

        $this->info('Syncing motherboard attributes...');
        $this->syncMotherboardAttributes();
        $this->info('Motherboard attributes synchronized successfully.');
    }

    private function syncMotherboardAttributes()
    {
        $attributeMap = \App\Models\Motherboard::getAttributeMap();
        
    }
}

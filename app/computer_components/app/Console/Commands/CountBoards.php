<?php

namespace App\Console\Commands;

use App\Models\Motherboard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Runs after every import; run it by hand after changing hidden_manufacturers in config/builder.php. */
class CountBoards extends Command
{
    protected $signature = 'app:count-boards';

    protected $description = 'Count on how many offered motherboards each memory module and drive is tested';

    public function handle(): int
    {
        $boards = Motherboard::pickable()->select('motherboards.id')->toRawSql();
        foreach (['memories' => ['memory_motherboard', 'memory_id'], 'storage_devices' => ['motherboard_storage_device', 'storage_device_id']] as $parts => [$links, $id]) {
            DB::table($parts)->update(['boards_count' => DB::raw(
                "(select count(*) from $links l where l.$id = $parts.id and l.motherboard_id in ($boards))")]);
        }
        $this->info('Boards are counted.');

        return self::SUCCESS;
    }
}

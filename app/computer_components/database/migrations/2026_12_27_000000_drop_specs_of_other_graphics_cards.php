<?php

use App\Services\Parser\ChipName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The import does it from now on; this is for the cards that are here already. */
return new class extends Migration
{
    public function up(): void
    {
        $wrong = DB::table('graphics_cards')->get(['id', 'name', 'gpu'])->filter(fn (object $card) => ChipName::contradicts($card->name, $card->gpu));
        DB::table('graphics_cards')->whereIn('id', $wrong->pluck('id'))->update(array_fill_keys(ChipName::SPECS, null));
    }

    public function down(): void
    {
        // the specifications were of other cards: there is nothing to bring back
    }
};

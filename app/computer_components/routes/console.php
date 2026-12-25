<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expired rows stay in the table until somebody asks for them again, but eBay was told that its listings are deleted after 5 hours
Schedule::call(fn () => DB::connection(config('cache.stores.database.connection'))
    ->table(config('cache.stores.database.table'))->where('expiration', '<=', now()->getTimestamp())->delete())
    ->name('delete-expired-cache')->everyMinute();

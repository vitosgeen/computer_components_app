<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/** Counting them over 2.5 million links takes too long for a page; app:count-boards keeps the numbers right. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['memories', 'storage_devices'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->unsignedInteger('boards_count')->default(0)->index());
        }
        Artisan::call('app:count-boards');
    }

    public function down(): void
    {
        foreach (['memories', 'storage_devices'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['boards_count']);
                $table->dropColumn('boards_count');
            });
        }
    }
};

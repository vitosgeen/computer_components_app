<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What shops ask for our parts. One product of a shop may be several of our rows, such as revisions of a board. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prices', function (Blueprint $table) {
            $table->id();
            $table->string('shop', 20);
            $table->string('kind', 20); // as in config/shops.php
            $table->unsignedBigInteger('part_id');
            $table->string('sku', 40);
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->text('url');
            $table->boolean('in_stock');
            $table->dateTime('checked_at')->index();
            $table->unique(['shop', 'kind', 'part_id', 'sku']);
            $table->index(['kind', 'part_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prices');
    }
};

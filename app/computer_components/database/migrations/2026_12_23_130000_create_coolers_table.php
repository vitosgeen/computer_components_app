<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Processor coolers. Filled by `app:import-parts`. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coolers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manufacturer_id')->constrained();
            // the key; compared byte by byte, as the parser does
            $link = $table->string('link')->unique();
            if (($connection = DB::connection()) instanceof MySqlConnection) {
                $link->collation($connection->isMaria() ? 'utf8mb4_nopad_bin' : 'utf8mb4_0900_bin');
            }
            $table->string('name');
            $table->string('model')->nullable();
            $table->text('image')->nullable();
            $table->string('cooler_type')->nullable()->index(); // liquid, air
            // "LGA1851, LGA1700, AM5, AM4"; some pages name the sockets of one processor maker only, then the others are not known
            $table->string('sockets', 500)->nullable();
            $table->unsignedSmallInteger('radiator_mm')->nullable()->index(); // 360
            $table->string('radiator_size_mm')->nullable(); // "397 x 120 x 27"
            $table->decimal('height_mm', 6, 1)->nullable(); // of an air cooler
            $table->unsignedSmallInteger('fans')->nullable();
            $table->decimal('noise_db', 5, 2)->nullable(); // the loudest stated
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coolers');
    }
};

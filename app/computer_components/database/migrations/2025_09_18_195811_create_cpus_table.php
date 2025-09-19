<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cpus', function (Blueprint $table) {
            $table->id();
            $table->string('custom_name')->nullable(); // for user-defined names
            $table->string('cpu_no')->nullable();      // CPU No. → cpu_no
            $table->integer('core')->nullable();       // number of cores
            $table->string('frequency')->nullable();   // frequency (as text, because it can be GHz, MHz, etc.)
            $table->string('processor')->nullable();   // for example "Core Ultra 9"
            $table->string('wattage')->nullable();     // wattage (as text, can be 35W, 125W)
            $table->json('data')->nullable();          // original data
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cpus');
    }
};

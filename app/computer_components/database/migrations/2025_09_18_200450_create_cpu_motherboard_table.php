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
        Schema::create('cpu_motherboard', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cpu_id')->constrained('cpus')->onDelete('cascade');
            $table->foreignId('motherboard_id')->constrained('motherboards')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['cpu_id', 'motherboard_id']); // щоб уникати дублів
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cpu_motherboard');
    }
};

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
        Schema::create('motherboard_supports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mb_item_id')
                ->constrained('motherboards')->onDelete('cascade');
            $table->enum('type', ['cpu'])->index(); // можна доповнювати типами в майбутньому
            $table->json('data'); // зберігає JSON-дані
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('motherboard_supports');
    }
};

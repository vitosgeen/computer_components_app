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
        Schema::create('market_search_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('search_id')->constrained('market_searches')->onDelete('cascade');
            $table->string('external_id')->index(); // ASIN, eBay ID, etc.
            $table->string('title')->nullable();
            $table->string('url')->nullable();
            $table->string('image')->nullable();
            $table->string('price')->nullable();
            $table->string('match_type')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('market_search_results');
    }
};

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
        Schema::create('motherboard_overviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mb_item_id')
                ->constrained('motherboards')->onDelete('cascade');
            $table->enum('type', ['link_overview', 'link_technical_spec'])->index();
            $table->text('text')->nullable(); // це посилання або опис
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('motherboard_overviews');
    }
};

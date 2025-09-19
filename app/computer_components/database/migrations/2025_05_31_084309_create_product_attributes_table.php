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
        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->morphs('item'); // This will create `item_id` and `item_type` columns for polymorphic relations
            $table->foreignId('attribute_id')->constrained()->onDelete('cascade'); // Foreign key to the attributes table
            $table->foreignId('value_id')->constrained('attribute_values')->onDelete('cascade'); // Foreign key to the attribute_values table
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_attributes');
    }
};

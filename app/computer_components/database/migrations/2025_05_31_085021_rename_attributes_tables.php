<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::rename('attributes', 'product_attribute_types');
        Schema::rename('attribute_values', 'product_attribute_values');
        Schema::rename('product_attributes', 'product_attribute_links');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('product_attribute_types', 'attributes');
        Schema::rename('product_attribute_values', 'attribute_values');
        Schema::rename('product_attribute_links', 'product_attributes');
    }
};

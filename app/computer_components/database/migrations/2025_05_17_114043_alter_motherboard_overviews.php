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
        Schema::table(
            'motherboard_overviews',
            function (Blueprint $table) {
                $table->enum(
                    'type',
                    [
                        'description',
                        'image',
                        'link_overview',
                        'link_support',
                        'link_technical_spec',
                        'model',
                        'name',
                    ]
                )->change();
            }
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(
            'motherboard_overviews',
            function (Blueprint $table) {
                $table->enum(
                    'type',
                    [
                        'link_overview',
                        'link_technical_spec',
                    ]
                )->change();
            }
        );
    }
};

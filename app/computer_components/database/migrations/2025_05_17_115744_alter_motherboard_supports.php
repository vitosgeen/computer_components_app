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
        // alter table motherboard_supports change field type to varchar(255)
        Schema::table('motherboard_supports', function (Blueprint $table) {
            $table->string('type', 255)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // alter table motherboard_supports change field type to previous type enum('cpu', 'gpu', 'ram', 'ssd', 'hdd', 'psu', 'case', 'cooler')
        Schema::table(
            'motherboard_supports',
            function (Blueprint $table) {
                $table->enum(
                    'type',
                    ['cpu', 'gpu', 'ram', 'ssd', 'hdd', 'psu', 'case', 'cooler']
                )->index()->change();
            }
        );
    }
};

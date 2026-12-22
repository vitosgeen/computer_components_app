<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Parts picked by size and power, not by the motherboard's lists. Filled by `app:import-parts`. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('graphics_cards', function (Blueprint $table) {
            $this->part($table);
            $table->string('brand')->nullable()->index(); // who made the chip: NVIDIA / AMD
            $table->string('gpu')->nullable()->index(); // GeForce RTX 5060 Ti
            $table->decimal('memory_gb', 6, 2)->nullable();
            $table->string('memory_type')->nullable();
            $table->string('bus')->nullable();
            $table->decimal('length_mm', 6, 1)->nullable();
            $table->decimal('width_mm', 6, 1)->nullable();
            $table->decimal('thickness_mm', 6, 1)->nullable();
            $table->decimal('radiator_mm', 6, 1)->nullable(); // of a liquid cooled card
            $table->decimal('slots', 4, 2)->nullable(); // slots taken, 2.5
            $table->unsignedSmallInteger('tdp_w')->nullable();
            $table->unsignedSmallInteger('psu_w')->nullable(); // power supply the manufacturer recommends
            $table->string('power_connectors')->nullable(); // "2 x 8-pin + 1 x 6-pin", "none"; null: not stated
        });

        Schema::create('power_supplies', function (Blueprint $table) {
            $this->part($table);
            $table->unsignedSmallInteger('watts')->nullable()->index();
            $table->string('form_factor')->nullable(); // ATX, SFX, SFX-L
            $table->string('atx_version')->nullable();
            $table->string('efficiency')->nullable(); // 80 PLUS: Standard, Bronze ... Titanium
            $table->string('modular')->nullable(); // full, semi, no
            $table->decimal('length_mm', 6, 1)->nullable();
            // numbers of connectors; null: the manufacturer gives no list
            $table->unsignedSmallInteger('pcie_16pin')->nullable();
            $table->unsignedSmallInteger('pcie_16pin_w')->nullable(); // the most one of them gives
            $table->unsignedSmallInteger('pcie_8pin')->nullable();
            $table->unsignedSmallInteger('cpu_connectors')->nullable();
            $table->unsignedSmallInteger('sata')->nullable();
            $table->unsignedSmallInteger('molex')->nullable();
        });

        Schema::create('pc_cases', function (Blueprint $table) {
            $this->part($table);
            $table->string('case_type')->nullable();
            $table->string('motherboards')->nullable(); // "ATX, Micro-ATX, Mini-ITX", the largest first
            // the longest part that surely fits; null: not stated, or no limit (a test bench)
            $table->decimal('max_gpu_mm', 6, 1)->nullable();
            $table->decimal('max_cooler_mm', 6, 1)->nullable();
            $table->decimal('max_psu_mm', 6, 1)->nullable();
            $table->string('psu_form_factor')->nullable();
            $table->string('radiators')->nullable(); // "front 360, top 280, rear 120", "none"
            $table->unsignedSmallInteger('max_radiator_mm')->nullable(); // 0: none fits, null: not stated
            $table->unsignedSmallInteger('expansion_slots')->nullable();
            $table->unsignedSmallInteger('bays_35')->nullable();
            $table->string('size_mm')->nullable(); // "591 x 565 x 250", the longest side first
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pc_cases');
        Schema::dropIfExists('power_supplies');
        Schema::dropIfExists('graphics_cards');
    }

    private function part(Blueprint $table): void
    {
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
        $table->timestamps();
    }
};

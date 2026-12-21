<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tables for picking parts: motherboards, cpus, memories, storage devices and which part is validated on which
 * motherboard. They are filled by `app:import-parts` from the parser's API.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('motherboards', function (Blueprint $table) {
            $table->string('platform')->nullable()->after('category'); // Intel / AMD
            $table->string('model')->nullable()->after('title');
            $table->string('socket')->nullable()->index()->after('model');
            $table->string('chipset')->nullable()->index()->after('socket');
            $table->string('form_factor')->nullable()->after('chipset');
            $table->string('memory_type')->nullable()->after('form_factor'); // DDR5, "DDR4/DDR5"
            $table->unsignedSmallInteger('memory_slots')->nullable()->after('memory_type');
            $table->unsignedInteger('max_memory_gb')->nullable()->after('memory_slots');
            $table->text('image')->nullable()->after('max_memory_gb');
            $this->exact($table->string('link')->nullable())->change();
            $table->unique('link');
        });

        // the old tables were made for reading CPUs out of the raw support lists and were never filled
        Schema::dropIfExists('cpu_motherboard');
        Schema::dropIfExists('cpus');

        Schema::create('cpus', function (Blueprint $table) {
            $table->id();
            $this->exact($table->string('key'))->unique(); // INTEL|13900K
            $table->string('brand');
            $table->string('series')->nullable();
            $table->string('model');
            $table->string('name');
            $table->string('socket')->nullable()->index();
            $table->unsignedSmallInteger('cores')->nullable();
            $table->string('frequency')->nullable();
            $table->string('tdp')->nullable();
            $table->string('l2')->nullable();
            $table->string('l3')->nullable();
            $table->timestamps();
        });

        Schema::create('memories', function (Blueprint $table) {
            $table->id();
            $this->exact($table->string('key'))->unique(); // vendor|part number|size
            $table->string('vendor')->index();
            $table->string('part_number');
            $table->string('size')->nullable(); // 2x32GB
            $table->unsignedSmallInteger('modules')->nullable();
            $table->unsignedInteger('module_gb')->nullable();
            $table->unsignedInteger('total_gb')->nullable();
            $table->string('type')->nullable()->index(); // DDR4 / DDR5
            $table->string('speed')->nullable();
            $table->string('ss_ds')->nullable();
            $table->string('chip')->nullable();
            $table->string('timing')->nullable();
            $table->string('voltage')->nullable();
            $table->string('xmp_expo')->nullable();
            $table->timestamps();
        });

        Schema::create('storage_devices', function (Blueprint $table) {
            $table->id();
            $this->exact($table->string('key'))->unique(); // vendor|model
            $table->string('vendor')->index();
            $table->string('model');
            $table->string('type')->nullable()->index();
            $table->string('interface')->nullable();
            $table->string('size')->nullable();
            $table->timestamps();
        });

        Schema::create('cpu_motherboard', function (Blueprint $table) {
            $table->foreignId('motherboard_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cpu_id')->constrained()->cascadeOnDelete();
            $table->string('stepping')->nullable();
            $table->string('bios')->nullable(); // validated since this BIOS
            $table->text('note')->nullable();
            $table->primary(['motherboard_id', 'cpu_id']);
        });

        Schema::create('memory_motherboard', function (Blueprint $table) {
            $table->foreignId('motherboard_id')->constrained()->cascadeOnDelete();
            $table->foreignId('memory_id')->constrained()->cascadeOnDelete();
            $table->string('run_speed')->nullable(); // the speed validated on this motherboard
            $table->string('dimm')->nullable(); // number of modules validated: "1,2"
            $table->text('note')->nullable();
            $table->primary(['motherboard_id', 'memory_id']);
        });

        Schema::create('motherboard_storage_device', function (Blueprint $table) {
            $table->foreignId('motherboard_id')->constrained()->cascadeOnDelete();
            $table->foreignId('storage_device_id')->constrained()->cascadeOnDelete();
            $table->primary(['motherboard_id', 'storage_device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motherboard_storage_device');
        Schema::dropIfExists('memory_motherboard');
        Schema::dropIfExists('cpu_motherboard');
        Schema::dropIfExists('storage_devices');
        Schema::dropIfExists('memories');
        Schema::dropIfExists('cpus');

        Schema::table('motherboards', function (Blueprint $table) {
            $table->dropUnique(['link']);
            $table->dropIndex(['socket']);
            $table->dropIndex(['chipset']);
        });
        Schema::table('motherboards', function (Blueprint $table) {
            $table->string('link')->nullable()->change();
            $table->dropColumn(['platform', 'model', 'socket', 'chipset', 'form_factor', 'memory_type',
                'memory_slots', 'max_memory_gb', 'image']);
        });

        // the tables as the earlier migrations left them
        Schema::create('cpus', function (Blueprint $table) {
            $table->id();
            $table->string('custom_name')->nullable();
            $table->string('cpu_no')->nullable();
            $table->integer('core')->nullable();
            $table->string('frequency')->nullable();
            $table->string('processor')->nullable();
            $table->string('socket')->nullable();
            $table->string('wattage')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });
        Schema::create('cpu_motherboard', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cpu_id')->constrained('cpus')->onDelete('cascade');
            $table->foreignId('motherboard_id')->constrained('motherboards')->onDelete('cascade');
            $table->timestamps();
            $table->unique(['cpu_id', 'motherboard_id']);
        });
    }

    /** Compare byte by byte, as the parser does; the default collation takes different keys for equal ones. */
    private function exact(ColumnDefinition $column): ColumnDefinition
    {
        $connection = DB::connection();
        if (! $connection instanceof MySqlConnection) {
            return $column;
        }

        return $column->collation($connection->isMaria() ? 'utf8mb4_nopad_bin' : 'utf8mb4_0900_bin');
    }
};

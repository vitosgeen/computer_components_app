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
        Schema::create('motherboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manufacturer_id')->constrained()->onDelete('cascade');
            $table->string('category')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('orig_id')->nullable(); // можна зробити унікальним, якщо треба
            $table->string('link')->nullable();
            $table->string('price')->nullable(); // якщо буде числове, краще decimal
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('motherboards');
    }
};

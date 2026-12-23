<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Builds that visitors saved: each is a public post. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_builds', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80);
            $table->text('comment')->nullable();
            // slot => {id, name}: the name stays when an import deletes the part
            $table->json('parts');
            $table->char('fingerprint', 40)->unique(); // of the title and the parts: the same post is not saved twice
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_builds');
    }
};

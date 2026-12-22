<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** An admin was anyone with the name "admin", and anyone can register with it. Those who have it now stay admins. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_admin')->default(false)->after('password'));
        // compared in PHP: for the database "Admin" is the same name
        $admins = DB::table('users')->pluck('name', 'id')->filter(fn (string $name) => $name === 'admin')->keys();
        DB::table('users')->whereIn('id', $admins)->update(['is_admin' => true]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'pic')->update(['role' => 'pic_konten']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('pic_konten')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->whereIn('role', ['pic_konten', 'pic_iklan', 'pic_artikel', 'pic_video'])
            ->update(['role' => 'pic']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('pic')->change();
        });
    }
};

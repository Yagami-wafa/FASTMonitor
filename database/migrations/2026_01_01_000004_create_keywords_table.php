<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->string('bank');            // RN001 / bank keyword lain
            $table->string('keyword');
            $table->string('theme')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['bank', 'keyword']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};

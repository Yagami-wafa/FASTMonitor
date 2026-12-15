<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16)->index();
            $table->string('code')->nullable()->unique();          // VD0001 / IK0001 / AR0001
            $table->date('scheduled_date')->index();
            $table->string('day_name', 12)->nullable();             // Jumat (auto from date)
            $table->string('theme')->nullable();
            $table->string('title')->nullable();
            $table->text('source')->nullable();
            $table->string('image_position', 8)->nullable();
            $table->string('pic')->nullable()->index();

            // status columns (see App\Enums\ContentType::statusColumns)
            $table->string('design_status', 12)->default('BELUM BUAT');
            $table->string('upload_status', 12)->default('BELUM BUAT');
            $table->string('story_status', 12)->default('BELUM BUAT');
            $table->string('video_build_status', 12)->default('BELUM BUAT');
            $table->string('video_edit_status', 12)->default('BELUM BUAT');

            // video specific
            $table->string('video_stage', 12)->default('ide');
            $table->date('build_date')->nullable();
            $table->date('edit_date')->nullable();
            $table->date('upload_date')->nullable();
            $table->string('final_video_title')->nullable();

            $table->text('notes')->nullable();                       // keterangan + prompt chatgpt
            $table->text('prompt_chatgpt')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_items');
    }
};

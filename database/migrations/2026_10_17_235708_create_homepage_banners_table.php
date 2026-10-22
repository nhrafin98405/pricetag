<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_banners', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->string('slug', 180)->unique();

            $table->string('placement', 60)->default('hero')->index();

            $table->string('eyebrow', 150)->nullable();
            $table->string('title', 255)->nullable();
            $table->text('subtitle')->nullable();

            $table->string('desktop_image', 500)->nullable();
            $table->string('mobile_image', 500)->nullable();
            $table->string('image_alt', 255)->nullable();

            $table->string('desktop_video', 500)->nullable();
            $table->string('mobile_video', 500)->nullable();

            $table->string('button_text', 100)->nullable();
            $table->string('button_url', 1000)->nullable();
            $table->string('secondary_button_text', 100)->nullable();
            $table->string('secondary_button_url', 1000)->nullable();

            $table->string('text_alignment', 30)->default('left');
            $table->string('content_position', 30)->nullable();
            $table->json('settings')->nullable();

            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['is_active', 'placement', 'sort_order'],
                'homepage_banners_active_placement_sort_index'
            );

            $table->index(
                ['starts_at', 'ends_at'],
                'homepage_banners_schedule_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_banners');
    }
};
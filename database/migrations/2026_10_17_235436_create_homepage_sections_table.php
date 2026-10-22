<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_sections', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('type', 60)->index();

            $table->string('title', 255)->nullable();
            $table->string('subtitle', 500)->nullable();

            $table->json('settings')->nullable();

            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();

            $table->timestamp('starts_at')->nullable()->index();
            $table->timestamp('ends_at')->nullable()->index();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['is_active', 'sort_order'],
                'homepage_sections_active_sort_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_sections');
    }
};
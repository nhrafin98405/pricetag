<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_section_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('homepage_section_id')
                ->constrained('homepage_sections')
                ->cascadeOnDelete();

            // Supported types: product, category, collection
            $table->string('item_type', 30);
            $table->unsignedBigInteger('item_id');

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->json('settings')->nullable();

            $table->timestamps();

            $table->unique(
                ['homepage_section_id', 'item_type', 'item_id'],
                'homepage_section_items_unique_item'
            );

            $table->index(
                ['homepage_section_id', 'is_active', 'sort_order'],
                'homepage_section_items_display_index'
            );

            $table->index(
                ['item_type', 'item_id'],
                'homepage_section_items_target_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_section_items');
    }
};
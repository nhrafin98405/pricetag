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
        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Stock Location
            |--------------------------------------------------------------------------
            */
            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->foreignId('location_id')
                ->constrained('inventory_locations')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Product Reference
            |--------------------------------------------------------------------------
            */
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('product_variant_id')
                ->nullable()
                ->constrained('product_variants')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Generated Variant Key
            |--------------------------------------------------------------------------
            | Simple Product: 0
            | Variant Product: Actual Variant ID
            |
            | Prevents duplicate stock records when product_variant_id
            | is NULL, because NULL values are treated as 0.
            */
            $table->unsignedBigInteger('product_variant_key')
                ->storedAs('COALESCE(product_variant_id, 0)');

            /*
            |--------------------------------------------------------------------------
            | Stock Quantity
            |--------------------------------------------------------------------------
            */
            $table->unsignedInteger('quantity')->default(0);

            $table->unsignedInteger('reserved_quantity')->default(0);

            /*
            |--------------------------------------------------------------------------
            | Reorder Configuration
            |--------------------------------------------------------------------------
            */
            $table->unsignedInteger('reorder_level')->default(0);

            $table->unsignedInteger('reorder_quantity')->default(0);

            /*
            |--------------------------------------------------------------------------
            | Status & Stock Count
            |--------------------------------------------------------------------------
            */
            $table->boolean('status')->default(true)->index();

            $table->timestamp('last_counted_at')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Unique Stock Record
            |--------------------------------------------------------------------------
            | One product/variant per warehouse and location.
            | Database-level duplicate protection.
            */
            $table->unique(
                [
                    'warehouse_id',
                    'location_id',
                    'product_id',
                    'product_variant_key',
                ],
                'inventory_stocks_unique'
            );

            /*
            |--------------------------------------------------------------------------
            | Performance Indexes
            |--------------------------------------------------------------------------
            */
            $table->index(
                ['warehouse_id', 'location_id', 'status'],
                'inventory_stocks_location_status_index'
            );

            $table->index(
                ['product_id', 'product_variant_id', 'status'],
                'inventory_stocks_product_variant_status_index'
            );

            $table->index(
                ['status', 'reorder_level'],
                'inventory_stocks_reorder_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_stocks');
    }
};

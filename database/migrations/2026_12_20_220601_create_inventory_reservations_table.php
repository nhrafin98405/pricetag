
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Order Item Reference
            |--------------------------------------------------------------------------
            */
            $table->foreignId('order_item_id')
                ->constrained('order_items')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Inventory Stock Reference
            |--------------------------------------------------------------------------
            */
            $table->foreignId('inventory_stock_id')
                ->constrained('inventory_stocks')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Reserved Quantity
            |--------------------------------------------------------------------------
            */
            $table->unsignedInteger('quantity');

            /*
            |--------------------------------------------------------------------------
            | Reservation Lifecycle
            |--------------------------------------------------------------------------
            | reserved = Stock is currently reserved
            | released = Reservation was released
            | deducted = Physical stock was deducted
            */
            $table->string('status', 20)->default('reserved');

            $table->timestamp('reserved_at')->useCurrent();

            $table->timestamp('released_at')->nullable();

            $table->timestamp('deducted_at')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Performance Indexes
            |--------------------------------------------------------------------------
            */
            $table->index(
                ['order_item_id', 'status'],
                'inventory_reservations_order_item_status_index'
            );

            $table->index(
                ['inventory_stock_id', 'status'],
                'inventory_reservations_stock_status_index'
            );

            $table->index(
                ['order_item_id', 'inventory_stock_id'],
                'inventory_reservations_item_stock_index'
            );

            $table->index(
                ['status', 'reserved_at'],
                'inventory_reservations_status_reserved_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_reservations');
    }
};

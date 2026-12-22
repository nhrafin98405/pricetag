
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            /*
             * Preserve the index required by the user_id foreign key
             * before removing the old composite unique index.
             */
            $table->index('user_id', 'carts_user_id_index');

            $table->dropUnique('carts_user_status_unique');
            $table->dropUnique('carts_session_status_unique');

            /*
             * Only active carts participate in uniqueness.
             */
            $table->unsignedBigInteger('active_user_id')
                ->nullable()
                ->storedAs(
                    "CASE WHEN status = 'active' THEN user_id ELSE NULL END"
                );

            $table->string('active_session_id', 191)
                ->nullable()
                ->storedAs(
                    "CASE WHEN status = 'active' THEN session_id ELSE NULL END"
                );

            $table->unique(
                'active_user_id',
                'carts_active_user_unique'
            );

            $table->unique(
                'active_session_id',
                'carts_active_session_unique'
            );

            /*
             * Link a converted cart to its order.
             */
            $table->foreignId('converted_order_id')
                ->nullable()
                ->constrained('orders')
                ->nullOnDelete();

            $table->unique(
                'converted_order_id',
                'carts_converted_order_id_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique('carts_active_user_unique');
            $table->dropUnique('carts_active_session_unique');
            $table->dropUnique('carts_converted_order_id_unique');

            $table->dropForeign(['converted_order_id']);

            $table->dropColumn([
                'active_user_id',
                'active_session_id',
                'converted_order_id',
            ]);

            $table->unique(
                ['user_id', 'status'],
                'carts_user_status_unique'
            );

            $table->unique(
                ['session_id', 'status'],
                'carts_session_status_unique'
            );

            // The restored composite unique index supports the FK.
            $table->dropIndex('carts_user_id_index');
        });
    }
};

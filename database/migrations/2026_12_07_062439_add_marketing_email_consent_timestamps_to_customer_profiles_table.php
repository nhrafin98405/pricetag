<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->timestamp('marketing_email_opted_in_at')
                ->nullable()
                ->after('marketing_email_opt_in');

            $table->timestamp('marketing_email_unsubscribed_at')
                ->nullable()
                ->after('marketing_email_opted_in_at');
        });
    }

    public function down(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'marketing_email_opted_in_at',
                'marketing_email_unsubscribed_at',
            ]);
        });
    }
};

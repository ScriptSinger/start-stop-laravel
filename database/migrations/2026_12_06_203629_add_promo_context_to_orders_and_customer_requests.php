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
        Schema::table('orders_and_customer_requests', function (Blueprint $table) {
            foreach (['orders', 'customer_requests'] as $tableName) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->json('promo_context')->nullable();
                });
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders_and_customer_requests', function (Blueprint $table) {
            foreach (['orders', 'customer_requests'] as $tableName) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('promo_context');
                });
            }
        });
    }
};

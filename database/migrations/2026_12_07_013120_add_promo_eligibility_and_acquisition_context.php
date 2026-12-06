<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('promo_eligible')->default(false);
        });
        DB::table('categories')->whereIn('slug', ['akkumulyatori', 'moto-akkumulyatori', 'gruzovie-akkumulyatori', 'akkumu'])
            ->update(['promo_eligible' => true]);
        foreach (['orders', 'customer_requests'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->json('acquisition_context')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['orders', 'customer_requests'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('acquisition_context');
            });
        }
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('promo_eligible');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_hours_exceptions', function (Blueprint $table) {
            $table->date('day')->primary();
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
        });

        DB::table('store_hours_exceptions')->insert([
            ['day' => '2027-01-01'],
            ['day' => '2027-01-02'],
            ['day' => '2027-01-03'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('store_hours_exceptions');
    }
};

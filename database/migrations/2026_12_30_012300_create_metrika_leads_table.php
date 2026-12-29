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
        Schema::create('metrika_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_request_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('counter_id', 32);
            $table->string('yclid', 32);
            $table->string('goal', 32);
            $table->unsignedBigInteger('occurred_at');
            $table->string('status', 20)->default('pending');
            $table->string('upload_id', 32)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at');
            $table->index(['status', 'available_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metrika_leads');
    }
};

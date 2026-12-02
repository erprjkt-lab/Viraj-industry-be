<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('location_id');
            $table->string('batch_no', 100)->default('GENERAL');
            $table->string('heat_no', 100)->default('NA');
            $table->string('serial_no', 100)->default('NA');
            $table->decimal('qty', 18, 3)->default(0);
            $table->decimal('avg_rate', 18, 2)->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->foreign('location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->unique(['item_id', 'location_id', 'batch_no', 'heat_no', 'serial_no'], 'item_stocks_unique_key');
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_stocks');
    }
};

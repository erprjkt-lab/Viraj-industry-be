<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opening_stock_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('opening_stock_id');
            $table->unsignedBigInteger('item_id')->default(0);
            $table->unsignedBigInteger('location_id');
            $table->string('batch_no', 100)->default('GENERAL');
            $table->string('heat_no', 100)->default('NA');
            $table->string('serial_no', 100)->default('NA');
            $table->decimal('qty', 18, 3);
            $table->decimal('rate', 18, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('opening_stock_id')
                ->references('id')->on('opening_stocks')
                ->onDelete('cascade');
            $table->foreign('location_id')->references('id')->on('location_master')->onDelete('restrict');

            $table->index('item_id');
            $table->index('location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opening_stock_items');
    }
};

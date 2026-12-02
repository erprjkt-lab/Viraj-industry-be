<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cutting_jobs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('raw_item_id');
            $table->unsignedBigInteger('store_location_id');
            $table->decimal('issued_qty', 18, 3);
            $table->decimal('cut_qty', 18, 3)->default(0);
            $table->decimal('end_piece_qty', 18, 3)->default(0);
            $table->decimal('returned_qty', 18, 3)->default(0);
            $table->tinyInteger('status')->default(0);
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->unsignedBigInteger('return_stock_movement_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('raw_item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('store_location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->foreign('stock_movement_id')->references('id')->on('stock_movement')->onDelete('restrict');
            $table->foreign('return_stock_movement_id')->references('id')->on('stock_movement')->onDelete('restrict');
            $table->index(['job_card_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cutting_jobs');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_receipts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('process_log_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('store_location_id');
            $table->decimal('received_qty', 18, 3);
            $table->dateTime('received_at');
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('process_log_id')->references('id')->on('process_logs')->onDelete('restrict');
            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('store_location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->foreign('stock_movement_id')->references('id')->on('stock_movement')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_receipts');
    }
};

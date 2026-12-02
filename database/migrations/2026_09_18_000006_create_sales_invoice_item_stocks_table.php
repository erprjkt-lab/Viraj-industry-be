<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_invoice_item_stocks', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('sales_invoice_item_id');
            $table->unsignedBigInteger('location_id');
            $table->string('batch_no', 50)->nullable();
            $table->string('heat_no', 50)->nullable();
            $table->string('serial_no', 50)->nullable();
            $table->decimal('qty', 18, 4);
            $table->unsignedBigInteger('stock_movement_id')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('sales_invoice_item_id')
                ->references('id')->on('sales_invoice_items')
                ->onDelete('cascade');

            $table->foreign('location_id')
                ->references('id')->on('location_master')
                ->onDelete('restrict');

            $table->foreign('stock_movement_id')
                ->references('id')->on('stock_movement')
                ->onDelete('restrict');

            $table->index('location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_invoice_item_stocks');
    }
};

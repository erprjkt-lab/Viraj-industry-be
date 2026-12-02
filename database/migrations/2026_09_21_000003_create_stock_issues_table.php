<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_issues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_requisition_item_id');
            $table->unsignedBigInteger('store_location_id');
            $table->string('batch_no', 100)->nullable();
            $table->string('heat_no', 100)->nullable();
            $table->decimal('issued_qty', 18, 3);
            $table->date('issue_date');
            $table->unsignedBigInteger('issued_by');
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('stock_requisition_item_id')->references('id')->on('stock_requisition_items')->onDelete('restrict');
            $table->foreign('store_location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->foreign('issued_by')->references('id')->on('employees')->onDelete('restrict');
            $table->foreign('stock_movement_id')->references('id')->on('stock_movement')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_issues');
    }
};

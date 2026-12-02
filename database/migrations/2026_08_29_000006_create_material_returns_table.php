<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_bom_requirement_id');
            $table->unsignedBigInteger('store_location_id');
            $table->string('batch_no', 50)->nullable();
            $table->string('heat_no', 50)->nullable();
            $table->decimal('returned_qty', 18, 3);
            $table->date('return_date');
            $table->unsignedBigInteger('returned_by');
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_bom_requirement_id')->references('id')->on('job_card_bom_requirements')->onDelete('restrict');
            $table->foreign('store_location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->foreign('returned_by')->references('id')->on('employees')->onDelete('restrict');
            $table->foreign('stock_movement_id')->references('id')->on('stock_movement')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_returns');
    }
};

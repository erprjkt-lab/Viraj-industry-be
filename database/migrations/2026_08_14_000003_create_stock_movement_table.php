<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movement', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('location_id');
            $table->string('batch_no', 100)->default('GENERAL');
            $table->string('heat_no', 100)->default('NA');
            $table->string('serial_no', 100)->default('NA');
            $table->tinyInteger('transaction_type');
            $table->unsignedBigInteger('trans_id');
            $table->unsignedBigInteger('trans_item_id');
            $table->dateTime('transaction_date');
            $table->decimal('quantity', 18, 3);
            $table->tinyInteger('in_out');
            $table->decimal('rate', 18, 2)->nullable();
            $table->unsignedBigInteger('reference_movement_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('location_id')->references('id')->on('location_master')->onDelete('restrict');
            $table->foreign('reference_movement_id')->references('id')->on('stock_movement')->onDelete('restrict');
            $table->index('item_id');
            $table->index('trans_id');
            $table->index('trans_item_id');
            $table->index('transaction_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movement');
    }
};

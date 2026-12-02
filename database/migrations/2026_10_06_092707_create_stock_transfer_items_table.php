<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('stock_transfer_id');
            $table->unsignedBigInteger('item_id')->default(0);
            $table->string('batch_no', 100)->default('GENERAL');
            $table->string('heat_no', 100)->default('NA');
            $table->string('serial_no', 100)->default('NA');
            $table->decimal('qty', 18, 3);
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('stock_movement_out_id')->nullable();
            $table->unsignedBigInteger('stock_movement_in_id')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('stock_transfer_id')
                ->references('id')->on('stock_transfers')
                ->onDelete('cascade');

            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
    }
};

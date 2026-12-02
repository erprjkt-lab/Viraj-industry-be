<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_requisition_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('stock_requisition_id');
            $table->unsignedBigInteger('item_id')->default(0);
            $table->decimal('required_qty', 18, 4)->default(0);
            $table->unsignedBigInteger('uom_id')->default(0);
            $table->decimal('pending_qty', 18, 4)->default(0);
            $table->text('remarks')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('stock_requisition_id')
                ->references('id')->on('stock_requisitions')
                ->onDelete('cascade');

            $table->index('item_id');
            $table->index('uom_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_requisition_items');
    }
};

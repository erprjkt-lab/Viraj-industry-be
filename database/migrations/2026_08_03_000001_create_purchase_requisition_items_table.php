<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requisition_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('purchase_requisition_id');
            $table->unsignedBigInteger('item_id')->default(0);
            $table->text('item_description')->nullable();
            $table->decimal('required_qty', 18, 4)->default(0);
            $table->unsignedBigInteger('uom_id')->default(0);
            $table->date('required_date')->nullable();
            $table->decimal('pending_qty', 18, 4)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('purchase_requisition_id')
                ->references('id')->on('purchase_requisitions')
                ->onDelete('cascade');

            $table->index('item_id');
            $table->index('uom_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_requisition_items');
    }
};

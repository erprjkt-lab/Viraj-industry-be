<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('stock_adjustment_id');
            $table->unsignedBigInteger('item_id')->default(0);
            $table->string('batch_no', 100)->default('GENERAL');
            $table->string('heat_no', 100)->default('NA');
            $table->decimal('system_qty', 18, 3)->default(0);
            $table->decimal('physical_qty', 18, 3)->default(0);
            $table->decimal('variance_qty', 18, 3)->default(0);
            $table->text('remarks')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('stock_adjustment_id')
                ->references('id')->on('stock_adjustments')
                ->onDelete('cascade');

            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_bom', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('component_item_id');
            $table->decimal('quantity_per_unit', 12, 4);
            $table->unsignedBigInteger('uom_id');
            $table->decimal('scrap_allowance_percent', 5, 2)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('component_item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('uom_id')->references('id')->on('uoms')->onDelete('restrict');
            $table->index('item_id');
            $table->index('component_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_bom');
    }
};

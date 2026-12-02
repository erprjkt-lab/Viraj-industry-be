<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_costing_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('costing_id');
            $table->string('material_name', 150);
            $table->decimal('rate', 15, 3)->default(0);
            $table->decimal('batch', 15, 3);
            $table->decimal('use_material', 15, 3)->default(0);
            $table->decimal('costing', 15, 6)->default(0);
            $table->unsignedInteger('sequence_no')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('costing_id')->references('id')->on('item_costings')->onDelete('cascade');
            $table->index(['costing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_costing_items');
    }
};

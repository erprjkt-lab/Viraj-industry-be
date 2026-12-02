<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_costings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->decimal('batch', 15, 3);
            $table->decimal('casting_price', 15, 2);
            $table->decimal('total_cost', 15, 6)->default(0);
            $table->decimal('difference', 15, 6)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->index(['item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_costings');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per price change; a price runs until the next row's effective_from.
        Schema::create('customer_item_prices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('party_id');
            $table->unsignedBigInteger('item_id');
            $table->decimal('rate', 18, 4);
            $table->date('effective_from');
            $table->string('remark', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('party_id')->references('id')->on('party_master')->onDelete('restrict');
            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->index(['party_id', 'item_id', 'effective_from']);
            $table->index('effective_from');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_item_prices');
    }
};

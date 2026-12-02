<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_card_bom_requirements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('process_id')->nullable();
            $table->unsignedBigInteger('component_item_id');
            $table->decimal('required_qty', 18, 3)->default(0);
            $table->decimal('issued_qty', 18, 3)->default(0);
            $table->decimal('returned_qty', 18, 3)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('component_item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->unique(['job_card_id', 'component_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_bom_requirements');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_card_challan_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('challan_id');
            $table->unsignedBigInteger('challan_request_id');
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('process_id');
            $table->decimal('dispatched_qty', 18, 3);
            $table->decimal('received_qty', 18, 3)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('challan_id')->references('id')->on('job_card_challans')->onDelete('cascade');
            $table->foreign('challan_request_id')->references('id')->on('job_card_challan_requests')->onDelete('restrict');
            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->index('challan_id');
            $table->index(['job_card_id', 'process_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_challan_items');
    }
};

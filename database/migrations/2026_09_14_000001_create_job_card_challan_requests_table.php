<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_card_challan_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('process_id');
            $table->decimal('requested_qty', 18, 3);
            $table->decimal('dispatched_qty', 18, 3)->default(0);
            $table->decimal('consumed_qty', 18, 3)->default(0);
            $table->tinyInteger('status')->default(0);
            $table->unsignedBigInteger('requested_by');
            $table->dateTime('requested_at');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('requested_by')->references('id')->on('employees')->onDelete('restrict');
            $table->index(['job_card_id', 'process_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_challan_requests');
    }
};

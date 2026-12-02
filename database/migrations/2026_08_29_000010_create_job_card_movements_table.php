<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_card_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('from_process_id');
            $table->unsignedBigInteger('to_process_id');
            $table->decimal('moved_qty', 18, 3);
            $table->dateTime('moved_at');
            $table->unsignedBigInteger('moved_by');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('from_process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('to_process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('moved_by')->references('id')->on('employees')->onDelete('restrict');
            $table->index('job_card_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_movements');
    }
};

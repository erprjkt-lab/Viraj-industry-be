<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_card_routes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('process_id');
            $table->unsignedInteger('sequence_no');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('cascade');
            $table->foreign('process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->unique(['job_card_id', 'sequence_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_routes');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rejections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('process_id');
            $table->unsignedBigInteger('process_log_id')->nullable();
            $table->decimal('rejected_qty', 18, 3);
            $table->string('reason_code', 50)->nullable();
            $table->tinyInteger('review_status')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('process_log_id')->references('id')->on('process_logs')->onDelete('restrict');
            $table->index(['job_card_id', 'review_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rejections');
    }
};

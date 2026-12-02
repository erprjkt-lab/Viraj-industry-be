<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cutting_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cutting_job_id');
            $table->date('log_date');
            $table->decimal('qty_cut', 18, 3);
            $table->unsignedBigInteger('operator_id');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('cutting_job_id')->references('id')->on('cutting_jobs')->onDelete('cascade');
            $table->foreign('operator_id')->references('id')->on('employees')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cutting_logs');
    }
};

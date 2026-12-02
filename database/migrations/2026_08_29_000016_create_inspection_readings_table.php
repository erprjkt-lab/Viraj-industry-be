<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_readings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('inspection_report_id');
            $table->unsignedBigInteger('parameter_id');
            $table->date('reading_date');
            $table->unsignedBigInteger('inspected_by');
            $table->unsignedInteger('sampling_qty');
            $table->decimal('measured_value', 14, 4);
            $table->decimal('tolerance_min', 14, 4)->nullable();
            $table->decimal('tolerance_max', 14, 4)->nullable();
            $table->tinyInteger('result');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('inspection_report_id')->references('id')->on('inspection_reports')->onDelete('cascade');
            $table->foreign('parameter_id')->references('id')->on('inspection_parameters')->onDelete('restrict');
            $table->foreign('inspected_by')->references('id')->on('employees')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_readings');
    }
};

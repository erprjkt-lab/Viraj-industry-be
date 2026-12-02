<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('furnace_logs', function (Blueprint $table) {
            $table->id();
            $table->date('log_date');
            $table->unsignedBigInteger('supervisor_id')->nullable();
            $table->unsignedBigInteger('furnace_id');
            $table->unsignedBigInteger('grade_id')->nullable();
            $table->unsignedBigInteger('prepared_by')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('supervisor_id')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('furnace_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('grade_id')->references('id')->on('material_grades')->onDelete('set null');
            $table->foreign('prepared_by')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('reviewed_by')->references('id')->on('employees')->onDelete('set null');
            $table->index(['log_date', 'furnace_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('furnace_logs');
    }
};

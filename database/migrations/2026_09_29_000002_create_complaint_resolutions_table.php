<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_resolutions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_complaint_id');
            $table->string('report_number', 30);
            $table->string('report_document')->nullable();
            $table->text('action_taken');
            $table->string('customer_feedback_reference', 150)->nullable();
            $table->text('remark')->nullable();
            $table->unsignedBigInteger('resolved_by');
            $table->dateTime('resolved_at');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('customer_complaint_id')->references('id')->on('customer_complaints')->onDelete('cascade');
            $table->foreign('resolved_by')->references('id')->on('employees')->onDelete('restrict');
            $table->index('customer_complaint_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_resolutions');
    }
};

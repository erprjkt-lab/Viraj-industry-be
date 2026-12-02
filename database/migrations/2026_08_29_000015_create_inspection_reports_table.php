<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('item_id');
            $table->string('report_number', 30)->unique();
            $table->date('report_date');
            $table->unsignedBigInteger('process_id');
            $table->string('item_revision', 20)->nullable();
            $table->decimal('ok_qty', 18, 3)->default(0);
            $table->decimal('rejected_qty', 18, 3)->default(0);
            $table->string('attachment_path', 255)->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('approved_by')->references('id')->on('employees')->onDelete('restrict');
            $table->index(['job_card_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_reports');
    }
};

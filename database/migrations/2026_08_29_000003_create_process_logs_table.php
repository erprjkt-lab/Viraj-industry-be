<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id');
            $table->unsignedBigInteger('process_id');
            $table->unsignedBigInteger('previous_process_id')->nullable();
            $table->tinyInteger('performed_by_type')->default(1);
            $table->unsignedBigInteger('processor_employee_id')->nullable();
            $table->unsignedBigInteger('processor_party_id')->nullable();
            $table->unsignedBigInteger('operator_id');
            $table->unsignedBigInteger('shift_id');
            $table->date('log_date');
            $table->decimal('ok_qty', 18, 3)->default(0);
            $table->decimal('rejected_qty', 18, 3)->default(0);
            $table->decimal('bypassed_qty', 18, 3)->default(0);
            $table->unsignedBigInteger('inbound_challan_id')->nullable();
            $table->decimal('weight_kg', 12, 3)->nullable();
            $table->decimal('finished_weight_kg', 12, 3)->nullable();
            $table->decimal('conversion_ratio', 8, 4)->nullable();
            $table->unsignedInteger('production_seconds')->default(0);
            $table->unsignedInteger('downtime_seconds')->default(0);
            $table->text('remark')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('job_card_id')->references('id')->on('job_cards')->onDelete('restrict');
            $table->foreign('process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('previous_process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->foreign('processor_employee_id')->references('id')->on('employees')->onDelete('restrict');
            $table->foreign('processor_party_id')->references('id')->on('party_master')->onDelete('restrict');
            $table->foreign('operator_id')->references('id')->on('employees')->onDelete('restrict');
            $table->foreign('shift_id')->references('id')->on('shifts')->onDelete('restrict');
            $table->index(['job_card_id', 'process_id']);
            // inbound_challan_id FK is added later once job_card_challans exists.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_logs');
    }
};

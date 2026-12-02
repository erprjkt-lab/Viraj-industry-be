<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('machine_id');
            $table->unsignedBigInteger('checklist_item_id')->nullable();
            $table->tinyInteger('type');
            $table->dateTime('reported_at');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->unsignedInteger('downtime_minutes')->nullable();
            $table->unsignedBigInteger('performed_by')->nullable();
            $table->text('description')->nullable();
            $table->string('measured_value', 100)->nullable();
            $table->decimal('cost', 18, 2)->nullable();
            $table->tinyInteger('status')->default(0);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('machine_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('checklist_item_id')->references('id')->on('maintenance_checklist_items')->onDelete('set null');
            $table->foreign('performed_by')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('approved_by')->references('id')->on('employees')->onDelete('set null');
            $table->index(['machine_id', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_logs');
    }
};

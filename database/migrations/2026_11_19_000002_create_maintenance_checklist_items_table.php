<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->string('item_text', 255);
            $table->unsignedInteger('frequency_value');
            $table->string('frequency_unit', 20);
            $table->date('last_done_at')->nullable();
            $table->date('next_due_at');
            $table->unsignedInteger('sequence_no')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('schedule_id')->references('id')->on('maintenance_schedules')->onDelete('cascade');
            $table->index(['schedule_id']);
            $table->index(['next_due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_checklist_items');
    }
};

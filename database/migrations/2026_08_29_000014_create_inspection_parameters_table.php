<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_parameters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('process_id');
            $table->tinyInteger('param_type')->unsigned();
            $table->string('parameter', 255);
            $table->string('specification', 255);
            $table->decimal('min', 14, 4)->nullable();
            $table->decimal('max', 14, 4)->nullable();
            $table->string('machine_tool', 255)->nullable();
            $table->string('instrument', 255)->nullable();
            $table->string('char_class', 50)->nullable();
            $table->string('size', 100)->nullable();
            $table->decimal('frequency', 10, 2)->nullable();
            $table->enum('freq_unit', ['Hrs', 'Lot'])->nullable();
            $table->text('reaction_plan')->nullable();
            $table->string('control_method', 255)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('item_id')->references('id')->on('item_master')->onDelete('restrict');
            $table->foreign('process_id')->references('id')->on('processes')->onDelete('restrict');
            $table->index(['item_id', 'process_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_parameters');
    }
};

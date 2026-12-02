<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_grades', function (Blueprint $table) {
            $table->id();
            $table->string('material_grade', 100)->unique();
            $table->string('material_type', 100)->nullable();
            $table->string('standard', 100)->nullable();
            $table->string('specification', 255)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_grades');
    }
};

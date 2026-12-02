<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labour_costs', function (Blueprint $table) {
            $table->id();
            $table->date('entry_date');
            $table->string('month');
            $table->integer('year');
            $table->decimal('total_casting', 15, 2);
            $table->decimal('total_salary', 15, 2);
            $table->decimal('cost_per_kg', 15, 6)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('labour_costs');
    }
};

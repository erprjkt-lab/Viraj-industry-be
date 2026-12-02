<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('employees')->whereNull('branch')->update(['branch' => 0]);
        DB::table('employees')->whereNull('department_id')->update(['department_id' => 0]);
        DB::table('employees')->whereNull('designation_id')->update(['designation_id' => 0]);
        DB::table('employees')->whereNull('shift_id')->update(['shift_id' => 0]);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('branch')->default(null)->change();
            $table->unsignedBigInteger('department_id')->default(null)->change();
            $table->unsignedBigInteger('designation_id')->default(null)->change();
            $table->unsignedBigInteger('shift_id')->default(null)->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employee_code')->nullable()->after('id');
            $table->string('employee_name')->nullable()->after('name');
            $table->string('gender')->nullable()->after('employee_name');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->unsignedBigInteger('branch')->default(0)->after('date_of_birth');
            $table->unsignedBigInteger('department_id')->default(0)->after('branch');
            $table->unsignedBigInteger('designation_id')->default(0)->after('department_id');
            $table->unsignedBigInteger('shift_id')->default(0)->after('designation_id');
            $table->date('joining_date')->nullable()->after('shift_id');
            $table->string('employee_type')->nullable()->after('joining_date');
            $table->string('status')->default('active')->after('employee_type');
            $table->string('role')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'employee_code',
                'employee_name',
                'gender',
                'date_of_birth',
                'branch',
                'department_id',
                'designation_id',
                'shift_id',
                'joining_date',
                'employee_type',
                'status',
                'role',
            ]);
        });
    }
};

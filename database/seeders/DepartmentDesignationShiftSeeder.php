<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Shift;
use Illuminate\Database\Seeder;

class DepartmentDesignationShiftSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['id' => 1, 'name' => 'Production'],
            ['id' => 2, 'name' => 'Quality'],
            ['id' => 3, 'name' => 'Stores'],
            ['id' => 4, 'name' => 'Purchase'],
            ['id' => 5, 'name' => 'Sales'],
            ['id' => 6, 'name' => 'Maintenance'],
            ['id' => 7, 'name' => 'Accounts'],
            ['id' => 8, 'name' => 'HR & Admin'],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(['id' => $department['id']], $department);
        }

        $designations = [
            ['id' => 1, 'name' => 'Manager', 'department_id' => null],
            ['id' => 2, 'name' => 'Supervisor', 'department_id' => null],
            ['id' => 3, 'name' => 'Operator', 'department_id' => 1],
            ['id' => 4, 'name' => 'Quality Inspector', 'department_id' => 2],
            ['id' => 5, 'name' => 'Store Keeper', 'department_id' => 3],
            ['id' => 6, 'name' => 'Purchase Executive', 'department_id' => 4],
            ['id' => 7, 'name' => 'Sales Executive', 'department_id' => 5],
            ['id' => 8, 'name' => 'Maintenance Technician', 'department_id' => 6],
            ['id' => 9, 'name' => 'Accountant', 'department_id' => 7],
            ['id' => 10, 'name' => 'HR Executive', 'department_id' => 8],
        ];

        foreach ($designations as $designation) {
            Designation::updateOrCreate(['id' => $designation['id']], $designation);
        }

        $shifts = [
            ['id' => 1, 'shift_name' => 'General', 'shift_start' => '09:00:00', 'shift_end' => '18:00:00', 'lunch_start' => '13:00:00', 'lunch_end' => '13:30:00'],
            ['id' => 2, 'shift_name' => 'Shift A', 'shift_start' => '06:00:00', 'shift_end' => '14:00:00', 'lunch_start' => '10:00:00', 'lunch_end' => '10:30:00'],
            ['id' => 3, 'shift_name' => 'Shift B', 'shift_start' => '14:00:00', 'shift_end' => '22:00:00', 'lunch_start' => '18:00:00', 'lunch_end' => '18:30:00'],
            ['id' => 4, 'shift_name' => 'Shift C', 'shift_start' => '22:00:00', 'shift_end' => '06:00:00', 'lunch_start' => '02:00:00', 'lunch_end' => '02:30:00'],
        ];

        foreach ($shifts as $shift) {
            Shift::updateOrCreate(['id' => $shift['id']], $shift);
        }
    }
}

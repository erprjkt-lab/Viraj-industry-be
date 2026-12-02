<?php

namespace Tests\Unit;

use App\Services\EmployeeService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmployeeServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        $this->app['db']->setDefaultConnection('sqlite');

        Schema::create('employees', function ($table) {
            $table->id();
            $table->string('employee_code')->nullable();
            $table->string('employee_name')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('username')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('password')->nullable();
            $table->string('gender')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->unsignedBigInteger('branch')->default(0);
            $table->unsignedBigInteger('department_id')->default(0);
            $table->unsignedBigInteger('designation_id')->default(0);
            $table->unsignedBigInteger('shift_id')->default(0);
            $table->date('joining_date')->nullable();
            $table->string('employee_type')->nullable();
            $table->string('status')->nullable();
            $table->string('role')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('employees');

        parent::tearDown();
    }

    public function test_create_generates_employee_code_and_defaults_integer_fields_to_zero(): void
    {
        $service = new EmployeeService();

        $employee = $service->create([
            'employee_name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'username' => 'jane',
        ]);

        $this->assertSame('EMP-0001', $employee->employee_code);
        $this->assertSame(0, $employee->branch);
        $this->assertSame(0, $employee->department_id);
        $this->assertSame(0, $employee->designation_id);
        $this->assertSame(0, $employee->shift_id);
    }
}

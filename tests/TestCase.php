<?php

namespace Tests;

use App\Models\Employee;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Tests\Feature\EmployeeMenuPermissionApiTest;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        if (str_starts_with(static::class, 'Tests\Feature\\') && ! ($this instanceof EmployeeMenuPermissionApiTest)) {
            Employee::created(function (Employee $employee) {
                if (Schema::hasTable('permissions')) {
                    $permissions = Permission::where('guard_name', 'api')->pluck('name')->all();
                    if (! empty($permissions)) {
                        $employee->givePermissionTo($permissions);
                    }
                }
            });
        }
    }
}

<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\MenuAction;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\Menu;
use App\Services\EmployeeMenuPermissionService;
use App\Services\EmployeeService;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends ApiController
{
    public function __construct(
        private EmployeeService $employeeService,
        private EmployeeMenuPermissionService $permissionService,
        private MenuService $menuService,
    ) {
        $this->middleware('permission:read employees')->only(['index', 'show']);
        $this->middleware('permission:write employees')->only('store');
        $this->middleware('permission:modify employees')->only('update');
        $this->middleware('permission:delete employees')->only('destroy');
        // Permission management requires the admin menus permission
        $this->middleware($this->lookupPermission('modify menus', 'menus'))->only(['grantMenuPermissions', 'getMenuPermissions', 'grantMenuPermissionsBulk']);
        $this->middleware($this->lookupPermission('read menus', 'menus'))->only(['menus']);
    }

    public function index(Request $request)
    {
        $employees = $this->employeeService->list($request->all());

        return $this->paginated('Employees retrieved', EmployeeResource::collection($employees), $employees);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_code' => ['nullable', 'string', 'max:50'],
            'employee_name' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'branch' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'designation_id' => ['nullable', 'integer'],
            'shift_id' => ['nullable', 'integer'],
            'joining_date' => ['nullable', 'date'],
            'employee_type' => ['nullable', 'string', 'max:100'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'work_location' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'role' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:employees,email'],
            'username' => ['nullable', 'string', 'max:255', 'unique:employees,username'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $employee = $this->employeeService->create($data);

        return $this->created('Employee created', EmployeeResource::make($employee));
    }

    public function show(Employee $employee)
    {
        $employee = $this->employeeService->find($employee->id);

        return $this->success('Employee retrieved', EmployeeResource::make($employee));
    }

    public function update(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'employee_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'employee_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gender' => ['sometimes', 'nullable', 'string', 'in:male,female,other'],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'branch' => ['sometimes', 'nullable', 'integer'],
            'department_id' => ['sometimes', 'nullable', 'integer'],
            'designation_id' => ['sometimes', 'nullable', 'integer'],
            'shift_id' => ['sometimes', 'nullable', 'integer'],
            'joining_date' => ['sometimes', 'nullable', 'date'],
            'employee_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'salary' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'work_location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'string', 'max:50'],
            'role' => ['sometimes', 'nullable', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'unique:employees,email,' . $employee->id],
            'username' => ['sometimes', 'string', 'max:255', 'unique:employees,username,' . $employee->id],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'password' => ['sometimes', 'nullable', 'string', 'min:6'],
        ]);

        $employee = $this->employeeService->update($employee, $data);

        return $this->success('Employee updated', EmployeeResource::make($employee));
    }

    public function destroy(Employee $employee)
    {
        $this->employeeService->delete($employee);

        return $this->success('Employee deleted');
    }

    /**
     * Scoped permission grant: set the actions an employee can perform on a specific menu.
     *
     * POST /v1/employees/{employee}/menus/{menu}/permissions
     * Body: {"actions": ["read", "modify"]}
     *
     * Only touches permissions belonging to this menu's module_key.
     * Granting permissions for Menu B never touches what was granted for Menu A.
     */
    public function grantMenuPermissions(Request $request, Employee $employee, Menu $menu)
    {
        $data = $request->validate([
            'actions' => ['present', 'array'],
            'actions.*' => ['string', Rule::in(MenuAction::values())],
        ]);

        $grantedActions = $this->permissionService->grantMenuPermissions(
            $employee,
            $menu,
            $data['actions']
        );

        return $this->success('Employee menu permissions updated', [
            'employee_id' => $employee->id,
            'menu_id' => $menu->id,
            'module_key' => $menu->module_key,
            'granted_actions' => $grantedActions,
        ]);
    }

    /**
     * Scoped permission grant for MULTIPLE menus at once, in a single save.
     *
     * POST /v1/employees/{employee}/menus/permissions
     * Body: {"menus": [{"menu_id": 38, "actions": ["read","write"]}, {"menu_id": 16, "actions": ["read"]}]}
     *
     * Same scoping guarantee as the single-menu endpoint — each menu in the
     * list only touches its own module_key's permissions — applied atomically
     * (one transaction) across the whole batch.
     */
    public function grantMenuPermissionsBulk(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'menus' => ['present', 'array'],
            'menus.*.menu_id' => ['required', 'integer'],
            'menus.*.actions' => ['present', 'array'],
            'menus.*.actions.*' => ['string', Rule::in(MenuAction::values())],
        ]);

        $results = $this->permissionService->grantMultipleMenuPermissions($employee, $data['menus']);

        return $this->success('Employee menu permissions updated', [
            'employee_id' => $employee->id,
            'menus' => $results,
        ]);
    }

    /**
     * Full menu tree for this employee — every menu, each annotated with
     * this employee's current granted_actions alongside the menu's
     * available_actions. The "which menus does this employee have access
     * to" view used to decide what to grant/revoke.
     *
     * GET /v1/employees/{employee}/menus
     */
    public function menus(Employee $employee)
    {
        $tree = $this->menuService->employeeMenuTree($employee);

        return $this->success('Employee menu tree retrieved', $tree);
    }

    /**
     * Get the permissions an employee currently holds for a specific menu.
     *
     * GET /v1/employees/{employee}/menus/{menu}/permissions
     */
    public function getMenuPermissions(Employee $employee, Menu $menu)
    {
        $actions = $this->permissionService->getMenuPermissions($employee, $menu);

        return $this->success('Employee menu permissions retrieved', [
            'employee_id' => $employee->id,
            'menu_id' => $menu->id,
            'module_key' => $menu->module_key,
            'available_actions' => $menu->actions ?? [],
            'granted_actions' => $actions,
        ]);
    }
}

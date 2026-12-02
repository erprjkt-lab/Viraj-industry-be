<?php

namespace App\Services;

use App\Enums\MenuAction;
use App\Models\Employee;
use App\Models\Menu;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

class EmployeeMenuPermissionService
{
    /**
     * Grant/revoke permissions for a specific menu to an employee.
     *
     * Only touches permissions belonging to the given menu's module_key.
     * Never calls global syncPermissions() — granting Menu B permissions
     * never touches what was granted for Menu A.
     *
     * @param  Employee  $employee
     * @param  Menu      $menu
     * @param  string[]  $requestedActions  e.g. ['read', 'modify']
     * @return string[]  The final set of permissions the employee holds for this menu
     */
    public function grantMenuPermissions(Employee $employee, Menu $menu, array $requestedActions): array
    {
        if (empty($menu->module_key)) {
            throw ValidationException::withMessages([
                'menu' => 'This menu is a folder/grouping menu and cannot have permissions assigned.',
            ]);
        }

        // Validate all requested actions are valid enum values
        $validActions = MenuAction::values();
        foreach ($requestedActions as $action) {
            if (! in_array($action, $validActions, true)) {
                throw ValidationException::withMessages([
                    'actions' => "Invalid action '{$action}'. Valid actions: " . implode(', ', $validActions),
                ]);
            }
        }

        // Validate requested actions are a subset of what this menu actually exposes
        $menuActions = $menu->actions ?? [];
        $invalid = array_diff($requestedActions, $menuActions);
        if (! empty($invalid)) {
            throw ValidationException::withMessages([
                'actions' => 'This menu does not support action(s): ' . implode(', ', $invalid)
                    . '. Available: ' . implode(', ', $menuActions),
            ]);
        }

        // Build the full set of possible permission names for this module
        $allModulePermissions = [];
        foreach ($menuActions as $action) {
            $allModulePermissions[$action] = "{$action} {$menu->module_key}";
        }

        // Determine what to grant and what to revoke
        $toGrant = [];
        $toRevoke = [];

        foreach ($allModulePermissions as $action => $permissionName) {
            $permission = Permission::where('name', $permissionName)
                ->where('guard_name', 'api')
                ->first();

            if (! $permission) {
                continue; // Permission doesn't exist in DB yet (shouldn't happen after sync)
            }

            if (in_array($action, $requestedActions, true)) {
                $toGrant[] = $permissionName;
            } else {
                $toRevoke[] = $permissionName;
            }
        }

        // Apply grants (givePermissionTo is idempotent, won't duplicate)
        if (! empty($toGrant)) {
            $employee->givePermissionTo($toGrant);
        }

        // Apply revocations
        if (! empty($toRevoke)) {
            $employee->revokePermissionTo($toRevoke);
        }

        // Return the final set of granted permissions for this module
        $employee->forgetCachedPermissions();

        return array_values(array_filter($menuActions, function ($action) use ($employee, $menu) {
            return $employee->hasDirectPermission("{$action} {$menu->module_key}");
        }));
    }

    /**
     * Grant/revoke permissions for MULTIPLE menus to one employee in a single save.
     *
     * Each entry is applied via the exact same scoped logic as grantMenuPermissions()
     * (one menu's save never touches another menu's permissions), wrapped in a
     * transaction so the whole batch is all-or-nothing — a bad menu_id/action in
     * one entry rolls back every entry, instead of leaving a half-applied save.
     *
     * @param  Employee  $employee
     * @param  array<int, array{menu_id: int, actions: string[]}>  $menuGrants
     * @return array<int, array{menu_id: int, module_key: string, granted_actions: string[]}>
     */
    public function grantMultipleMenuPermissions(Employee $employee, array $menuGrants): array
    {
        return DB::transaction(function () use ($employee, $menuGrants) {
            $results = [];

            foreach ($menuGrants as $grant) {
                $menu = Menu::find($grant['menu_id'] ?? null);

                if (! $menu) {
                    throw ValidationException::withMessages([
                        'menus' => "Menu id {$grant['menu_id']} does not exist.",
                    ]);
                }

                $grantedActions = $this->grantMenuPermissions($employee, $menu, $grant['actions'] ?? []);

                $results[] = [
                    'menu_id' => $menu->id,
                    'module_key' => $menu->module_key,
                    'granted_actions' => $grantedActions,
                ];
            }

            return $results;
        });
    }

    /**
     * Get the current permissions an employee holds for a specific menu.
     *
     * @return string[] Action names the employee can perform on this menu
     */
    public function getMenuPermissions(Employee $employee, Menu $menu): array
    {
        if (empty($menu->module_key)) {
            return [];
        }

        $menuActions = $menu->actions ?? [];

        return array_values(array_filter($menuActions, function ($action) use ($employee, $menu) {
            return $employee->hasDirectPermission("{$action} {$menu->module_key}");
        }));
    }
}


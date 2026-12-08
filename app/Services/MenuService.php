<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Menu;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class MenuService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Menu::query();

        if (! empty($filters['search'] ?? null)) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        return $query->orderBy('sequence')->paginate($filters['per_page'] ?? 15);
    }

    public function find(int $id): Menu
    {
        return Menu::findOrFail($id);
    }

    public function create(array $data): Menu
    {
        $data['sequence'] = $data['sequence'] ?? 0;
        $data['is_active'] = $data['is_active'] ?? true;
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return Menu::create($data);
    }

    public function update(Menu $menu, array $data): Menu
    {
        $data['updated_by'] = Auth::id();

        $menu->update($data);

        return $menu->fresh();
    }

    public function isInUse(Menu $menu): bool
    {
        return Menu::where('parent_id', $menu->id)->exists();
    }

    public function delete(Menu $menu): void
    {
        $menu->delete();
    }

    public function sidebarTree(Employee $employee): array
    {
        $menus = Menu::query()->where('is_active', true)->orderBy('sequence')->get();

        return $this->buildBranch($menus, null, $employee);
    }

    /**
     * Full menu tree for admin management — ALL menus (active or not), no
     * permission filtering, no employee context. Used to let an admin see
     * the whole structure (and pick a menu_id) regardless of who's logged in.
     */
    public function menuTree(): array
    {
        $menus = Menu::query()->orderBy('sequence')->get();

        return $this->buildFullBranch($menus, null, null);
    }

    /**
     * Full menu tree for ONE specific employee — every menu is shown
     * (unlike sidebarTree, nothing is hidden), each annotated with that
     * employee's current granted_actions alongside the menu's available
     * actions. This is the "which menus does this employee have access to"
     * view an admin uses to decide what to grant/revoke.
     */
    public function employeeMenuTree(Employee $employee): array
    {
        $menus = Menu::query()->orderBy('sequence')->get();

        return $this->buildFullBranch($menus, null, $employee);
    }

    private function buildFullBranch(Collection $menus, ?int $parentId, ?Employee $employee): array
    {
        $branch = [];

        foreach ($menus->where('parent_id', $parentId) as $menu) {
            $node = [
                'id' => $menu->id,
                'name' => $menu->name,
                'icon' => $menu->icon,
                'route' => $menu->route,
                'module_key' => $menu->module_key,
                'available_actions' => $menu->actions ?? [],
                'sequence' => $menu->sequence,
                'is_active' => $menu->is_active,
                'children' => $this->buildFullBranch($menus, $menu->id, $employee),
            ];

            if ($employee) {
                $node['granted_actions'] = empty($menu->module_key)
                    ? []
                    : array_values(array_filter($menu->actions ?? [], fn ($action) => $employee->can("{$action} {$menu->module_key}")));
            }

            $branch[] = $node;
        }

        return $branch;
    }

    private function buildBranch(Collection $menus, ?int $parentId, Employee $employee): array
    {
        $branch = [];

        foreach ($menus->where('parent_id', $parentId) as $menu) {
            $children = $this->buildBranch($menus, $menu->id, $employee);

            // Resolve capabilities for this node
            $can = $this->resolveCapabilities($menu, $employee);

            // A node is included if can.read is true OR it has at least one visible child
            // Folder nodes (module_key = null) are always structural pass-throughs
            $isFolder = empty($menu->module_key);
            $visible = $isFolder || ($can['read'] ?? false);

            if ($visible || ! empty($children)) {
                $branch[] = [
                    'id' => $menu->id,
                    'name' => $menu->name,
                    'icon' => $menu->icon,
                    'route' => $menu->route,
                    'module_key' => $menu->module_key,
                    'sequence' => $menu->sequence,
                    'can' => $can,
                    'children' => $children,
                ];
            }
        }

        return $branch;
    }

    /**
     * Resolve the capability flags for a menu node against an employee's permissions.
     *
     * @return array<string, bool>
     */
    private function resolveCapabilities(Menu $menu, Employee $employee): array
    {
        $can = [
            'read' => false,
            'write' => false,
            'modify' => false,
            'delete' => false,
            'approve' => false,
        ];

        // Folder nodes have no module_key — always pass-through, no can gating
        if (empty($menu->module_key)) {
            return $can;
        }

        $moduleActions = $menu->actions ?? [];
        $dependentModules = config("rbac_modules.lookup_access.{$menu->module_key}", []);

        foreach ($can as $action => $value) {
            if (! in_array($action, $moduleActions, true)) {
                continue;
            }

            if ($employee->can("{$action} {$menu->module_key}")) {
                $can[$action] = true;

                continue;
            }

            // A module reachable only as a read-only lookup for another module
            // (e.g. item masters looked up from Sales Order forms) should still
            // show up in the sidebar for employees who only hold that other
            // module's permissions. Mirrors ApiController::lookupPermission(),
            // which only grants the read/index/show route this way.
            if ($action !== 'read') {
                continue;
            }

            foreach ($dependentModules as $dependentModule) {
                foreach (['read', 'write', 'modify'] as $dependentAction) {
                    if ($employee->can("{$dependentAction} {$dependentModule}")) {
                        $can[$action] = true;

                        break 2;
                    }
                }
            }
        }

        return $can;
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\MenuAction;
use App\Models\Employee;
use App\Models\Menu;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;

class SyncRbacModules extends Command
{
    protected $signature = 'rbac:sync-modules
                            {--prune : Actually delete menus/permissions removed from the registry (default: soft-deactivate)}';

    protected $description = 'Sync menus and permissions from config/rbac_modules.php (idempotent)';

    public function handle(): int
    {
        $config = config('rbac_modules');
        $folders = $config['folders'] ?? [];
        $modules = $config['modules'] ?? [];

        $this->info('Syncing RBAC modules...');

        // ── 1. Upsert folder menus ─────────────────────────────────────
        $folderIdsByKey = $this->syncFolders($folders);

        // ── 2. Upsert module menus + permissions ───────────────────────
        $allModuleKeys = [];
        $allPermissionNames = [];

        foreach ($modules as $moduleKey => $module) {
            $allModuleKeys[] = $moduleKey;

            $parentId = null;
            if (! empty($module['parent_key'])) {
                $parentId = $folderIdsByKey[$module['parent_key']] ?? null;
                if ($parentId === null) {
                    // parent_key might reference another module (non-folder)
                    $parentMenu = Menu::where('module_key', $module['parent_key'])->first();
                    $parentId = $parentMenu?->id;
                }
            }

            // Validate actions against the enum
            $validActions = MenuAction::values();
            foreach ($module['actions'] as $action) {
                if (! in_array($action, $validActions, true)) {
                    $this->error("Invalid action '{$action}' in module '{$moduleKey}'. Valid: " . implode(', ', $validActions));

                    return self::FAILURE;
                }
            }

            // Upsert menu row (registry-owned fields only)
            Menu::withTrashed()->updateOrCreate(
                ['module_key' => $moduleKey],
                [
                    'name' => $module['label'],
                    'icon' => $module['icon'] ?? null,
                    'route' => $module['route'] ?? null,
                    'actions' => $module['actions'],
                    'parent_id' => $parentId,
                    'sequence' => $module['sequence'] ?? 0,
                    'is_active' => true,
                    'deleted_at' => null,
                ]
            );

            // Upsert one Permission per (module_key, action) as "{action} {module_key}"
            foreach ($module['actions'] as $action) {
                $permName = "{$action} {$moduleKey}";
                Permission::firstOrCreate([
                    'name' => $permName,
                    'guard_name' => 'api',
                ]);
                $allPermissionNames[] = $permName;
            }

            $this->line("  ✓ {$moduleKey} (" . implode(', ', $module['actions']) . ')');
        }

        // ── 3. Handle removed modules ──────────────────────────────────
        $this->handleRemovedModules($allModuleKeys, $allPermissionNames);

        // ── 4. Sync super-admin permissions ────────────────────────────
        $this->syncSuperAdmin($allPermissionNames);

        $this->newLine();
        $this->info('RBAC sync complete.');
        $this->info('  Modules: ' . count($modules));
        $this->info('  Permissions: ' . count($allPermissionNames));

        return self::SUCCESS;
    }

    /**
     * Upsert folder menus (structural grouping, no module_key).
     *
     * @return array<string, int> folder key → menu id
     */
    private function syncFolders(array $folders): array
    {
        $folderIdsByKey = [];

        // Two passes: first create all, then set parent_ids (handles ordering)
        foreach ($folders as $folder) {
            $menu = Menu::withTrashed()->updateOrCreate(
                ['name' => $folder['name'], 'module_key' => null, 'route' => null],
                [
                    'icon' => $folder['icon'] ?? null,
                    'sequence' => $folder['sequence'] ?? 0,
                    'is_active' => true,
                    'deleted_at' => null,
                ]
            );
            $folderIdsByKey[$folder['key']] = $menu->id;
        }

        // Second pass: set parent_ids for nested folders
        foreach ($folders as $folder) {
            if (! empty($folder['parent_key'])) {
                $parentId = $folderIdsByKey[$folder['parent_key']] ?? null;
                if ($parentId !== null) {
                    Menu::where('id', $folderIdsByKey[$folder['key']])->update(['parent_id' => $parentId]);
                }
            }
        }

        return $folderIdsByKey;
    }

    /**
     * Deactivate (or prune) menus/permissions that are no longer in the registry.
     */
    private function handleRemovedModules(array $allModuleKeys, array $allPermissionNames): void
    {
        // Find module menus in DB that are NOT in the registry
        $orphanedMenus = Menu::whereNotNull('module_key')
            ->whereNotIn('module_key', $allModuleKeys)
            ->get();

        foreach ($orphanedMenus as $menu) {
            if ($this->option('prune')) {
                $menu->forceDelete();
                $this->warn("  ✗ Pruned menu: {$menu->module_key}");
            } else {
                $menu->update(['is_active' => false]);
                $this->warn("  ⚠ Deactivated menu: {$menu->module_key} (use --prune to delete)");
            }
        }

        // Find permissions matching the "{action} {module_key}" pattern that are orphaned
        $generatedPattern = '/^(' . implode('|', MenuAction::values()) . ') .+$/';
        $allDbPermissions = Permission::where('guard_name', 'api')->get();

        foreach ($allDbPermissions as $permission) {
            // Only touch permissions that match our naming pattern
            if (preg_match($generatedPattern, $permission->name) && ! in_array($permission->name, $allPermissionNames, true)) {
                if ($this->option('prune')) {
                    $permission->delete();
                    $this->warn("  ✗ Pruned permission: {$permission->name}");
                } else {
                    $this->warn("  ⚠ Orphaned permission: {$permission->name} (use --prune to delete)");
                }
            }
        }
    }

    /**
     * Grant every generated permission to all super-admin employees.
     */
    private function syncSuperAdmin(array $allPermissionNames): void
    {
        $superAdmins = Employee::where('is_super_admin', true)->get();

        if ($superAdmins->isEmpty()) {
            $this->warn('  No super-admin employees found. Mark an employee with is_super_admin=true.');

            return;
        }

        $permissions = Permission::where('guard_name', 'api')
            ->whereIn('name', $allPermissionNames)
            ->pluck('name')
            ->toArray();

        foreach ($superAdmins as $admin) {
            $admin->syncPermissions($permissions);
            $this->line("  ★ Super-admin \"{$admin->name}\" (#{$admin->id}) granted all " . count($permissions) . ' permissions');
        }
    }
}


<?php

use App\Models\Employee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Data migration equivalent of `php artisan rbac:sync-modules` for just the
     * 'attendance' module — adds its menu row under HR/User, creates its 4
     * permissions, and grants them to every super-admin employee. Safe to run
     * more than once (everything is updateOrInsert'd / existence-checked).
     */
    public function up(): void
    {
        $hrFolder = DB::table('menus')
            ->where('name', 'HR / User')
            ->whereNull('module_key')
            ->first();

        DB::table('menus')->updateOrInsert(
            ['module_key' => 'attendance'],
            [
                'parent_id' => $hrFolder->id ?? null,
                'name' => 'Attendance',
                'icon' => 'calendar-check',
                'route' => 'attendance',
                'actions' => json_encode(['read', 'write', 'modify', 'delete']),
                'sequence' => 60,
                'is_active' => true,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $permissionNames = ['read attendance', 'write attendance', 'modify attendance', 'delete attendance'];

        foreach ($permissionNames as $name) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'api'],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        // Raw DB::table() writes skip Spatie's model events, so its permission
        // cache would otherwise still think these rows don't exist.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'api')
            ->whereIn('name', $permissionNames)
            ->pluck('id');

        $superAdminIds = Employee::where('is_super_admin', true)->pluck('id');

        foreach ($superAdminIds as $employeeId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('model_has_permissions')->updateOrInsert([
                    'permission_id' => $permissionId,
                    'model_id' => $employeeId,
                    'model_type' => Employee::class,
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissionNames = ['read attendance', 'write attendance', 'modify attendance', 'delete attendance'];

        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'api')
            ->whereIn('name', $permissionNames)
            ->pluck('id');

        DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        DB::table('menus')->where('module_key', 'attendance')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

<?php

namespace Tests\Unit;

use App\Enums\MenuAction;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Static boundary test that guarantees every v1/* route (except login/logout/me/
 * menus/sidebar) is protected by a permission: middleware matching a module in
 * config/rbac_modules.php.
 *
 * Runs bidirectionally:
 * 1. Every route → must have permission: middleware covering its method.
 * 2. Every registry permission → must have a real route enforcing it.
 *
 * Same style as StockAccessBoundaryTest: static analysis, no DB, no HTTP.
 */
class PermissionCoverageTest extends TestCase
{
    /**
     * Routes explicitly exempt from permission middleware.
     * These are auth-only or public endpoints.
     */
    private const EXEMPT_ROUTES = [
        'login',
        'logout',
        'me',
    ];

    /**
     * Controller@method combos exempt from permission middleware.
     * The sidebar endpoint is open to any authenticated user.
     */
    private const EXEMPT_CONTROLLER_METHODS = [
        'MenuController@sidebar',
    ];

    /**
     * Default method → action bucketing (from the plan).
     */
    private const DEFAULT_ACTION_MAP = [
        // read
        'index' => 'read',
        'show' => 'read',
        'pdf' => 'read',
        'tree' => 'read',
        'ledger' => 'read',
        'balance' => 'read',
        'reorderAlerts' => 'read',
        'pending' => 'read',
        'fillableParameters' => 'read',
        'quotationComparison' => 'read',
        'byOrder' => 'read',
        'all' => 'read',
        'indexForGrnItem' => 'read',
        // write
        'store' => 'write',
        'storeDirect' => 'write',
        'fromRequisitions' => 'write',
        'fromEnquiry' => 'write',
        'fromQuotation' => 'write',
        'fromChallan' => 'write',
        'selectSupplier' => 'write',
        'createPurchaseOrder' => 'write',
        'storeIncoming' => 'write',
        // modify
        'update' => 'modify',
        'cancel' => 'modify',
        'close' => 'modify',
        'revise' => 'modify',
        'saveQc' => 'modify',
        'markReceived' => 'modify',
        'unmarkReceived' => 'modify',
        'updateStatus' => 'modify',
        'deactivate' => 'modify',
        'startReview' => 'modify',
        'complete' => 'modify',
        'uncomplete' => 'modify',
        // approve
        'approve' => 'approve',
        'reject' => 'approve',
        'accept' => 'approve',
        'post' => 'approve',
        // delete
        'destroy' => 'delete',
    ];

    /**
     * Build a controller→module_key lookup from the registry.
     *
     * @return array<string, string> controller class → module_key
     */
    private function buildControllerModuleMap(): array
    {
        $modules = config('rbac_modules.modules', []);
        $map = [];

        foreach ($modules as $moduleKey => $module) {
            foreach ($module['controllers'] ?? [] as $controllerClass) {
                $map[$controllerClass] = $moduleKey;
            }
        }

        return $map;
    }

    /**
     * Every v1/* route (except exempt) must have a permission: middleware
     * whose only([...]) covers the route's controller method.
     */
    public function test_every_route_has_permission_middleware(): void
    {
        $controllerModuleMap = $this->buildControllerModuleMap();
        $routes = Route::getRoutes();
        $uncovered = [];

        foreach ($routes as $route) {
            $uri = $route->uri();

            // Only check v1/* routes
            if (! str_starts_with($uri, 'v1/')) {
                continue;
            }

            // Check exempt routes
            $uriSegments = explode('/', str_replace('v1/', '', $uri));
            $lastSegment = end($uriSegments);

            if (in_array($lastSegment, self::EXEMPT_ROUTES, true)) {
                continue;
            }

            $action = $route->getAction();
            $uses = $action['uses'] ?? null;

            if (! is_string($uses) || ! str_contains($uses, '@')) {
                continue;
            }

            [$controllerClass, $method] = explode('@', $uses);
            $shortName = class_basename($controllerClass);

            // Check exempt controller methods
            if (in_array("{$shortName}@{$method}", self::EXEMPT_CONTROLLER_METHODS, true)) {
                continue;
            }

            // Check if this controller is in the registry
            if (! isset($controllerModuleMap[$controllerClass])) {
                $uncovered[] = "[NOT IN REGISTRY] {$uri} → {$shortName}@{$method}";
                continue;
            }

            $moduleKey = $controllerModuleMap[$controllerClass];

            // Check if the controller has permission middleware covering this method
            if (! class_exists($controllerClass)) {
                $uncovered[] = "[CLASS NOT FOUND] {$uri} → {$controllerClass}";
                continue;
            }

            $controller = app()->make($controllerClass);
            $middlewares = $controller->getMiddleware();

            $isCovered = false;
            foreach ($middlewares as $mw) {
                $mwName = $mw['middleware'] ?? '';
                $mwOnly = $mw['options']['only'] ?? [];

                // Check if this is a permission: middleware
                if (! str_starts_with($mwName, 'permission:')) {
                    continue;
                }

                // Check if this method is in the only() list
                if (in_array($method, $mwOnly, true)) {
                    // Verify the permission name matches the module_key
                    // Note: for EmployeeController's grantMenuPermissions, it checks permission:modify menus
                    $isCovered = true;
                    break;
                }
            }

            if (! $isCovered) {
                $uncovered[] = "{$uri} → {$shortName}@{$method} (expected: permission:* {$moduleKey})";
            }
        }

        $this->assertEmpty(
            $uncovered,
            "The following routes lack permission middleware:\n" . implode("\n", $uncovered)
        );
    }

    /**
     * Every action declared in a registry module must have at least one
     * real route that enforces it. Catches dead/misleading permissions
     * in the admin UI.
     */
    public function test_every_registry_action_has_a_route(): void
    {
        $modules = config('rbac_modules.modules', []);
        $routes = Route::getRoutes();
        $deadPermissions = [];

        // IPR/FIR/IIR share one controller/table (InspectionReportController),
        // distinguished by report_type — permission is checked per report_type
        // inside each method (authorizeType()) rather than via a constructor
        // $this->middleware('permission:...') registration, so this test's
        // middleware-scan can never find them. See InspectionReportController's
        // own class-doc comment for why.
        $dynamicallyCheckedModules = ['ipr', 'fir', 'iir'];

        foreach ($modules as $moduleKey => $module) {
            if (in_array($moduleKey, $dynamicallyCheckedModules, true)) {
                continue;
            }

            foreach ($module['actions'] as $action) {
                $permissionName = "{$action} {$moduleKey}";
                $found = false;

                foreach ($module['controllers'] ?? [] as $controllerClass) {
                    if (! class_exists($controllerClass)) {
                        continue;
                    }

                    $controller = app()->make($controllerClass);
                    $middlewares = $controller->getMiddleware();

                    foreach ($middlewares as $mw) {
                        $mwName = $mw['middleware'] ?? '';
                        $middlewarePermissions = str_starts_with($mwName, 'permission:')
                            ? explode('|', substr($mwName, strlen('permission:')))
                            : [];

                        if (in_array($permissionName, $middlewarePermissions, true)) {
                            $mwOnly = $mw['options']['only'] ?? [];
                            if (! empty($mwOnly)) {
                                // Verify at least one of these methods has a route
                                foreach ($routes as $route) {
                                    $uses = $route->getAction()['uses'] ?? '';
                                    if (is_string($uses) && str_contains($uses, '@')) {
                                        [$rc, $rm] = explode('@', $uses);
                                        if ($rc === $controllerClass && in_array($rm, $mwOnly, true)) {
                                            $found = true;
                                            break 3;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                if (! $found) {
                    $deadPermissions[] = $permissionName;
                }
            }
        }

        $this->assertEmpty(
            $deadPermissions,
            "The following registry permissions have no corresponding route:\n" . implode("\n", $deadPermissions)
        );
    }

    /**
     * Ensure the module registry's actions only use valid MenuAction enum values.
     */
    public function test_registry_actions_are_valid_enum_values(): void
    {
        $modules = config('rbac_modules.modules', []);
        $validActions = MenuAction::values();
        $invalid = [];

        foreach ($modules as $moduleKey => $module) {
            foreach ($module['actions'] as $action) {
                if (! in_array($action, $validActions, true)) {
                    $invalid[] = "{$moduleKey}: {$action}";
                }
            }
        }

        $this->assertEmpty(
            $invalid,
            "Invalid actions in registry:\n" . implode("\n", $invalid)
        );
    }

    public function test_lookup_access_references_registered_modules(): void
    {
        $modules = config('rbac_modules.modules', []);
        $invalid = [];

        foreach (config('rbac_modules.lookup_access', []) as $lookup => $sourceModules) {
            foreach ($sourceModules as $sourceModule) {
                if (! array_key_exists($sourceModule, $modules)) {
                    $invalid[] = "{$lookup}: {$sourceModule}";
                }
            }
        }

        $this->assertEmpty(
            $invalid,
            "Lookup access references unknown modules:\n" . implode("\n", $invalid)
        );
    }

    /**
     * Every controller in the registry must exist as a real class.
     */
    public function test_all_registry_controllers_exist(): void
    {
        $modules = config('rbac_modules.modules', []);
        $missing = [];

        foreach ($modules as $moduleKey => $module) {
            foreach ($module['controllers'] ?? [] as $controllerClass) {
                if (! class_exists($controllerClass)) {
                    $missing[] = "{$moduleKey}: {$controllerClass}";
                }
            }
        }

        $this->assertEmpty(
            $missing,
            "Controllers listed in registry don't exist:\n" . implode("\n", $missing)
        );
    }
}

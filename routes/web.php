<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// One-off maintenance endpoint for hosts with no SSH/artisan console access.
// Guarded by a secret in .env (CACHE_CLEAR_KEY), passed as ?key=... — without
// it or with a wrong value this 403s instead of clearing anything.
Route::get('/deploy/clear-cache', function (\Illuminate\Http\Request $request) {
    $expected = env('CACHE_CLEAR_KEY');
    $given = (string) $request->query('key', '');

    if (! $expected || $given === '' || ! hash_equals($expected, $given)) {
        abort(403);
    }

    $output = [];
    foreach (['config:clear', 'cache:clear', 'route:clear', 'view:clear'] as $command) {
        Artisan::call($command);
        $output[$command] = trim(Artisan::output());
    }

    // Rebuilds bootstrap/cache/packages.php & services.php (service provider
    // discovery) without needing composer on the server — this is what fixes
    // "Target class [x.wrapper] does not exist" after a stale cache.
    Artisan::call('package:discover');
    $output['package:discover'] = trim(Artisan::output());

    // Spatie's permission/role cache is separate from the app cache above and
    // isn't invalidated by raw SQL INSERTs into permissions/roles tables (only
    // Eloquent model events clear it) — this is what fixes "There is no
    // permission named `x` for guard `api`" right after a manual SQL import.
    Artisan::call('permission:cache-reset');
    $output['permission:cache-reset'] = trim(Artisan::output());

    return response()->json(['status' => 'success', 'output' => $output]);
})->name('deploy.clear-cache');

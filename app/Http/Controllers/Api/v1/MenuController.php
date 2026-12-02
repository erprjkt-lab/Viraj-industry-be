<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends ApiController
{
    public function __construct(private MenuService $menuService)
    {
        $this->middleware($this->lookupPermission('read menus', 'menus'))->only(['index', 'show', 'tree']);
        $this->middleware('permission:write menus')->only('store');
        $this->middleware('permission:modify menus')->only('update');
        $this->middleware('permission:delete menus')->only('destroy');
    }

    public function index(Request $request)
    {
        $menus = $this->menuService->list($request->all());

        return $this->paginated('Menus retrieved', MenuResource::collection($menus), $menus);
    }

    public function store(Request $request)
    {
        // module_key and actions are registry-owned — not settable via API
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:menus,id'],
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:100'],
            'route' => ['nullable', 'string', 'max:255'],
            'sequence' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $menu = $this->menuService->create($data);

        return $this->created('Menu created', MenuResource::make($menu));
    }

    public function show(Menu $menu)
    {
        $menu = $this->menuService->find($menu->id);

        return $this->success('Menu retrieved', MenuResource::make($menu));
    }

    public function update(Request $request, Menu $menu)
    {
        // module_key and actions are registry-owned — not editable via API
        $data = $request->validate([
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:menus,id', Rule::notIn([$menu->id])],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:100'],
            'route' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sequence' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ]);

        $menu = $this->menuService->update($menu, $data);

        return $this->success('Menu updated', MenuResource::make($menu));
    }

    public function destroy(Menu $menu)
    {
        if ($this->menuService->isInUse($menu)) {
            return $this->conflict('Menu has sub-menus and cannot be deleted');
        }

        $this->menuService->delete($menu);

        return $this->success('Menu deleted');
    }

    public function sidebar(Request $request)
    {
        $tree = $this->menuService->sidebarTree($request->user());

        return $this->success('Sidebar menu retrieved', $tree);
    }

    /**
     * Full menu tree for admin management (ALL menus, no permission
     * filtering) — distinct from sidebar(), which is the logged-in user's
     * own permission-filtered view.
     */
    public function tree()
    {
        $tree = $this->menuService->menuTree();

        return $this->success('Menu tree retrieved', $tree);
    }
}

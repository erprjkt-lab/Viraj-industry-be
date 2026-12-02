<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\ItemCategoryResource;
use App\Models\ItemCategory;
use App\Services\ItemCategoryService;
use Illuminate\Http\Request;

class ItemCategoryController extends ApiController
{
    public function __construct(private ItemCategoryService $itemCategoryService)
    {
        $this->middleware($this->lookupPermission('read item-categories', 'item-categories'))->only(['index', 'tree', 'show']);
        $this->middleware('permission:write item-categories')->only(['store']);
        $this->middleware('permission:modify item-categories')->only(['update']);
        $this->middleware('permission:delete item-categories')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $parentId = $request->has('parent_id') ? (int) $request->query('parent_id') : null;
        $categories = $this->itemCategoryService->getCategories($parentId, (int) $request->query('per_page', 15), $request->query('search'));

        return $this->paginated('Item categories retrieved', ItemCategoryResource::collection($categories), $categories);
    }

    public function tree()
    {
        $categories = $this->itemCategoryService->getCategoryTree();

        return $this->success('Item category tree retrieved', ItemCategoryResource::collection($categories));
    }

    public function show(ItemCategory $itemCategory)
    {
        $itemCategory = $this->itemCategoryService->getCategoryById($itemCategory->id);

        return $this->success('Item category retrieved', ItemCategoryResource::make($itemCategory));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:50', 'unique:item_categories,code'],
            'parent_id' => ['nullable', 'integer', 'exists:item_categories,id'],
            'is_final' => ['nullable', 'boolean'],
            'status' => ['nullable', 'integer'],
        ]);

        $category = $this->itemCategoryService->createCategory($data);

        return $this->created('Item category created', ItemCategoryResource::make($category));
    }

    public function update(Request $request, ItemCategory $itemCategory)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'code' => ['sometimes', 'nullable', 'string', 'max:50', "unique:item_categories,code,{$itemCategory->id}"],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:item_categories,id'],
            'is_final' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'nullable', 'integer'],
        ]);

        $category = $this->itemCategoryService->updateCategory($itemCategory->id, $data);

        return $this->success('Item category updated', ItemCategoryResource::make($category));
    }

    public function destroy(ItemCategory $itemCategory)
    {
        if ($this->itemCategoryService->isInUse($itemCategory->id)) {
            return $this->conflict('Item category has sub-categories and cannot be deleted');
        }

        $this->itemCategoryService->deleteCategory($itemCategory->id);

        return $this->success('Item category deleted');
    }
}

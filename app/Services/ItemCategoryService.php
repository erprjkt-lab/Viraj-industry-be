<?php

namespace App\Services;

use App\Models\ItemCategory;
use App\Repositories\ItemCategoryRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ItemCategoryService
{
    protected ItemCategoryRepository $repo;

    public function __construct(ItemCategoryRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createCategory(array $data)
    {
        if (! empty($data['parent_id'])) {
            $parent = $this->repo->findById((int) $data['parent_id']);

            if ($parent->is_final) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Cannot add a sub-category under a final category.',
                ]);
            }
        }

        $data['created_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getCategories(?int $parentId, int $perPage = 15, ?string $search = null)
    {
        return $this->repo->findAll($parentId, $perPage, $search);
    }

    public function getCategoryById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function getCategoryTree()
    {
        return $this->repo->findTree();
    }

    public function updateCategory(int $id, array $data)
    {
        $category = $this->repo->findById($id);

        if (array_key_exists('parent_id', $data) && $data['parent_id']) {
            $newParentId = (int) $data['parent_id'];

            if ($newParentId === $id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be its own parent.',
                ]);
            }

            $parent = $this->repo->findById($newParentId);

            if ($parent->is_final) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Cannot move a category under a final category.',
                ]);
            }

            if ($this->isDescendant($category, $newParentId)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Cannot set a descendant category as the parent.',
                ]);
            }
        }

        if (! empty($data['is_final']) && $this->repo->hasChildren($id)) {
            throw ValidationException::withMessages([
                'is_final' => 'Cannot mark a category as final while it has sub-categories.',
            ]);
        }

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function isInUse(int $id): bool
    {
        return $this->repo->hasChildren($id);
    }

    public function deleteCategory(int $id)
    {
        return $this->repo->delete($id);
    }

    protected function isDescendant(ItemCategory $category, int $possibleChildOfId): bool
    {
        foreach ($category->children as $child) {
            if ($child->id === $possibleChildOfId || $this->isDescendant($child, $possibleChildOfId)) {
                return true;
            }
        }

        return false;
    }
}

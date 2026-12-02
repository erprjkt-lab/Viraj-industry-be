<?php

namespace App\Services;

use App\Models\Location;
use App\Repositories\LocationRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LocationService
{
    protected LocationRepository $repo;

    public function __construct(LocationRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createLocation(array $data)
    {
        if (! empty($data['parent_location_id'])) {
            $this->repo->findById((int) $data['parent_location_id']);
        }

        $data['created_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getLocations(?int $parentId, bool $rootOnly, int $perPage = 15, ?string $search = null, ?bool $activeOnly = null)
    {
        return $this->repo->findAll($parentId, $rootOnly, $perPage, $search, $activeOnly);
    }

    public function getLocationById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function getLocationTree(int $id)
    {
        return $this->repo->findTreeFrom($id);
    }

    public function updateLocation(int $id, array $data)
    {
        $location = $this->repo->findById($id);

        if (array_key_exists('parent_location_id', $data) && $data['parent_location_id']) {
            $newParentId = (int) $data['parent_location_id'];

            if ($newParentId === $id) {
                throw ValidationException::withMessages([
                    'parent_location_id' => 'A location cannot be its own parent.',
                ]);
            }

            $this->repo->findById($newParentId);

            if ($this->isDescendant($location, $newParentId)) {
                throw ValidationException::withMessages([
                    'parent_location_id' => 'Cannot set a descendant location as the parent.',
                ]);
            }
        }

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function isLocked(int $id): bool
    {
        return $this->repo->findById($id)->location_type > 0;
    }

    public function isInUse(int $id): bool
    {
        return $this->repo->hasChildren($id);
    }

    public function deactivateLocation(int $id)
    {
        return $this->repo->update($id, [
            'is_active' => false,
            'updated_by' => Auth::id(),
        ]);
    }

    public function deleteLocation(int $id)
    {
        return $this->repo->delete($id);
    }

    protected function isDescendant(Location $location, int $possibleChildOfId): bool
    {
        foreach ($location->children as $child) {
            if ($child->id === $possibleChildOfId || $this->isDescendant($child, $possibleChildOfId)) {
                return true;
            }
        }

        return false;
    }
}

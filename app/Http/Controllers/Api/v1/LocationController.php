<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\LocationService;
use Illuminate\Http\Request;

class LocationController extends ApiController
{
    public function __construct(private LocationService $locationService)
    {
        $this->middleware($this->lookupPermission('read locations', 'locations'))->only(['index', 'show', 'tree']);
        $this->middleware('permission:write locations')->only(['store']);
        $this->middleware('permission:modify locations')->only(['update', 'deactivate']);
        $this->middleware('permission:delete locations')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $parentId = null;
        $rootOnly = false;

        if ($request->has('parent_location_id')) {
            $value = $request->query('parent_location_id');

            if ($value === null || $value === '') {
                $rootOnly = true;
            } else {
                $parentId = (int) $value;
            }
        }

        $activeOnly = $request->has('active_only') ? filter_var($request->query('active_only'), FILTER_VALIDATE_BOOLEAN) : null;

        $locations = $this->locationService->getLocations(
            $parentId,
            $rootOnly,
            (int) $request->query('per_page', 15),
            $request->query('search'),
            $activeOnly
        );

        return $this->paginated('Locations retrieved', LocationResource::collection($locations), $locations);
    }

    public function show(Location $location)
    {
        $location = $this->locationService->getLocationById($location->id);

        return $this->success('Location retrieved', LocationResource::make($location));
    }

    public function tree(Location $location)
    {
        $location = $this->locationService->getLocationTree($location->id);

        return $this->success('Location tree retrieved', LocationResource::make($location));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:location_master,code'],
            'name' => ['required', 'string', 'max:150'],
            'parent_location_id' => ['nullable', 'integer', 'exists:location_master,id'],
            'location_type' => ['nullable', 'integer', 'in:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $location = $this->locationService->createLocation($data);

        return $this->created('Location created', LocationResource::make($location));
    }

    public function update(Request $request, Location $location)
    {
        if ($this->locationService->isLocked($location->id)) {
            return $this->conflict('System location cannot be edited');
        }

        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', "unique:location_master,code,{$location->id}"],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'parent_location_id' => ['sometimes', 'nullable', 'integer', 'exists:location_master,id'],
        ]);

        $location = $this->locationService->updateLocation($location->id, $data);

        return $this->success('Location updated', LocationResource::make($location));
    }

    public function deactivate(Location $location)
    {
        if ($this->locationService->isLocked($location->id)) {
            return $this->conflict('System location cannot be deactivated');
        }

        if ($this->locationService->isInUse($location->id)) {
            return $this->conflict('Location has child locations and cannot be deactivated');
        }

        $location = $this->locationService->deactivateLocation($location->id);

        return $this->success('Location deactivated', LocationResource::make($location));
    }

    public function destroy(Location $location)
    {
        if ($this->locationService->isLocked($location->id)) {
            return $this->conflict('System location cannot be deleted');
        }

        if ($this->locationService->isInUse($location->id)) {
            return $this->conflict('Location has child locations and cannot be deleted');
        }

        $this->locationService->deleteLocation($location->id);

        return $this->success('Location deleted');
    }
}

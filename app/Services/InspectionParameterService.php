<?php

namespace App\Services;

use App\Repositories\InspectionParameterRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class InspectionParameterService
{
    public function __construct(protected InspectionParameterRepository $repo)
    {
    }

    public function createParameter(int $itemId, array $data)
    {
        $data['item_id'] = $itemId;
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getParametersForItem(int $itemId, array $filters = [])
    {
        return $this->repo->findByItem($itemId, $filters);
    }

    public function updateParameter(int $id, array $data)
    {
        if (array_key_exists('min', $data) || array_key_exists('max', $data)) {
            $existing = $this->repo->findById($id);
            $min = array_key_exists('min', $data) ? $data['min'] : $existing->min;
            $max = array_key_exists('max', $data) ? $data['max'] : $existing->max;

            if ($min !== null && $max !== null && (float) $max < (float) $min) {
                throw ValidationException::withMessages([
                    'max' => 'The max field must be greater than or equal to min.',
                ]);
            }
        }

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteParameter(int $id): void
    {
        $this->repo->delete($id);
    }
}

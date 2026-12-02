<?php

namespace App\Services;

use App\Repositories\RejectionReasonRepository;
use Illuminate\Support\Facades\Auth;

class RejectionReasonService
{
    public function __construct(protected RejectionReasonRepository $repo)
    {
    }

    public function createReason(array $data)
    {
        $data['created_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getReasons(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getReasonById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateReason(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteReason(int $id): void
    {
        $this->repo->delete($id);
    }
}

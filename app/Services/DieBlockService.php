<?php

namespace App\Services;

use App\Repositories\DieBlockRepository;
use Illuminate\Support\Facades\Auth;

class DieBlockService
{
    protected DieBlockRepository $repo;

    public function __construct(DieBlockRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createDieBlock(array $data)
    {
        $data['created_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getDieBlocks(int $perPage = 15, ?string $search = null)
    {
        return $this->repo->findAll($perPage, $search);
    }

    public function getDieBlockById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateDieBlock(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteDieBlock(int $id)
    {
        return $this->repo->delete($id);
    }
}

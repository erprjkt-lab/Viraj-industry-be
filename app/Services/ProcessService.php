<?php

namespace App\Services;

use App\Repositories\ProcessRepository;
use Illuminate\Support\Facades\Auth;

class ProcessService
{
    protected ProcessRepository $repo;

    public function __construct(ProcessRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createProcess(array $data)
    {
        $data['created_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getProcesses(int $perPage = 15, ?int $status = null, ?string $search = null)
    {
        return $this->repo->findAll($perPage, $status, $search);
    }

    public function getProcessById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateProcess(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteProcess(int $id)
    {
        return $this->repo->delete($id);
    }
}

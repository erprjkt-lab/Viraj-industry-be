<?php

namespace App\Services;

use App\Repositories\MaterialGradeRepository;
use Illuminate\Support\Facades\Auth;

class MaterialGradeService
{
    protected MaterialGradeRepository $repo;

    public function __construct(MaterialGradeRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createMaterialGrade(array $data)
    {
        $data['created_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getMaterialGrades(int $perPage = 15, ?string $search = null)
    {
        return $this->repo->findAll($perPage, $search);
    }

    public function getMaterialGradeById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateMaterialGrade(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteMaterialGrade(int $id)
    {
        return $this->repo->delete($id);
    }
}

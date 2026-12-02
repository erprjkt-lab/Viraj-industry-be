<?php

namespace App\Services;

use App\Repositories\FixtureRepository;
use Illuminate\Support\Facades\Auth;

class FixtureService
{
    protected FixtureRepository $repo;

    public function __construct(FixtureRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createFixture(array $data)
    {
        $data['created_by'] = Auth::id();

        return $this->repo->create($data);
    }

    public function getFixtures(int $perPage = 15, ?string $search = null)
    {
        return $this->repo->findAll($perPage, $search);
    }

    public function getFixtureById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateFixture(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteFixture(int $id)
    {
        return $this->repo->delete($id);
    }
}

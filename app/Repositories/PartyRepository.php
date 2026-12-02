<?php

namespace App\Repositories;

use App\Models\PartyMaster;

class PartyRepository
{
    protected $model;

    public function __construct(PartyMaster $model)
    {
        $this->model = $model;
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function findById(int $id, ?string $role = null)
    {
        $query = $this->model->query()->with(['country', 'state']);
        if ($role) {
            $query->where('role', $role);
        }
        return $query->findOrFail($id);
    }

    public function findAll(?string $role = null, int $perPage = 15, ?string $search = null, ?int $status = null)
    {
        $query = $this->model->query()->with(['country', 'state']);
        if ($role) {
            $query->where('role', $role);
        }
        if ($status !== null) {
            $query->where('status', $status);
        }
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('party_name', 'like', "%{$search}%")
                    ->orWhere('party_code', 'like', "%{$search}%");
            });
        }
        return $query->latest('id')->paginate($perPage);
    }

    public function update(int $id, array $data, ?string $role = null)
    {
        $item = $this->findById($id, $role);
        $item->update($data);
        return $item;
    }

    public function delete(int $id, ?string $role = null)
    {
        $item = $this->findById($id, $role);
        return $item->delete();
    }
}

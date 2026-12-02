<?php

namespace App\Services;

use App\Repositories\PartyRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PartyService
{
    protected $repo;

    public function __construct(PartyRepository $repo)
    {
        $this->repo = $repo;
    }

    protected const NULLABLE_INTEGER_FIELDS = ['country_id', 'state_id'];

    public function createParty(array $data, string $role)
    {
        $data['role'] = $role;
        $data['created_by'] = Auth::id();

        // If party_code not provided, generate one based on role
        if (empty($data['party_code'])) {
            $data['party_code'] = $this->generatePartyCode($role);
        }

        foreach (self::NULLABLE_INTEGER_FIELDS as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        return $this->repo->create($data);
    }

    /**
     * Generate a new party code for given role.
     * Format: C0001 for customer, V0001 for vendor, S0001 for supplier
     */
    protected function generatePartyCode(string $role): string
    {
        $prefix = 'P';
        switch (strtolower($role)) {
            case 'customer':
                $prefix = 'C';
                break;
            case 'vendor':
                $prefix = 'V';
                break;
            case 'supplier':
                $prefix = 'S';
                break;
        }

        // Get current max numeric suffix for this prefix
        $max = DB::table('party_master')
            ->where('party_code', 'like', $prefix . '%')
            ->selectRaw('MAX(CAST(SUBSTRING(party_code, 2) AS UNSIGNED)) as max')
            ->value('max');

        $next = ($max !== null) ? ((int)$max + 1) : 1;
        return $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }

    public function getPartiesByRole(string $role, int $perPage = 15, ?string $search = null, ?int $status = null)
    {
        return $this->repo->findAll($role, $perPage, $search, $status);
    }

    public function getPartyById(string $role, int $id)
    {
        return $this->repo->findById($id, $role);
    }

    public function updateParty(string $role, int $id, array $data)
    {
        foreach (self::NULLABLE_INTEGER_FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] === null) {
                $data[$field] = 0;
            }
        }

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data, $role);
    }

    public function deleteParty(string $role, int $id)
    {
        return $this->repo->delete($id, $role);
    }
}

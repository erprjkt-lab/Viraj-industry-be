<?php

namespace App\Services;

use App\Repositories\HsnCodeRepository;
use Illuminate\Support\Facades\Auth;

class HsnCodeService
{
    protected HsnCodeRepository $repo;

    public function __construct(HsnCodeRepository $repo)
    {
        $this->repo = $repo;
    }

    public function createHsnCode(array $data)
    {
        $data['created_by'] = Auth::id();
        $data = $this->applyTaxSplit($data);

        return $this->repo->create($data);
    }

    public function getHsnCodes(int $perPage = 15, ?string $search = null)
    {
        return $this->repo->findAll($perPage, $search);
    }

    public function getHsnCodeById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateHsnCode(int $id, array $data)
    {
        $data['updated_by'] = Auth::id();
        $data = $this->applyTaxSplit($data);

        return $this->repo->update($id, $data);
    }

    public function deleteHsnCode(int $id)
    {
        return $this->repo->delete($id);
    }

    /**
     * gst_rate is the base rate: igst_rate defaults to it, cgst_rate/sgst_rate
     * default to half of it, whenever those fields are not explicitly given.
     */
    protected function applyTaxSplit(array $data): array
    {
        if (array_key_exists('gst_rate', $data) && $data['gst_rate'] !== null) {
            $half = round($data['gst_rate'] / 2, 2);

            if (! array_key_exists('igst_rate', $data) || $data['igst_rate'] === null) {
                $data['igst_rate'] = $data['gst_rate'];
            }

            if (! array_key_exists('cgst_rate', $data) || $data['cgst_rate'] === null) {
                $data['cgst_rate'] = $half;
            }

            if (! array_key_exists('sgst_rate', $data) || $data['sgst_rate'] === null) {
                $data['sgst_rate'] = $half;
            }
        }

        return $data;
    }
}

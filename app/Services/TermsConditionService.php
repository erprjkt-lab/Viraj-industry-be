<?php

namespace App\Services;

use App\Models\TermsCondition;
use Illuminate\Support\Facades\Auth;

class TermsConditionService
{
    public function getAll(array $filters, int $perPage = 15)
    {
        $query = TermsCondition::query();

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '') {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        if (! empty($filters['applicable_to'])) {
            $query->where('applicable_to', $filters['applicable_to']);
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function getById(int $id): TermsCondition
    {
        return TermsCondition::findOrFail($id);
    }

    public function create(array $data): TermsCondition
    {
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return TermsCondition::create($data);
    }

    public function update(int $id, array $data): TermsCondition
    {
        $term = TermsCondition::findOrFail($id);
        $data['updated_by'] = Auth::id();
        $term->update($data);

        return $term->fresh();
    }

    public function delete(int $id): void
    {
        TermsCondition::findOrFail($id)->delete();
    }
}

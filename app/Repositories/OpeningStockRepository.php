<?php

namespace App\Repositories;

use App\Models\OpeningStock;
use App\Services\DocumentSequenceService;

class OpeningStockRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['items.item', 'items.location'];

    public function __construct(OpeningStock $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    public function create(array $headerData): OpeningStock
    {
        $openingStock = $this->model->create($headerData);

        return $openingStock->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): OpeningStock
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with(self::EAGER_LOADS);

        if (! empty($filters['from_date'])) {
            $query->whereDate('entry_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('entry_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['item_id'])) {
            $query->whereHas('items', fn ($q) => $q->where('item_id', $filters['item_id']));
        }

        if (! empty($filters['location_id'])) {
            $query->whereHas('items', fn ($q) => $q->where('location_id', $filters['location_id']));
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function delete(int $id): void
    {
        $openingStock = $this->findById($id);
        $openingStock->items()->delete();
        $openingStock->delete();
    }

    public function nextEntryNumber(): string
    {
        return $this->sequences->next('opening_stock', 'OS-', 4);
    }
}

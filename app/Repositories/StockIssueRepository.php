<?php

namespace App\Repositories;

use App\Models\StockIssue;

class StockIssueRepository
{
    protected $model;

    const EAGER_LOADS = ['requisitionItem.item', 'item', 'storeLocation', 'issuedByEmployee', 'issuedToEmployee'];

    public function __construct(StockIssue $model)
    {
        $this->model = $model;
    }

    public function create(array $data): StockIssue
    {
        $issue = $this->model->create($data);

        return $issue->fresh(self::EAGER_LOADS);
    }

    public function findByRequisition(int $stockRequisitionId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->whereHas('requisitionItem', fn ($q) => $q->where('stock_requisition_id', $stockRequisitionId))
            ->latest()
            ->get();
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->with(self::EAGER_LOADS);

        if (! empty($filters['item_id'])) {
            $query->where('item_id', $filters['item_id']);
        }

        if (! empty($filters['location_id'])) {
            $query->where('store_location_id', $filters['location_id']);
        }

        if (! empty($filters['issued_to'])) {
            $query->where('issued_to', $filters['issued_to']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('issue_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('issue_date', '<=', $filters['to_date']);
        }

        return $query->latest()->paginate($perPage);
    }
}

<?php

namespace App\Repositories;

use App\Models\ProductionReceipt;

class ProductionReceiptRepository
{
    protected $model;

    public function __construct(ProductionReceipt $model)
    {
        $this->model = $model;
    }

    public function create(array $data): ProductionReceipt
    {
        return $this->model->create($data);
    }

    public function findByJobCard(int $jobCardId)
    {
        return $this->model->with(['item', 'storeLocation'])
            ->where('job_card_id', $jobCardId)
            ->latest()
            ->get();
    }

    public function findByProcessLog(int $processLogId): ?ProductionReceipt
    {
        return $this->model->where('process_log_id', $processLogId)->first();
    }

    public function findByStockMovement(int $stockMovementId): ?ProductionReceipt
    {
        return $this->model->where('stock_movement_id', $stockMovementId)->first();
    }

    public function findById(int $id): ProductionReceipt
    {
        return $this->model->with(['item', 'storeLocation'])->findOrFail($id);
    }

    public function sumReceivedForJobCard(int $jobCardId): float
    {
        return (float) $this->model->where('job_card_id', $jobCardId)->sum('received_qty');
    }

    public function delete(int $id): void
    {
        $this->model->findOrFail($id)->delete();
    }
}

<?php

namespace App\Repositories;

use App\Models\RejectionReview;

class RejectionReviewRepository
{
    protected $model;

    const EAGER_LOADS = ['reason', 'machine', 'vendor', 'challanItem.challan', 'reworkProcess', 'reviewedByEmployee', 'approvedByEmployee'];

    public function __construct(RejectionReview $model)
    {
        $this->model = $model;
    }

    public function create(array $data): RejectionReview
    {
        $review = $this->model->create($data);

        return $review->fresh(self::EAGER_LOADS);
    }

    public function findById(int $id): RejectionReview
    {
        return $this->model->with(self::EAGER_LOADS)->findOrFail($id);
    }

    public function findByRejection(int $rejectionId)
    {
        return $this->model->with(self::EAGER_LOADS)
            ->where('rejection_id', $rejectionId)
            ->latest('created_at')
            ->get();
    }

    public function update(int $id, array $data): RejectionReview
    {
        $review = $this->findById($id);
        $review->update($data);

        return $review->fresh(self::EAGER_LOADS);
    }
}

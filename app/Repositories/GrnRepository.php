<?php

namespace App\Repositories;

use App\Models\Grn;
use App\Models\InspectionReport;
use App\Services\DocumentSequenceService;
use Illuminate\Support\Facades\DB;

class GrnRepository
{
    protected $model;

    protected DocumentSequenceService $sequences;

    const EAGER_LOADS = ['items.item', 'items.location', 'items.poItem', 'items.grade', 'supplier'];

    public function __construct(Grn $model, DocumentSequenceService $sequences)
    {
        $this->model = $model;
        $this->sequences = $sequences;
    }

    /**
     * Same as EAGER_LOADS, but 'items' additionally carries its own
     * inspectionReports count (per item, not an aggregate on the header).
     */
    protected function eagerLoadsWithItemCount(): array
    {
        return [
            'items' => fn ($q) => $q
                ->withCount('inspectionReports')
                ->withCount(['inspectionReports as approved_inspection_reports_count' => fn ($r) => $r
                    ->where('report_type', InspectionReport::REPORT_TYPE_INCOMING)
                    ->where('status', InspectionReport::STATUS_APPROVED)])
                ->with(['item', 'location', 'poItem', 'grade']),
            'supplier',
        ];
    }

    public function create(array $headerData, array $items)
    {
        return DB::transaction(function () use ($headerData, $items) {
            $headerData['grn_no'] = $this->nextGrnNumber();
            $grn = $this->model->create($headerData);
            $grn->items()->createMany($items);

            return $grn->fresh()->load($this->eagerLoadsWithItemCount());
        });
    }

    public function findById(int $id)
    {
        return $this->model->with($this->eagerLoadsWithItemCount())->findOrFail($id);
    }

    public function findAll(array $filters, int $perPage = 15)
    {
        $query = $this->model->query()->with($this->eagerLoadsWithItemCount());

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('grn_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('grn_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('grn_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('party_name', 'like', "%{$search}%"));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    protected function nextGrnNumber(): string
    {
        return $this->sequences->next('grn', 'GRN-', 4);
    }
}

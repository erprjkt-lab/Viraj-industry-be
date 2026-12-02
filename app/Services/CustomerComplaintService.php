<?php

namespace App\Services;

use App\Models\CustomerComplaint;
use App\Models\PartyMaster;
use App\Models\StockMovement;
use App\Repositories\CustomerComplaintRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CustomerComplaintService
{
    public function __construct(
        protected CustomerComplaintRepository $repo,
        protected StockService $stockService
    ) {
    }

    public function createComplaint(array $data, ?UploadedFile $defectImage = null): CustomerComplaint
    {
        $this->ensureActiveCustomer((int) $data['party_id']);

        $productReturned = (bool) ($data['product_returned'] ?? false);

        if ($productReturned) {
            $this->assertReturnFields($data);
        }

        return DB::transaction(function () use ($data, $defectImage, $productReturned) {
            $complaint = $this->repo->create([
                'complaint_number' => $this->repo->nextComplaintNumber(),
                'complaint_date' => $data['complaint_date'],
                'party_id' => $data['party_id'],
                'sales_invoice_id' => $data['sales_invoice_id'] ?? null,
                'item_id' => $data['item_id'],
                'complaint_description' => $data['complaint_description'],
                'product_returned' => $productReturned,
                'return_location_id' => $productReturned ? $data['return_location_id'] : null,
                'batch_no' => $productReturned ? $data['batch_no'] : null,
                'returned_qty' => $productReturned ? $data['returned_qty'] : null,
                'status' => CustomerComplaint::STATUS_OPEN,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            if ($defectImage) {
                $path = $defectImage->store("complaints/{$complaint->id}", 'public');
                $complaint->update(['defect_image' => $path]);
            }

            if ($productReturned) {
                $movement = $this->stockService->stockIn([
                    'item_id' => $complaint->item_id,
                    'location_id' => $complaint->return_location_id,
                    'batch_no' => $complaint->batch_no,
                    'qty' => $complaint->returned_qty,
                    'transaction_type' => StockMovement::TYPE_CUSTOMER_RETURN,
                    'trans_id' => $complaint->id,
                    'trans_item_id' => $complaint->id,
                    'transaction_date' => now(),
                ]);

                $complaint->update(['stock_movement_id' => $movement->id]);
            }

            return $complaint->fresh(CustomerComplaintRepository::EAGER_LOADS);
        });
    }

    public function getComplaints(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getComplaintById(int $id): CustomerComplaint
    {
        return $this->repo->findById($id);
    }

    public function updateComplaint(int $id, array $data): CustomerComplaint
    {
        $complaint = $this->repo->findById($id);

        if ($complaint->status === CustomerComplaint::STATUS_CLOSED) {
            throw ValidationException::withMessages([
                'status' => 'A closed complaint can no longer be edited.',
            ]);
        }

        $data['updated_by'] = Auth::id();

        return $this->repo->update($id, $data);
    }

    public function deleteComplaint(int $id): void
    {
        $complaint = $this->repo->findById($id);

        if ($complaint->status === CustomerComplaint::STATUS_CLOSED) {
            throw ValidationException::withMessages([
                'status' => 'A closed complaint can no longer be deleted.',
            ]);
        }

        if ($complaint->stock_movement_id) {
            $this->stockService->reverse($complaint->stock_movement_id);
        }

        $complaint->delete();
    }

    public function startReview(int $id): CustomerComplaint
    {
        $complaint = $this->repo->findById($id);

        if ($complaint->status !== CustomerComplaint::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'status' => 'Only an open complaint can be moved into review.',
            ]);
        }

        return $this->repo->update($id, [
            'status' => CustomerComplaint::STATUS_IN_REVIEW,
            'updated_by' => Auth::id(),
        ]);
    }

    public function close(int $id): CustomerComplaint
    {
        $complaint = $this->repo->findById($id);

        if ($complaint->status !== CustomerComplaint::STATUS_RESOLVED) {
            throw ValidationException::withMessages([
                'status' => 'A complaint can only be closed once it has a recorded resolution.',
            ]);
        }

        return $this->repo->update($id, [
            'status' => CustomerComplaint::STATUS_CLOSED,
            'updated_by' => Auth::id(),
        ]);
    }

    protected function assertReturnFields(array $data): void
    {
        foreach (['return_location_id', 'batch_no', 'returned_qty'] as $field) {
            if (empty($data[$field])) {
                throw ValidationException::withMessages([
                    $field => "The {$field} field is required when product_returned is true.",
                ]);
            }
        }
    }

    protected function ensureActiveCustomer(int $partyId): void
    {
        $exists = PartyMaster::where('id', $partyId)
            ->where('role', 'customer')
            ->where('status', 1)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'party_id' => 'The selected party is not a valid active customer.',
            ]);
        }
    }
}

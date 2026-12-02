<?php

namespace App\Services;

use App\Models\Grn;
use App\Models\GrnItem;
use App\Models\InspectionReport;
use App\Models\ItemMaster;
use App\Models\PartyMaster;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Repositories\GrnRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GrnService
{
    public function __construct(
        protected GrnRepository $repo,
        protected StockService $stockService
    ) {
    }

    public function createGrn(array $data): Grn
    {
        $items = $data['items'];
        unset($data['items']);

        $this->ensureActiveSupplier((int) $data['supplier_id']);

        return DB::transaction(function () use ($data, $items) {
            $preparedRows = [];
            $poIncrements = [];

            foreach ($items as $index => $itemData) {
                $poItem = null;

                if (! empty($itemData['po_item_id'])) {
                    $poItem = PurchaseOrderItem::whereKey($itemData['po_item_id'])->lockForUpdate()->first();

                    if (! $poItem) {
                        throw ValidationException::withMessages([
                            'items.' . $index . '.po_item_id' => 'The selected purchase order item does not exist.',
                        ]);
                    }

                    if ((int) $poItem->item_id !== (int) $itemData['item_id']) {
                        throw ValidationException::withMessages([
                            'items.' . $index . '.item_id' => "The selected item does not match purchase order line {$poItem->id}.",
                        ]);
                    }

                    $alreadyReceived = (float) $poItem->received_qty;

                    if ($alreadyReceived + (float) $itemData['received_qty'] > (float) $poItem->ordered_qty + 0.001) {
                        throw ValidationException::withMessages([
                            'items.' . $index . '.received_qty' => "Received qty exceeds the remaining ordered qty for purchase order line {$poItem->id}.",
                        ]);
                    }

                    $poIncrements[$poItem->id] = ($poIncrements[$poItem->id] ?? 0) + (float) $itemData['received_qty'];
                }

                $item = ItemMaster::whereKey($itemData['item_id'])->first();

                if (! $item) {
                    throw ValidationException::withMessages([
                        'items.' . $index . '.item_id' => 'The selected item does not exist.',
                    ]);
                }

                $requestedQty = (float) $itemData['received_qty'];
                $preparedRows = array_merge($preparedRows, $this->buildLineRows($itemData, $item, $requestedQty, $index));
            }

            foreach ($poIncrements as $poItemId => $qty) {
                PurchaseOrderItem::where('id', $poItemId)->increment('received_qty', $qty);
            }

            $data['status'] = Grn::STATUS_QC_PENDING;
            $data['created_by'] = Auth::id();
            $data['updated_by'] = Auth::id();

            $preparedRows = array_map(fn ($row) => array_merge($row, [
                'line_status' => GrnItem::LINE_STATUS_RECEIVED_BLOCKED,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]), $preparedRows);

            return $this->repo->create($data, $preparedRows);
        });
    }

    public function getGrns(array $filters, int $perPage = 15)
    {
        return $this->repo->findAll($filters, $perPage);
    }

    public function getGrnById(int $id)
    {
        return $this->repo->findById($id);
    }

    public function updateGrn(int $grnId, array $data): Grn
    {
        $grn = $this->repo->findById($grnId);

        if (! empty($data['supplier_id'])) {
            $this->ensureActiveSupplier((int) $data['supplier_id']);
        }

        $grn->update([
            'supplier_id' => $data['supplier_id'] ?? $grn->supplier_id,
            'supplier_doc_no' => $data['supplier_doc_no'] ?? $grn->supplier_doc_no,
            'supplier_doc_date' => $data['supplier_doc_date'] ?? $grn->supplier_doc_date,
            'grn_date' => $data['grn_date'] ?? $grn->grn_date,
            'remark' => $data['remark'] ?? $grn->remark,
            'updated_by' => Auth::id(),
        ]);

        return $grn->fresh(GrnRepository::EAGER_LOADS);
    }

    public function deleteGrn(int $grnId): void
    {
        $grn = $this->repo->findById($grnId);

        $grn->delete();
    }

    public function saveQcResult(int $grnItemId, array $qcData): GrnItem
    {
        return DB::transaction(function () use ($grnItemId, $qcData) {
            $item = GrnItem::with('item')->lockForUpdate()->findOrFail($grnItemId);

            if ($item->line_status === GrnItem::LINE_STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'line_status' => 'A cancelled GRN line cannot be QC\'d.',
                ]);
            }

            if (in_array($item->line_status, [GrnItem::LINE_STATUS_QC_DONE, GrnItem::LINE_STATUS_STOCK_POSTED], true)) {
                throw ValidationException::withMessages([
                    'line_status' => 'QC has already been recorded for this line.',
                ]);
            }

            if ($item->item->item_type === ItemMaster::TYPE_RM) {
                $hasApprovedIir = InspectionReport::where('grn_item_id', $item->id)
                    ->where('report_type', InspectionReport::REPORT_TYPE_INCOMING)
                    ->where('status', InspectionReport::STATUS_APPROVED)
                    ->exists();

                if (! $hasApprovedIir) {
                    throw ValidationException::withMessages([
                        'grn_item_id' => 'An approved Incoming Inspection Report (IIR) is required for this raw material line before QC can be saved.',
                    ]);
                }
            }

            $acceptedQty = (float) ($qcData['accepted_qty'] ?? 0);
            $rejectedQty = (float) ($qcData['rejected_qty'] ?? 0);
            $shortQty = (float) ($qcData['short_qty'] ?? 0);
            $totalQcQty = $acceptedQty + $rejectedQty + $shortQty;
            $receivedQty = (float) $item->received_qty;

            if ($totalQcQty > $receivedQty + 0.001) {
                throw ValidationException::withMessages([
                    'accepted_qty' => 'Accepted + rejected + short quantity cannot exceed received quantity.',
                ]);
            }

            if (abs($totalQcQty - $receivedQty) > 0.001) {
                throw ValidationException::withMessages([
                    'accepted_qty' => 'Accepted + rejected + short quantity must equal received quantity.',
                ]);
            }

            $movementId = null;

            if ($acceptedQty > 0) {
                $movement = $this->stockService->stockIn([
                    'item_id' => $item->item_id,
                    'location_id' => $item->location_id,
                    'batch_no' => $item->batch_no,
                    'heat_no' => $item->heat_no,
                    'serial_no' => $item->serial_no,
                    'qty' => $acceptedQty,
                    'rate' => $item->rate,
                    'transaction_type' => StockMovement::TYPE_QC_ACCEPT,
                    'trans_id' => $item->grn_id,
                    'trans_item_id' => $item->id,
                    'transaction_date' => now(),
                ]);

                $movementId = $movement->id;
            }

            $item->update([
                'accepted_qty' => $acceptedQty,
                'rejected_qty' => $rejectedQty,
                'short_qty' => $shortQty,
                'heat_verified' => $qcData['heat_verified'] ?? false,
                'inspected_by' => Auth::id(),
                'inspected_at' => now(),
                'test_report_id' => $qcData['test_report_id'] ?? null,
                'stock_movement_id' => $movementId,
                'line_status' => $acceptedQty > 0 ? GrnItem::LINE_STATUS_STOCK_POSTED : GrnItem::LINE_STATUS_QC_DONE,
                'remark' => $qcData['remark'] ?? $item->remark,
                'updated_by' => Auth::id(),
            ]);

            $this->maybeCompleteGrn($item->grn_id);

            return $item->fresh(['grn', 'poItem', 'item', 'location']);
        });
    }

    // Rate is only editable while the line hasn't been QC'd yet — once QC_DONE or
    // STOCK_POSTED, the rate has already been used for stock valuation and editing
    // it here would desync item_stocks.avg_rate from what was actually posted.
    public function updateItemRate(int $grnItemId, float $rate): GrnItem
    {
        $item = GrnItem::lockForUpdate()->findOrFail($grnItemId);

        if (in_array($item->line_status, [GrnItem::LINE_STATUS_QC_DONE, GrnItem::LINE_STATUS_STOCK_POSTED, GrnItem::LINE_STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'rate' => 'Rate can only be edited before QC is recorded for this line.',
            ]);
        }

        $item->update([
            'rate' => $rate,
            'updated_by' => Auth::id(),
        ]);

        return $item->fresh(['grn', 'poItem', 'item', 'location']);
    }

    public function cancelGrn(int $grnId): Grn
    {
        return DB::transaction(function () use ($grnId) {
            $grn = $this->repo->findById($grnId);

            if ($grn->status === Grn::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => 'This GRN is already cancelled.',
                ]);
            }

            foreach ($grn->items as $item) {
                $this->assertNoDownstreamReferences($item);

                if ($item->po_item_id) {
                    PurchaseOrderItem::where('id', $item->po_item_id)->decrement('received_qty', (float) $item->received_qty);
                }

                if ($item->line_status === GrnItem::LINE_STATUS_STOCK_POSTED && $item->stock_movement_id) {
                    $this->stockService->reverse($item->stock_movement_id);
                }

                $item->update([
                    'line_status' => GrnItem::LINE_STATUS_CANCELLED,
                    'updated_by' => Auth::id(),
                ]);
            }

            $grn->update([
                'status' => Grn::STATUS_CANCELLED,
                'updated_by' => Auth::id(),
            ]);

            return $grn->fresh(GrnRepository::EAGER_LOADS);
        });
    }

    protected function assertNoDownstreamReferences(GrnItem $item): bool
    {
        // No downstream module (e.g. a future Purchase Invoice) references grn_items yet.
        // Placeholder so a real check can be added later without touching cancelGrn().
        return true;
    }

    protected function maybeCompleteGrn(int $grnId): void
    {
        $grn = Grn::with('items')->find($grnId);

        if (! $grn) {
            return;
        }

        $lines = $grn->items instanceof \Illuminate\Support\Collection
            ? $grn->items
            : collect($grn->items ?? []);

        $allDone = $lines->every(fn ($line) => in_array($line->line_status, [
            GrnItem::LINE_STATUS_QC_DONE,
            GrnItem::LINE_STATUS_STOCK_POSTED,
            GrnItem::LINE_STATUS_CANCELLED,
        ], true));

        if ($allDone) {
            $grn->update([
                'status' => Grn::STATUS_COMPLETED,
                'updated_by' => Auth::id(),
            ]);
        }
    }

    protected function buildLineRows(array $itemData, ItemMaster $item, float $requestedQty, int $index): array
    {
        $batchNo = $item->batch_tracking ? $this->requireField($itemData, 'batch_no', $index) : 'GENERAL';
        $heatNo = $item->heat_tracking ? $this->requireField($itemData, 'heat_no', $index) : 'NA';

        $baseRow = [
            'po_item_id' => $itemData['po_item_id'] ?? null,
            'item_id' => $itemData['item_id'],
            'grade_id' => $itemData['grade_id'] ?? null,
            'commercial_unit' => $itemData['commercial_unit'] ?? null,
            'commercial_qty' => $itemData['commercial_qty'] ?? null,
            'rate' => $itemData['rate'] ?? null,
            'batch_no' => $batchNo,
            'heat_no' => $heatNo,
            'location_id' => $itemData['location_id'],
            'remark' => $itemData['remark'] ?? null,
        ];

        if (! $item->serial_tracking) {
            return [array_merge($baseRow, [
                'received_qty' => $requestedQty,
                'serial_no' => 'NA',
            ])];
        }

        $serials = $itemData['serial_numbers'] ?? [];

        if (count($serials) !== (int) $requestedQty || (float) (int) $requestedQty !== $requestedQty) {
            throw ValidationException::withMessages([
                'items.' . $index . '.serial_numbers' => 'Exactly one unique serial number is required per unit of received_qty for a serial-tracked item.',
            ]);
        }

        if (count($serials) !== count(array_unique($serials))) {
            throw ValidationException::withMessages([
                'items.' . $index . '.serial_numbers' => 'Serial numbers must be unique within this GRN line.',
            ]);
        }

        if (GrnItem::whereIn('serial_no', $serials)->where('item_id', $itemData['item_id'])->exists()) {
            throw ValidationException::withMessages([
                'items.' . $index . '.serial_numbers' => 'One or more serial numbers already exist for this item.',
            ]);
        }

        return array_map(fn ($serial) => array_merge($baseRow, [
            'received_qty' => 1,
            'serial_no' => $serial,
        ]), $serials);
    }

    protected function requireField(array $data, string $field, int $index): string
    {
        if (empty($data[$field])) {
            throw ValidationException::withMessages([
                'items.' . $index . '.' . $field => "The {$field} field is required for this item's tracking configuration.",
            ]);
        }

        return $data[$field];
    }

    protected function ensureActiveSupplier(int $supplierId): void
    {
        $exists = PartyMaster::where('id', $supplierId)->where('role', 'supplier')->where('status', 1)->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Selected supplier is not a valid active supplier.',
            ]);
        }
    }
}

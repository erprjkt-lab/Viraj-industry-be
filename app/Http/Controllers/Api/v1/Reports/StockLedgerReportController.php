<?php

namespace App\Http\Controllers\Api\v1\Reports;

use App\Http\Controllers\Api\v1\ApiController;
use App\Http\Resources\Reports\StockLedgerReportResource;
use App\Models\StockMovement;
use App\Services\Reports\StockLedgerReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockLedgerReportController extends ApiController
{
    public function __construct(private StockLedgerReportService $reportService)
    {
        $this->middleware('permission:read reports-inventory')->only(['index', 'export']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['item_id', 'location_id', 'transaction_type', 'from_date', 'to_date']);
        $rows = $this->reportService->get($filters, (int) $request->query('per_page', 20));

        return $this->paginated('Stock ledger report retrieved', StockLedgerReportResource::collection($rows), $rows);
    }

    /**
     * Streamed CSV export — walks the same filtered query via an unbuffered
     * cursor so a full year of movements can export without the browser or
     * PHP memory limits that bit the paginated/full-collection approach.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $request->only(['item_id', 'location_id', 'transaction_type', 'from_date', 'to_date']);

        $headers = [
            'id', 'transaction_date', 'transaction_type', 'transaction_label', 'direction',
            'item_id', 'item_code', 'item_name', 'location_id', 'location_name',
            'batch_no', 'heat_no', 'serial_no', 'quantity', 'rate', 'trans_id', 'trans_item_id',
        ];

        return response()->streamDownload(function () use ($filters, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($this->reportService->cursor($filters) as $movement) {
                fputcsv($handle, [
                    $movement->id,
                    $movement->transaction_date?->toDateTimeString(),
                    $movement->transaction_type,
                    StockMovement::TYPE_LABELS[$movement->transaction_type] ?? 'Unknown',
                    $movement->in_out === StockMovement::IN ? 'IN' : 'OUT',
                    $movement->item_id,
                    $movement->item_code,
                    $movement->item_name,
                    $movement->location_id,
                    $movement->location_name,
                    $movement->batch_no,
                    $movement->heat_no,
                    $movement->serial_no,
                    (float) $movement->quantity,
                    $movement->rate !== null ? (float) $movement->rate : null,
                    $movement->trans_id,
                    $movement->trans_item_id,
                ]);
            }

            fclose($handle);
        }, 'stock-ledger-report.csv', ['Content-Type' => 'text/csv']);
    }
}

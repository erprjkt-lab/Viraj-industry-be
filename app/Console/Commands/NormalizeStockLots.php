<?php

namespace App\Console\Commands;

use App\Models\ItemMaster;
use App\Models\ItemStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeStockLots extends Command
{
    protected $signature = 'stock:normalize-lots {--dry-run : Report what would change without writing anything}';

    protected $description = 'One-time cleanup: merge item_stocks rows booked under a batch/heat/serial that disagrees with the item\'s own tracking flags into the canonical GENERAL/NA key';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $itemsById = ItemMaster::query()->get()->keyBy('id');

        $strayRows = ItemStock::query()->get()->filter(function (ItemStock $row) use ($itemsById) {
            $item = $itemsById->get($row->item_id);

            if (! $item) {
                return false;
            }

            return (! $item->batch_tracking && $row->batch_no !== 'GENERAL')
                || (! $item->heat_tracking && $row->heat_no !== 'NA')
                || (! $item->serial_tracking && $row->serial_no !== 'NA');
        });

        if ($strayRows->isEmpty()) {
            $this->info('No mis-keyed item_stocks rows found.');

            return self::SUCCESS;
        }

        $this->warn("Found {$strayRows->count()} mis-keyed row(s).");

        foreach ($strayRows as $row) {
            $item = $itemsById->get($row->item_id);

            $canonicalKey = [
                'item_id' => $row->item_id,
                'location_id' => $row->location_id,
                'batch_no' => $item->batch_tracking ? $row->batch_no : 'GENERAL',
                'heat_no' => $item->heat_tracking ? $row->heat_no : 'NA',
                'serial_no' => $item->serial_tracking ? $row->serial_no : 'NA',
            ];

            $this->line(sprintf(
                '  item #%d (%s) @ location #%d: [%s/%s/%s] qty %s -> merging into [%s/%s/%s]',
                $row->item_id,
                $item->item_code ?? '?',
                $row->location_id,
                $row->batch_no,
                $row->heat_no,
                $row->serial_no,
                $row->qty,
                $canonicalKey['batch_no'],
                $canonicalKey['heat_no'],
                $canonicalKey['serial_no']
            ));

            if ($dryRun) {
                continue;
            }

            DB::transaction(function () use ($row, $canonicalKey) {
                $canonical = ItemStock::where($canonicalKey)->lockForUpdate()->first();

                if (! $canonical) {
                    ItemStock::create(array_merge($canonicalKey, ['qty' => 0]));
                    $canonical = ItemStock::where($canonicalKey)->lockForUpdate()->firstOrFail();
                }

                $strayQty = (float) $row->qty;
                $canonicalQty = (float) $canonical->qty;
                $newQty = $canonicalQty + $strayQty;

                if ($newQty > 0 && ($row->avg_rate || $canonical->avg_rate)) {
                    $strayValue = $strayQty * (float) ($row->avg_rate ?? 0);
                    $canonicalValue = $canonicalQty * (float) ($canonical->avg_rate ?? 0);
                    $canonical->avg_rate = round(($strayValue + $canonicalValue) / $newQty, 2);
                }

                $canonical->qty = $newQty;
                $canonical->save();

                $row->delete();
            });
        }

        $this->info($dryRun ? 'Dry run complete — no changes written.' : 'Cleanup complete.');

        return self::SUCCESS;
    }
}

<?php

namespace Tests\Unit;

use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class StockAccessBoundaryTest extends TestCase
{
    /**
     * StockService.php must be the only file that reads/writes the stock_movement and
     * item_stocks tables (per GRN_and_Stock_Task.md's explicit code-review rule). Referencing
     * the StockMovement class for its type/direction constants elsewhere (e.g. GrnService
     * passing StockMovement::TYPE_QC_ACCEPT into StockService::stockIn()) is fine — only
     * direct table/model query calls are restricted.
     */
    public function test_only_stock_service_touches_stock_tables_directly(): void
    {
        $allowedFile = 'StockService.php';

        $dbCallPattern = '/\b(ItemStock|StockMovement)::(create|where|find|findOrFail|query|all|update|save|delete|lockForUpdate|whereIn|whereNull|first|firstOrFail|paginate)\s*\(/';
        $rawTablePattern = '/DB::table\(\s*[\'"](item_stocks|stock_movement)[\'"]/';

        $violations = [];

        $finder = new Finder();
        $finder->files()->in(app_path())->name('*.php');

        foreach ($finder as $file) {
            if ($file->getFilename() === $allowedFile) {
                continue;
            }

            $contents = $file->getContents();
            $lines = explode("\n", $contents);

            foreach ($lines as $lineNumber => $line) {
                if (preg_match($dbCallPattern, $line) || preg_match($rawTablePattern, $line)) {
                    $violations[] = $file->getRelativePathname() . ':' . ($lineNumber + 1) . ' — ' . trim($line);
                }
            }
        }

        $this->assertEmpty($violations, "Found stock table access outside StockService.php:\n" . implode("\n", $violations));
    }
}

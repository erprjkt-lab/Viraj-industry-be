<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // key => table (count includes soft-deleted rows, matching the old
    // withTrashed()->count() behavior these sequences replace).
    private const SEQUENCES = [
        'purchase_order' => 'purchase_orders',
        'purchase_requisition' => 'purchase_requisitions',
        'job_card_challan' => 'job_card_challans',
        'grn' => 'grn',
        'delivery_challan' => 'delivery_challans',
        'sales_invoice' => 'sales_invoices',
        'purchase_invoice' => 'purchase_invoices',
        'inspection_report' => 'inspection_reports',
        'job_card' => 'job_cards',
        'production_plan' => 'production_plans',
        'opening_stock' => 'opening_stocks',
        'purchase_enquiry' => 'purchase_enquiries',
        'sales_enquiry' => 'sales_enquiries',
        'stock_adjustment' => 'stock_adjustments',
        'sales_quotation' => 'sales_quotations',
        'supplier_quotation' => 'supplier_quotations',
        'stock_transfer' => 'stock_transfers',
        'sales_order' => 'sales_orders',
        'stock_requisition' => 'stock_requisitions',
    ];

    public function up(): void
    {
        foreach (self::SEQUENCES as $key => $table) {
            if (! \Illuminate\Support\Facades\Schema::hasTable($table)) {
                continue;
            }

            $count = DB::table($table)->count();

            DB::table('document_sequences')->insert([
                'key' => $key,
                'last_number' => $count,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('customer_complaints')) {
            $year = date('y');
            $count = DB::table('customer_complaints')->whereYear('created_at', now()->year)->count();

            DB::table('document_sequences')->insert([
                'key' => "customer_complaint_{$year}",
                'last_number' => $count,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('document_sequences')->whereIn('key', array_keys(self::SEQUENCES))->delete();
        DB::table('document_sequences')->where('key', 'like', 'customer_complaint_%')->delete();
    }
};

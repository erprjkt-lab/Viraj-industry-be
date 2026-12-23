<?php

use App\Http\Controllers\Api\v1\AttendanceController;
use App\Http\Controllers\Api\v1\CompanyInfoController;
use App\Http\Controllers\Api\v1\ComplaintResolutionController;
use App\Http\Controllers\Api\v1\ConsumableController;
use App\Http\Controllers\Api\v1\CustomerComplaintController;
use App\Http\Controllers\Api\v1\CustomerController;
use App\Http\Controllers\Api\v1\CustomerItemPriceController;
use App\Http\Controllers\Api\v1\DashboardController;
use App\Http\Controllers\Api\v1\DeliveryChallanController;
use App\Http\Controllers\Api\v1\DeliveryChallanItemController;
use App\Http\Controllers\Api\v1\DepartmentController;
use App\Http\Controllers\Api\v1\DesignationController;
use App\Http\Controllers\Api\v1\DieBlockController;
use App\Http\Controllers\Api\v1\EmployeeController;
use App\Http\Controllers\Api\v1\FinishedGoodController;
use App\Http\Controllers\Api\v1\FixtureController;
use App\Http\Controllers\Api\v1\GaugeInstrumentController;
use App\Http\Controllers\Api\v1\GrnController;
use App\Http\Controllers\Api\v1\GrnItemController;
use App\Http\Controllers\Api\v1\HsnCodeController;
use App\Http\Controllers\Api\v1\InspectionParameterController;
use App\Http\Controllers\Api\v1\InspectionReadingController;
use App\Http\Controllers\Api\v1\InspectionReportController;
use App\Http\Controllers\Api\v1\ItemBomController;
use App\Http\Controllers\Api\v1\ItemProcessRouteController;
use App\Http\Controllers\Api\v1\ItemCategoryController;
use App\Http\Controllers\Api\v1\JobCardAcceptanceController;
use App\Http\Controllers\Api\v1\JobCardBomRequirementController;
use App\Http\Controllers\Api\v1\JobCardChallanController;
use App\Http\Controllers\Api\v1\JobCardChallanRequestController;
use App\Http\Controllers\Api\v1\JobCardController;
use App\Http\Controllers\Api\v1\JobCardMovementController;
use App\Http\Controllers\Api\v1\FurnaceLogController;
use App\Http\Controllers\Api\v1\ItemCostingController;
use App\Http\Controllers\Api\v1\JobCardQtyRevisionController;
use App\Http\Controllers\Api\v1\LabourCostController;
use App\Http\Controllers\Api\v1\LocationController;
use App\Http\Controllers\Api\v1\MachineController;
use App\Http\Controllers\Api\v1\MaintenanceChecklistItemController;
use App\Http\Controllers\Api\v1\MaintenanceLogController;
use App\Http\Controllers\Api\v1\MaintenanceScheduleController;
use App\Http\Controllers\Api\v1\MaterialGradeController;
use App\Http\Controllers\Api\v1\MaterialIssueController;
use App\Http\Controllers\Api\v1\MaterialReturnController;
use App\Http\Controllers\Api\v1\OpeningStockController;
use App\Http\Controllers\Api\v1\PackingMaterialController;
use App\Http\Controllers\Api\v1\PermissionController;
use App\Http\Controllers\Api\v1\ProcessController;
use App\Http\Controllers\Api\v1\ProcessLogController;
use App\Http\Controllers\Api\v1\ProductionReceiptController;
use App\Http\Controllers\Api\v1\PurchaseEnquiryController;
use App\Http\Controllers\Api\v1\PurchaseEnquiryItemController;
use App\Http\Controllers\Api\v1\PurchaseInvoiceController;
use App\Http\Controllers\Api\v1\PurchaseOrderController;
use App\Http\Controllers\Api\v1\PurchaseOrderItemController;
use App\Http\Controllers\Api\v1\PurchaseRequisitionController;
use App\Http\Controllers\Api\v1\RawMaterialController;
use App\Http\Controllers\Api\v1\Reports\AuditLogReportController;
use App\Http\Controllers\Api\v1\Reports\CustomerComplaintsReportController;
use App\Http\Controllers\Api\v1\Reports\CustomerSalesSummaryReportController;
use App\Http\Controllers\Api\v1\Reports\GrnRegisterReportController;
use App\Http\Controllers\Api\v1\Reports\InspectionSummaryReportController;
use App\Http\Controllers\Api\v1\Reports\JobCardStatusReportController;
use App\Http\Controllers\Api\v1\Reports\OpeningVsCurrentStockReportController;
use App\Http\Controllers\Api\v1\Reports\OrderFulfillmentReportController;
use App\Http\Controllers\Api\v1\Reports\OutsourceChallanReportController;
use App\Http\Controllers\Api\v1\Reports\ProductionOutputReportController;
use App\Http\Controllers\Api\v1\Reports\PurchaseOrderStatusReportController;
use App\Http\Controllers\Api\v1\Reports\ReorderReportController;
use App\Http\Controllers\Api\v1\Reports\RejectionReportController;
use App\Http\Controllers\Api\v1\Reports\SalesFunnelReportController;
use App\Http\Controllers\Api\v1\Reports\SalesRegisterReportController;
use App\Http\Controllers\Api\v1\Reports\StockLedgerReportController;
use App\Http\Controllers\Api\v1\Reports\StockTransferReportController;
use App\Http\Controllers\Api\v1\Reports\StockValuationReportController;
use App\Http\Controllers\Api\v1\Reports\SupplierPerformanceReportController;
use App\Http\Controllers\Api\v1\RejectionController;
use App\Http\Controllers\Api\v1\RejectionReasonController;
use App\Http\Controllers\Api\v1\RejectionReviewController;
use App\Http\Controllers\Api\v1\RoleController;
use App\Http\Controllers\Api\v1\SalesEnquiryController;
use App\Http\Controllers\Api\v1\SalesEnquiryItemController;
use App\Http\Controllers\Api\v1\SalesInvoiceController;
use App\Http\Controllers\Api\v1\SalesInvoiceItemController;
use App\Http\Controllers\Api\v1\SalesOrderController;
use App\Http\Controllers\Api\v1\SalesOrderItemController;
use App\Http\Controllers\Api\v1\SalesOrderProductionStatusController;
use App\Http\Controllers\Api\v1\SalesQuotationController;
use App\Http\Controllers\Api\v1\ShiftController;
use App\Http\Controllers\Api\v1\StockAdjustmentController;
use App\Http\Controllers\Api\v1\StockController;
use App\Http\Controllers\Api\v1\StockIssueController;
use App\Http\Controllers\Api\v1\StockRequisitionController;
use App\Http\Controllers\Api\v1\StockTransferController;
use App\Http\Controllers\Api\v1\SupplierController;
use App\Http\Controllers\Api\v1\SupplierQuotationController;
use App\Http\Controllers\Api\v1\TermsConditionController;
use App\Http\Controllers\Api\v1\UomController;
use App\Http\Controllers\Api\v1\VendorController;

return [

    /*
    |--------------------------------------------------------------------------
    | Read-only lookup dependencies
    |--------------------------------------------------------------------------
    |
    | These module permissions allow read access to a master lookup used by
    | the module's forms. They never grant write, modify, or delete access to
    | the master itself.
    */
    'lookup_access' => [
        'rejection-reasons' => ['rejections'],
        'customers' => [
            'sales-enquiries', 'sales-quotations', 'sales-orders',
            'delivery-challans', 'sales-invoices', 'customer-complaints', 'job-cards',
            'sales-order-production-status', 'customer-item-prices',
        ],
        'suppliers' => [
            'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
        ],
        'vendors' => ['job-card-challans', 'job-cards'],
        'finished-goods' => [
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
            'sales-enquiries', 'sales-quotations', 'sales-orders', 'delivery-challans', 'sales-invoices',
            'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock', 'stock-issues', 'stock-requisitions',
            'job-cards', 'job-card-challans', 'item-bom', 'inspection-parameters', 'rejections',
            'sales-order-production-status', 'customer-item-prices',
        ],
        'raw-materials' => [
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
            'sales-enquiries', 'sales-quotations', 'sales-orders', 'delivery-challans', 'sales-invoices',
            'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock', 'stock-issues', 'stock-requisitions',
            'job-cards', 'item-bom', 'inspection-parameters', 'rejections',
        ],
        'consumables' => [
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
            'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock', 'stock-issues', 'stock-requisitions',
        ],
        'machines' => [
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
            'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock', 'stock-issues', 'stock-requisitions',
        ],
        'gauge-instruments' => [
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
            'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock', 'stock-issues', 'stock-requisitions',
        ],
        'packing-materials' => [
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
            'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock', 'stock-issues', 'stock-requisitions',
        ],
        'uom' => [
            'finished-goods', 'raw-materials',
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'purchase-invoices',
            'sales-enquiries', 'sales-quotations', 'sales-orders', 'delivery-challans', 'sales-invoices',
            'stock-requisitions', 'item-bom',
        ],
        'item-types' => [
            'finished-goods', 'raw-materials',
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
            'sales-enquiries', 'sales-quotations', 'sales-orders', 'delivery-challans', 'sales-invoices',
            'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock', 'stock-issues', 'stock-requisitions',
            'job-cards', 'job-card-challans', 'item-bom', 'inspection-parameters', 'rejections',
        ],
        'item-categories' => [
            'finished-goods', 'raw-materials',
        ],
        'hsn-codes' => [
            'finished-goods', 'raw-materials',
        ],
        'material-grades' => [
            'finished-goods', 'raw-materials',
            'purchase-requisitions', 'purchase-enquiries', 'purchase-orders', 'grn', 'purchase-invoices',
            'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock', 'stock-issues', 'stock-requisitions',
            'job-cards', 'job-card-challans', 'item-bom', 'inspection-parameters', 'rejections',
        ],
        'locations' => [
            'grn', 'stock-transfer', 'opening-stock', 'stock-adjustments', 'stock-issues',
            'stock-requisitions', 'job-cards', 'job-card-challans',
        ],
        'terms-conditions' => [
            'purchase-enquiries', 'purchase-orders', 'purchase-invoices',
            'sales-quotations', 'sales-orders', 'sales-invoices',
        ],
        'processes' => ['job-cards', 'job-card-challans', 'item-bom', 'inspection-parameters'],
        'item-process-routes' => ['job-cards', 'item-bom'],
        'menus' => ['permissions'],
        'departments' => ['employees', 'purchase-requisitions', 'stock-requisitions'],
        'designations' => ['employees'],
        'shifts' => ['employees'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Folder menus (structural grouping, no permissions)
    |--------------------------------------------------------------------------
    */
    'folders' => [
        ['name' => 'HR / User',        'icon' => 'users',          'key' => 'hr-user',      'parent_key' => null, 'sequence' => 5],
        ['name' => 'Masters',          'icon' => 'database',       'key' => 'masters',      'parent_key' => null, 'sequence' => 10],
        ['name' => 'Purchase',         'icon' => 'shopping-cart',  'key' => 'purchase',     'parent_key' => null, 'sequence' => 20],
        ['name' => 'Sales',            'icon' => 'trending-up',    'key' => 'sales',        'parent_key' => null, 'sequence' => 30],
        ['name' => 'Inventory',        'icon' => 'package',        'key' => 'inventory',    'parent_key' => null, 'sequence' => 40],
        ['name' => 'Production',       'icon' => 'cpu',            'key' => 'production',   'parent_key' => null, 'sequence' => 50],
        ['name' => 'Maintenance',      'icon' => 'tool',           'key' => 'maintenance',  'parent_key' => null, 'sequence' => 55],
        ['name' => 'Quality',          'icon' => 'check-circle',   'key' => 'quality',      'parent_key' => null, 'sequence' => 60],
        ['name' => 'Reports',          'icon' => 'bar-chart-2',    'key' => 'reports',      'parent_key' => null, 'sequence' => 70],
    ],

    /*
    |--------------------------------------------------------------------------
    | Module definitions
    |--------------------------------------------------------------------------
    */
    'modules' => [

        // ── Dashboard ───────────────────────────────────────────────────

        'dashboard' => [
            'label' => 'Dashboard',
            'icon' => 'home',
            'route' => 'dashboard',
            'parent_key' => null,
            'sequence' => 5,
            'actions' => ['read'],
            'controllers' => [DashboardController::class],
        ],

        // ── HR / User ────────────────────────────────────────────────────

        'employees' => [
            'label' => 'Employee',
            'icon' => 'users',
            'route' => 'employees',
            'parent_key' => 'hr-user',
            'sequence' => 10,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [EmployeeController::class],
        ],

        'shifts' => [
            'label' => 'Shift',
            'icon' => 'clock',
            'route' => 'shifts',
            'parent_key' => 'hr-user',
            'sequence' => 20,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [ShiftController::class],
        ],

        'departments' => [
            'label' => 'Department',
            'icon' => 'briefcase',
            'route' => 'departments',
            'parent_key' => 'hr-user',
            'sequence' => 30,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [DepartmentController::class],
        ],

        'designations' => [
            'label' => 'Designation',
            'icon' => 'award',
            'route' => 'designations',
            'parent_key' => 'hr-user',
            'sequence' => 40,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [DesignationController::class],
        ],

        'permissions' => [
            'label' => 'User Permission',
            'icon' => 'key',
            'route' => 'permissions',
            'parent_key' => 'hr-user',
            'sequence' => 50,
            'actions' => ['read', 'write', 'delete'],
            'controllers' => [PermissionController::class],
        ],

        'roles' => [
            'label' => 'Role',
            'icon' => 'shield',
            'route' => 'roles',
            'parent_key' => 'hr-user',
            'sequence' => 51,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [RoleController::class],
            'action_overrides' => [
                'syncPermissions' => 'modify',
            ],
        ],

        'company-info' => [
            'label' => 'Company Info',
            'icon' => 'building',
            'route' => 'company-info',
            'parent_key' => 'hr-user',
            'sequence' => 55,
            // Single-row settings record — no create/delete, just view + edit.
            'actions' => ['read', 'modify'],
            'controllers' => [CompanyInfoController::class],
        ],

        'attendance' => [
            'label' => 'Attendance',
            'icon' => 'calendar-check',
            'route' => 'attendance',
            'parent_key' => 'hr-user',
            'sequence' => 60,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [AttendanceController::class],
            'action_overrides' => [
                'bulkStore' => 'write',
                'monthlyReport' => 'read',
            ],
        ],

        // ── Masters ─────────────────────────────────────────────────────

        'customers' => [
            'label' => 'Customer',
            'icon' => 'user-check',
            'route' => 'customers',
            'parent_key' => 'masters',
            'sequence' => 10,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [CustomerController::class],
        ],

        'vendors' => [
            'label' => 'Vendor',
            'icon' => 'user',
            'route' => 'vendors',
            'parent_key' => 'masters',
            'sequence' => 20,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [VendorController::class],
        ],

        'suppliers' => [
            'label' => 'Supplier',
            'icon' => 'truck',
            'route' => 'suppliers',
            'parent_key' => 'masters',
            'sequence' => 30,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [SupplierController::class],
        ],

        'finished-goods' => [
            'label' => 'Finish Good',
            'icon' => 'package',
            'route' => 'finished-goods',
            'parent_key' => 'masters',
            'sequence' => 40,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [FinishedGoodController::class],
        ],

        'raw-materials' => [
            'label' => 'Raw Material',
            'icon' => 'disc',
            'route' => 'raw-materials',
            'parent_key' => 'masters',
            'sequence' => 50,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [RawMaterialController::class],
        ],

        'uom' => [
            'label' => 'Unit',
            'icon' => 'hash',
            'route' => 'uom-master',
            'parent_key' => 'masters',
            'sequence' => 70,
            'actions' => ['read'],
            'controllers' => [UomController::class],
        ],

        'terms-conditions' => [
            'label' => 'Terms & Conditions',
            'icon' => 'file-text',
            'route' => 'terms-conditions',
            'parent_key' => 'masters',
            'sequence' => 80,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [TermsConditionController::class],
        ],

        'hsn-codes' => [
            'label' => 'HSN Master',
            'icon' => 'file-text',
            'route' => 'hsn-codes',
            'parent_key' => 'masters',
            'sequence' => 90,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [HsnCodeController::class],
        ],

        'material-grades' => [
            'label' => 'Material Grade',
            'icon' => 'thermometer',
            'route' => 'material-grades',
            'parent_key' => 'masters',
            'sequence' => 100,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [MaterialGradeController::class],
        ],

        'item-categories' => [
            'label' => 'Item Category',
            'icon' => 'folder',
            'route' => 'item-categories',
            'parent_key' => 'masters',
            'sequence' => 110,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [ItemCategoryController::class],
        ],

        'machines' => [
            'label' => 'Machine',
            'icon' => 'tool',
            'route' => 'machines',
            'parent_key' => 'masters',
            'sequence' => 115,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [MachineController::class],
        ],

        'consumables' => [
            'label' => 'Consumables',
            'icon' => 'box',
            'route' => 'consumables',
            'parent_key' => 'masters',
            'sequence' => 118,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [ConsumableController::class],
        ],

        'gauge-instruments' => [
            'label' => 'Gauge & Instruments',
            'icon' => 'tool',
            'route' => 'gauge-instruments',
            'parent_key' => 'masters',
            'sequence' => 119,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [GaugeInstrumentController::class],
        ],

        'packing-materials' => [
            'label' => 'Packing Materials',
            'icon' => 'box',
            'route' => 'packing-materials',
            'parent_key' => 'masters',
            'sequence' => 120,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [PackingMaterialController::class],
        ],

        'rejection-reasons' => [
            'label' => 'Rejection Reasons',
            'icon' => 'x-circle',
            'route' => 'rejection-reasons',
            'parent_key' => 'masters',
            'sequence' => 121,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [RejectionReasonController::class],
        ],

        'fixtures' => [
            'label' => 'Fixture',
            'icon' => 'tool',
            'route' => 'fixtures',
            'parent_key' => 'masters',
            'sequence' => 116,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [FixtureController::class],
        ],

        'dies-blocks' => [
            'label' => 'Dies/Blocks',
            'icon' => 'tool',
            'route' => 'dies-blocks',
            'parent_key' => 'masters',
            'sequence' => 117,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [DieBlockController::class],
        ],

        'locations' => [
            'label' => 'Store Location',
            'icon' => 'map-pin',
            'route' => 'locations',
            'parent_key' => 'inventory',
            'sequence' => 10,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [LocationController::class],
            'action_overrides' => [
                'deactivate' => 'modify',
                'tree' => 'read',
            ],
        ],

        'item-bom' => [
            'label' => 'BOM',
            'icon' => 'list',
            'route' => null,
            'parent_key' => 'production',
            'sequence' => 20,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [ItemBomController::class],
        ],

        'item-process-routes' => [
            'label' => 'Process Route',
            'icon' => 'git-branch',
            'route' => null,
            'parent_key' => 'production',
            'sequence' => 21,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [ItemProcessRouteController::class],
        ],

        'inspection-parameters' => [
            'label' => 'Inspection Parameters',
            'icon' => 'sliders',
            'route' => null,
            'parent_key' => 'quality',
            'sequence' => 20,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [InspectionParameterController::class],
        ],

        // ── Purchase ────────────────────────────────────────────────────

        'purchase-requisitions' => [
            'label' => 'Requisition',
            'icon' => 'clipboard',
            'route' => 'purchase-requisitions',
            'parent_key' => 'purchase',
            'sequence' => 10,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [PurchaseRequisitionController::class],
            'action_overrides' => [
                'cancel' => 'modify',
                'close' => 'modify',
                'reject' => 'approve',
            ],
        ],

        'purchase-enquiries' => [
            'label' => 'RFQ (Purchase Enquiry)',
            'icon' => 'search',
            'route' => 'purchase-enquiries',
            'parent_key' => 'purchase',
            'sequence' => 20,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [PurchaseEnquiryController::class, PurchaseEnquiryItemController::class, SupplierQuotationController::class],
            'action_overrides' => [
                'fromRequisitions' => 'write',
                'cancel' => 'modify',
                'quotationComparison' => 'read',
                'selectSupplier' => 'write',
                'createPurchaseOrder' => 'write',
            ],
        ],

        'purchase-orders' => [
            'label' => 'Purchase Order',
            'icon' => 'file-plus',
            'route' => 'purchase-orders',
            'parent_key' => 'purchase',
            'sequence' => 30,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [PurchaseOrderController::class, PurchaseOrderItemController::class],
        ],

        'grn' => [
            'label' => 'GRN',
            'icon' => 'download',
            'route' => 'grn',
            'parent_key' => 'purchase',
            'sequence' => 40,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [GrnController::class, GrnItemController::class],
            'action_overrides' => [
                'saveQc' => 'modify',
                'updateItemRate' => 'modify',
                'cancel' => 'modify',
            ],
        ],

        'purchase-invoices' => [
            'label' => 'Purchase Invoice',
            'icon' => 'dollar-sign',
            'route' => 'purchase-invoices',
            'parent_key' => 'purchase',
            'sequence' => 60,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [PurchaseInvoiceController::class],
            'action_overrides' => [
                'fromGrn' => 'write',
                'cancel' => 'modify',
                'post' => 'approve',
            ],
        ],

        // ── Sales ───────────────────────────────────────────────────────

        'sales-enquiries' => [
            'label' => 'Sales Enquiry',
            'icon' => 'inbox',
            'route' => 'sales-enquiries',
            'parent_key' => 'sales',
            'sequence' => 10,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [SalesEnquiryController::class, SalesEnquiryItemController::class],
            'action_overrides' => [
                'close' => 'modify',
            ],
        ],

        'sales-quotations' => [
            'label' => 'Quotation',
            'icon' => 'file-text',
            'route' => 'sales-quotations',
            'parent_key' => 'sales',
            'sequence' => 20,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [SalesQuotationController::class],
            'action_overrides' => [
                'fromEnquiry' => 'write',
                'accept' => 'approve',
                'reject' => 'approve',
                'revise' => 'modify',
                'pdf' => 'read',
            ],
        ],

        'sales-orders' => [
            'label' => 'Sales Order',
            'icon' => 'shopping-bag',
            'route' => 'sales-orders',
            'parent_key' => 'sales',
            'sequence' => 30,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [SalesOrderController::class, SalesOrderItemController::class],
            'action_overrides' => [
                'fromQuotation' => 'write',
                'cancel' => 'modify',
                'pdf' => 'read',
            ],
        ],

        'delivery-challans' => [
            'label' => 'Delivery Challan',
            'icon' => 'send',
            'route' => 'delivery-challans',
            'parent_key' => 'sales',
            'sequence' => 40,
            'actions' => ['read', 'write', 'modify'],
            'controllers' => [DeliveryChallanController::class, DeliveryChallanItemController::class],
            'action_overrides' => [
                'byOrder' => 'read',
                'cancel' => 'modify',
                'pdf' => 'read',
            ],
        ],

        'sales-invoices' => [
            'label' => 'Sales Invoice',
            'icon' => 'dollar-sign',
            'route' => 'sales-invoices',
            'parent_key' => 'sales',
            'sequence' => 50,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [SalesInvoiceController::class, SalesInvoiceItemController::class],
            'action_overrides' => [
                'fromChallan' => 'write',
                'cancel' => 'modify',
                'post' => 'approve',
                'pdf' => 'read',
            ],
        ],

        'customer-item-prices' => [
            'label' => 'Customer Price List',
            'icon' => 'tag',
            'route' => 'customer-item-prices',
            'parent_key' => 'sales',
            'sequence' => 55,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [CustomerItemPriceController::class],
        ],

        'customer-complaints' => [
            'label' => 'Customer Complain',
            'icon' => 'alert-circle',
            'route' => 'customer-complaints',
            'parent_key' => 'sales',
            'sequence' => 60,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [CustomerComplaintController::class, ComplaintResolutionController::class],
            'action_overrides' => [
                'startReview' => 'modify',
                'close' => 'modify',
            ],
        ],

        // ── Inventory ───────────────────────────────────────────────────

        'stock-transfer' => [
            'label' => 'Stock Transfer',
            'icon' => 'shuffle',
            'route' => 'stock-transfers',
            'parent_key' => 'inventory',
            'sequence' => 20,
            'actions' => ['read', 'write', 'delete'],
            'controllers' => [StockTransferController::class],
        ],

        'opening-stock' => [
            'label' => 'Opening Stock',
            'icon' => 'upload',
            'route' => 'opening-stocks',
            'parent_key' => 'inventory',
            'sequence' => 30,
            'actions' => ['read', 'write', 'delete'],
            'controllers' => [OpeningStockController::class],
        ],

        'stock-adjustments' => [
            'label' => 'Stock Adjustment',
            'icon' => 'sliders',
            'route' => 'stock-adjustments',
            'parent_key' => 'inventory',
            'sequence' => 40,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [StockAdjustmentController::class],
        ],

        'stock' => [
            'label' => 'Stock Ledger',
            'icon' => 'database',
            'route' => 'stock',
            'parent_key' => 'inventory',
            'sequence' => 50,
            'actions' => ['read'],
            'controllers' => [StockController::class],
        ],

        'stock-issues' => [
            'label' => 'Material Issue',
            'icon' => 'log-out',
            'route' => 'stock-issues',
            'parent_key' => 'inventory',
            'sequence' => 60,
            'actions' => ['read', 'write'],
            'controllers' => [StockIssueController::class],
            'action_overrides' => [
                'all' => 'read',
                'storeDirect' => 'write',
            ],
        ],

        'stock-requisitions' => [
            'label' => 'Requisition',
            'icon' => 'clipboard',
            'route' => 'stock-requisitions',
            'parent_key' => 'inventory',
            'sequence' => 70,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [StockRequisitionController::class],
            'action_overrides' => [
                'cancel' => 'modify',
                'close' => 'modify',
                'reject' => 'approve',
            ],
        ],

        // ── Production ──────────────────────────────────────────────────

        'processes' => [
            'label' => 'Process',
            'icon' => 'activity',
            'route' => 'processes',
            'parent_key' => 'production',
            'sequence' => 10,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [ProcessController::class],
        ],

        'job-cards' => [
            'label' => 'Work Order (Jobcard)',
            'icon' => 'file',
            'route' => 'job-cards',
            'parent_key' => 'production',
            'sequence' => 30,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [
                JobCardController::class,
                JobCardBomRequirementController::class,
                MaterialIssueController::class,
                MaterialReturnController::class,
                JobCardQtyRevisionController::class,
                ProcessLogController::class,
                ProductionReceiptController::class,
                JobCardMovementController::class,
                JobCardAcceptanceController::class,
            ],
        ],

        'sales-order-production-status' => [
            'label' => 'Sales Order Status',
            'icon' => 'clipboard',
            'route' => 'sales-order-production-status',
            'parent_key' => 'production',
            'sequence' => 35,
            'actions' => ['read'],
            'controllers' => [SalesOrderProductionStatusController::class],
        ],

        'job-card-challans' => [
            'label' => 'Outsource',
            'icon' => 'external-link',
            'route' => null,
            'parent_key' => 'production',
            'sequence' => 40,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [JobCardChallanRequestController::class, JobCardChallanController::class],
            'action_overrides' => [
                'pending' => 'read',
                'markReceived' => 'modify',
                'unmarkReceived' => 'modify',
                'close' => 'modify',
            ],
        ],

        'labour-cost-per-kg' => [
            'label' => 'Labour Cost Per Kg',
            'icon' => 'activity',
            'route' => 'labour-cost-per-kg',
            'parent_key' => 'production',
            'sequence' => 50,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [LabourCostController::class],
        ],

        'item-costings' => [
            'label' => 'Item Costing',
            'icon' => 'layers',
            'route' => 'item-costings',
            'parent_key' => 'production',
            'sequence' => 51,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [ItemCostingController::class],
            'action_overrides' => [
                'destroyItem' => 'delete',
            ],
        ],

        'furnace-logs' => [
            'label' => 'Furnace Log Sheet',
            'icon' => 'thermometer',
            'route' => 'furnace-logs',
            'parent_key' => 'production',
            'sequence' => 52,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [FurnaceLogController::class],
            'action_overrides' => [
                'destroyItem' => 'delete',
                'heatCount' => 'read',
                'pdf' => 'read',
            ],
        ],

        // ── Maintenance ─────────────────────────────────────────────────

        'maintenance-schedules' => [
            'label' => 'Schedules',
            'icon' => 'calendar',
            'route' => 'maintenance-schedules',
            'parent_key' => 'maintenance',
            'sequence' => 10,
            'actions' => ['read', 'write', 'modify', 'delete'],
            'controllers' => [MaintenanceScheduleController::class, MaintenanceChecklistItemController::class],
        ],

        'maintenance-logs' => [
            'label' => 'Logs',
            'icon' => 'tool',
            'route' => 'maintenance-logs',
            'parent_key' => 'maintenance',
            'sequence' => 20,
            'actions' => ['read', 'write', 'modify', 'delete', 'approve'],
            'controllers' => [MaintenanceLogController::class],
        ],

        // ── Quality ─────────────────────────────────────────────────────

        // IPR/FIR/IIR all share one table/lifecycle (inspection_reports +
        // inspection_readings) and one controller, distinguished only by
        // report_type (1=IPR, 2=FIR, 3=IIR) — but each gets its own
        // permission namespace below, enforced inside InspectionReportController
        // / InspectionReadingController by inspecting the report's own
        // report_type rather than by route-level middleware (the routes are
        // shared, so route-level gating can't tell IPR apart from FIR).
        'ipr' => [
            'label' => 'IPR',
            'icon' => 'clipboard',
            'route' => 'inspection-reports?report_type=1',
            'parent_key' => 'quality',
            'sequence' => 8,
            'actions' => ['read', 'write', 'approve'],
            'controllers' => [InspectionReportController::class, InspectionReadingController::class],
        ],

        'fir' => [
            'label' => 'FIR',
            'icon' => 'clipboard',
            'route' => 'inspection-reports?report_type=2',
            'parent_key' => 'quality',
            'sequence' => 9,
            'actions' => ['read', 'write', 'approve'],
            'controllers' => [InspectionReportController::class, InspectionReadingController::class],
        ],

        'iir' => [
            'label' => 'IIR',
            'icon' => 'clipboard',
            'route' => 'inspection-reports?report_type=3',
            'parent_key' => 'quality',
            'sequence' => 10,
            'actions' => ['read', 'write', 'approve'],
            'controllers' => [InspectionReportController::class, InspectionReadingController::class],
            'action_overrides' => [
                'indexForGrnItem' => 'read',
                'storeIncoming' => 'write',
                'fillableParameters' => 'read',
                'pdf' => 'read',
            ],
        ],

        'rejections' => [
            'label' => 'Rejection Review',
            'icon' => 'x-circle',
            'route' => 'rejections',
            'parent_key' => 'quality',
            'sequence' => 30,
            'actions' => ['read', 'write', 'approve'],
            'controllers' => [RejectionController::class, RejectionReviewController::class],
        ],

        // ── Reports (5 flat items, each bundling several report endpoints) ──

        'reports-sales' => [
            'label' => 'Sales',
            'icon' => 'trending-up',
            'route' => 'reports/sales',
            'parent_key' => 'reports',
            'sequence' => 10,
            'actions' => ['read'],
            'controllers' => [
                SalesRegisterReportController::class,
                OrderFulfillmentReportController::class,
                CustomerSalesSummaryReportController::class,
                SalesFunnelReportController::class,
                CustomerComplaintsReportController::class,
            ],
        ],

        'reports-purchase' => [
            'label' => 'Purchase',
            'icon' => 'shopping-cart',
            'route' => 'reports/purchase',
            'parent_key' => 'reports',
            'sequence' => 20,
            'actions' => ['read'],
            'controllers' => [
                GrnRegisterReportController::class,
                SupplierPerformanceReportController::class,
                PurchaseOrderStatusReportController::class,
            ],
        ],

        'reports-inventory' => [
            'label' => 'Inventory',
            'icon' => 'package',
            'route' => 'reports/inventory',
            'parent_key' => 'reports',
            'sequence' => 30,
            'actions' => ['read'],
            'controllers' => [
                StockLedgerReportController::class,
                StockValuationReportController::class,
                ReorderReportController::class,
                StockTransferReportController::class,
                OpeningVsCurrentStockReportController::class,
            ],
        ],

        'reports-hr' => [
            'label' => 'HR',
            'icon' => 'users',
            'route' => 'reports/hr',
            'parent_key' => 'reports',
            'sequence' => 40,
            'actions' => ['read'],
            'controllers' => [
                AuditLogReportController::class,
            ],
        ],

        'reports-production' => [
            'label' => 'Production',
            'icon' => 'cpu',
            'route' => 'reports/production',
            'parent_key' => 'reports',
            'sequence' => 50,
            'actions' => ['read'],
            'controllers' => [
                JobCardStatusReportController::class,
                ProductionOutputReportController::class,
                RejectionReportController::class,
                OutsourceChallanReportController::class,
                InspectionSummaryReportController::class,
            ],
        ],
    ],

];

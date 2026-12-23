<?php

use App\Http\Controllers\Api\v1\AttendanceController;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\CompanyInfoController;
use App\Http\Controllers\Api\v1\TagPrintController;
use App\Http\Controllers\Api\v1\ComplaintResolutionController;
use App\Http\Controllers\Api\v1\ConsumableController;
use App\Http\Controllers\Api\v1\CustomerComplaintController;
use App\Http\Controllers\Api\v1\CustomerController;
use App\Http\Controllers\Api\v1\CuttingJobController;
use App\Http\Controllers\Api\v1\CuttingLogController;
use App\Http\Controllers\Api\v1\DashboardController;
use App\Http\Controllers\Api\v1\DeliveryChallanController;
use App\Http\Controllers\Api\v1\DeliveryChallanItemController;
use App\Http\Controllers\Api\v1\DepartmentController;
use App\Http\Controllers\Api\v1\DieBlockController;
use App\Http\Controllers\Api\v1\FixtureController;
use App\Http\Controllers\Api\v1\DesignationController;
use App\Http\Controllers\Api\v1\EmployeeController;
use App\Http\Controllers\Api\v1\FinishedGoodController;
use App\Http\Controllers\Api\v1\GaugeInstrumentController;
use App\Http\Controllers\Api\v1\GrnController;
use App\Http\Controllers\Api\v1\GrnItemController;
use App\Http\Controllers\Api\v1\GrnTestReportController;
use App\Http\Controllers\Api\v1\HsnCodeController;
use App\Http\Controllers\Api\v1\InspectionParameterController;
use App\Http\Controllers\Api\v1\InspectionReadingController;
use App\Http\Controllers\Api\v1\InspectionReportController;
use App\Http\Controllers\Api\v1\ItemBomController;
use App\Http\Controllers\Api\v1\ItemController;
use App\Http\Controllers\Api\v1\ItemCategoryController;
use App\Http\Controllers\Api\v1\ItemProcessRouteController;
use App\Http\Controllers\Api\v1\ItemTypeController;
use App\Http\Controllers\Api\v1\JobCardAcceptanceController;
use App\Http\Controllers\Api\v1\JobCardBomRequirementController;
use App\Http\Controllers\Api\v1\JobCardChallanController;
use App\Http\Controllers\Api\v1\JobCardChallanRequestController;
use App\Http\Controllers\Api\v1\JobCardController;
use App\Http\Controllers\Api\v1\JobCardMovementController;
use App\Http\Controllers\Api\v1\FurnaceLogController;
use App\Http\Controllers\Api\v1\CustomerItemPriceController;
use App\Http\Controllers\Api\v1\ItemCostingController;
use App\Http\Controllers\Api\v1\JobCardQtyRevisionController;
use App\Http\Controllers\Api\v1\LabourCostController;
use App\Http\Controllers\Api\v1\LocationController;
use App\Http\Controllers\Api\v1\MachineController;
use App\Http\Controllers\Api\v1\MachinePlanController;
use App\Http\Controllers\Api\v1\MaintenanceChecklistItemController;
use App\Http\Controllers\Api\v1\MaintenanceLogController;
use App\Http\Controllers\Api\v1\MaintenanceScheduleController;
use App\Http\Controllers\Api\v1\MaterialGradeController;
use App\Http\Controllers\Api\v1\MaterialIssueController;
use App\Http\Controllers\Api\v1\MaterialReturnController;
use App\Http\Controllers\Api\v1\MenuController;
use App\Http\Controllers\Api\v1\OpeningStockController;
use App\Http\Controllers\Api\v1\PackingMaterialController;
use App\Http\Controllers\Api\v1\PermissionController;
use App\Http\Controllers\Api\v1\ProcessController;
use App\Http\Controllers\Api\v1\ProcessLogController;
use App\Http\Controllers\Api\v1\ProductionPlanController;
use App\Http\Controllers\Api\v1\ProductionReceiptController;
use App\Http\Controllers\Api\v1\PurchaseEnquiryController;
use App\Http\Controllers\Api\v1\PurchaseEnquiryItemController;
use App\Http\Controllers\Api\v1\PurchaseOrderController;
use App\Http\Controllers\Api\v1\PurchaseOrderItemController;
use App\Http\Controllers\Api\v1\PurchaseInvoiceController;
use App\Http\Controllers\Api\v1\PurchaseRequisitionController;
use App\Http\Controllers\Api\v1\PurchaseRequisitionItemController;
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
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::get('dashboard', [DashboardController::class, 'index']);
        Route::get('company-info', [CompanyInfoController::class, 'show']);
        Route::post('company-info', [CompanyInfoController::class, 'update']);

        // Shop-floor tags — 90x56mm printable labels, one route per kind.
        Route::get('tags/grn-items/{grnItem}/pdf', [TagPrintController::class, 'grnBatch'])->name('pdf.tags.grn-batch');
        Route::get('tags/job-cards/{jobCard}/travel-pdf', [TagPrintController::class, 'jobCardTravel'])->name('pdf.tags.job-card-travel');
        Route::get('tags/movements/{movement}/pdf', [TagPrintController::class, 'jobCardMovement'])->name('pdf.tags.job-card-movement');
        Route::get('tags/process-logs/{processLog}/pdf', [TagPrintController::class, 'processLog'])->name('pdf.tags.process-log');
        Route::get('tags/rejections/{rejection}/pdf', [TagPrintController::class, 'rejection'])->name('pdf.tags.rejection');
        Route::get('tags/material-issues/{materialIssue}/pdf', [TagPrintController::class, 'materialIssue'])->name('pdf.tags.material-issue');
        Route::get('tags/outsource-items/{challanItem}/pdf', [TagPrintController::class, 'outsourceItem'])->name('pdf.tags.outsource-item');
        Route::get('tags/production-receipts/{productionReceipt}/pdf', [TagPrintController::class, 'fgStock'])->name('pdf.tags.fg-stock');
        Route::get('tags/inspection-reports/{inspectionReport}/pdf', [TagPrintController::class, 'inspectionResult'])->name('pdf.tags.inspection-result');
        Route::get('tags/locations/{location}/pdf', [TagPrintController::class, 'locationBin'])->name('pdf.tags.location-bin');
        Route::get('reports/stock-ledger', [StockLedgerReportController::class, 'index']);
        Route::get('reports/stock-ledger/export', [StockLedgerReportController::class, 'export']);
        Route::get('reports/job-card-status', [JobCardStatusReportController::class, 'index']);
        Route::get('reports/stock-valuation', [StockValuationReportController::class, 'index']);
        Route::get('reports/reorder', [ReorderReportController::class, 'index']);
        Route::get('reports/stock-transfer', [StockTransferReportController::class, 'index']);
        Route::get('reports/opening-vs-current', [OpeningVsCurrentStockReportController::class, 'index']);
        Route::get('reports/sales-register', [SalesRegisterReportController::class, 'index']);
        Route::get('reports/order-fulfillment', [OrderFulfillmentReportController::class, 'index']);
        Route::get('reports/customer-sales-summary', [CustomerSalesSummaryReportController::class, 'index']);
        Route::get('reports/sales-funnel', [SalesFunnelReportController::class, 'index']);
        Route::get('reports/production-output', [ProductionOutputReportController::class, 'index']);
        Route::get('reports/rejections', [RejectionReportController::class, 'index']);
        Route::get('reports/outsource-challans', [OutsourceChallanReportController::class, 'index']);
        Route::get('reports/grn-register', [GrnRegisterReportController::class, 'index']);
        Route::get('reports/supplier-performance', [SupplierPerformanceReportController::class, 'index']);
        Route::get('reports/po-status', [PurchaseOrderStatusReportController::class, 'index']);
        Route::get('reports/inspection-summary', [InspectionSummaryReportController::class, 'index']);
        Route::get('reports/customer-complaints', [CustomerComplaintsReportController::class, 'index']);
        Route::get('reports/audit-log', [AuditLogReportController::class, 'index']);
        Route::apiResource('employees', EmployeeController::class);
        Route::post('employees/{employee}/menus/permissions',
            [EmployeeController::class, 'grantMenuPermissionsBulk']);
        Route::get('employees/{employee}/menus',
            [EmployeeController::class, 'menus']);
        Route::get('employees/{employee}/menus/{menu}/permissions',
            [EmployeeController::class, 'getMenuPermissions']);
        Route::post('employees/{employee}/menus/{menu}/permissions',
            [EmployeeController::class, 'grantMenuPermissions']);
        Route::apiResource('departments', DepartmentController::class);
        Route::apiResource('designations', DesignationController::class);
        Route::apiResource('shifts', ShiftController::class);

        Route::get('attendance/monthly-report', [AttendanceController::class, 'monthlyReport']);
        Route::post('attendance/bulk', [AttendanceController::class, 'bulkStore']);
        Route::apiResource('attendance', AttendanceController::class)->except(['create', 'edit']);
        Route::get('menus/sidebar', [MenuController::class, 'sidebar']);
        Route::get('menus/tree', [MenuController::class, 'tree']);
        Route::apiResource('menus', MenuController::class);
        Route::post('roles/{role}/permissions', [RoleController::class, 'syncPermissions']);
        Route::apiResource('roles', RoleController::class);
        Route::apiResource('permissions', PermissionController::class)->only(['index', 'store', 'destroy']);

        // Party master role routes (use shared service/repository)
        Route::apiResource('customers', CustomerController::class);
        Route::apiResource('suppliers', SupplierController::class);
        Route::apiResource('vendors', VendorController::class);

        // Item master types (fixed lookup: FG, RM, Consumables, Machine, Gauge & Instrument, Packing Material)
        Route::get('item-types', [ItemTypeController::class, 'index']);
        Route::get('item-types/{itemType}', [ItemTypeController::class, 'show']);

        // UOM master (fixed lookup: Nos, Kg, Meter, Box, etc.)
        Route::get('uom-master', [UomController::class, 'index']);
        Route::get('uom-master/{uom}', [UomController::class, 'show']);

        // Item categories (self-referencing hierarchy; a category can only hold sub-categories while it is not final)
        Route::get('item-categories/tree', [ItemCategoryController::class, 'tree']);
        Route::apiResource('item-categories', ItemCategoryController::class)
            ->parameters(['item-categories' => 'itemCategory']);

        // HSN codes (tax master: IGST/CGST/SGST/CESS percentages per HSN code)
        Route::apiResource('hsn-codes', HsnCodeController::class)
            ->parameters(['hsn-codes' => 'hsnCode']);

        // Material grades (material master: grade/type/standard/specification)
        Route::apiResource('material-grades', MaterialGradeController::class)
            ->parameters(['material-grades' => 'materialGrade']);

        // Fixtures master (production tooling)
        Route::apiResource('fixtures', FixtureController::class);

        // Dies/Blocks master (production tooling)
        Route::apiResource('dies-blocks', DieBlockController::class)
            ->parameters(['dies-blocks' => 'dieBlock']);

        // Labour Cost Per Kg (production costing)
        Route::apiResource('labour-cost-per-kg', LabourCostController::class)
            ->parameters(['labour-cost-per-kg' => 'labourCost']);

        // Item Costing / Pattern Costing (production costing)
        Route::apiResource('item-costings', ItemCostingController::class)
            ->parameters(['item-costings' => 'itemCosting']);
        Route::delete('item-costings/{itemCosting}/items/{item}', [ItemCostingController::class, 'destroyItem']);

        // Furnace Log Sheet (production)
        Route::get('furnace-logs/heat-count', [FurnaceLogController::class, 'heatCount']);
        Route::get('furnace-logs/pouring-status', [FurnaceLogController::class, 'pouringStatus']);
        Route::get('furnace-logs/heats/pdf', [FurnaceLogController::class, 'heatsPdf']);
        Route::apiResource('furnace-logs', FurnaceLogController::class)
            ->parameters(['furnace-logs' => 'furnaceLog']);
        Route::delete('furnace-logs/{furnaceLog}/items/{item}', [FurnaceLogController::class, 'destroyItem']);
        Route::get('furnace-logs/{furnaceLog}/pdf', [FurnaceLogController::class, 'pdf']);

        // Combined item picker across types in one call (?types=fg,rm,consumable&search=...)
        Route::get('items', [ItemController::class, 'index']);

        // Item master (each item type has its own independent CRUD API, shared table/service)
        Route::apiResource('finished-goods', FinishedGoodController::class);
        Route::apiResource('raw-materials', RawMaterialController::class);
        Route::apiResource('consumables', ConsumableController::class);
        Route::apiResource('machines', MachineController::class);
        Route::apiResource('gauge-instruments', GaugeInstrumentController::class);
        Route::apiResource('packing-materials', PackingMaterialController::class);

        // Process master (shop-floor operation vocabulary shared by all items' routes)
        Route::apiResource('processes', ProcessController::class);

        // Item process routes (ordered op sequence per item; defining a new route
        // deactivates the previous active one rather than editing it in place)
        Route::get('items/{item}/process-route', [ItemProcessRouteController::class, 'show']);
        Route::post('items/{item}/process-route', [ItemProcessRouteController::class, 'store']);
        Route::delete('items/{item}/process-route', [ItemProcessRouteController::class, 'destroy']);

        // Item BOM (components consumed per unit of an item; self-reference and
        // circular component chains are rejected at save time)
        Route::get('items/{item}/bom', [ItemBomController::class, 'index']);
        Route::post('items/{item}/bom', [ItemBomController::class, 'store']);
        Route::put('item-bom/{itemBom}', [ItemBomController::class, 'update']);
        Route::delete('item-bom/{itemBom}', [ItemBomController::class, 'destroy']);

        // Inspection parameters (control-plan master: per item+process, the product/process
        // characteristics to check, their spec/tolerance, gauge, sampling frequency, and
        // reaction plan — inspection_readings reference these by parameter_id)
        Route::get('items/{item}/inspection-parameters', [InspectionParameterController::class, 'index']);
        Route::post('items/{item}/inspection-parameters', [InspectionParameterController::class, 'store']);
        Route::put('inspection-parameters/{inspectionParameter}', [InspectionParameterController::class, 'update']);
        Route::delete('inspection-parameters/{inspectionParameter}', [InspectionParameterController::class, 'destroy']);

        // Job cards (route card execution; the process route is snapshotted from the
        // item's active item-process-route at creation time, or overridden via a
        // "route" array in the payload for rework/sample builds; editable only in draft)
        Route::apiResource('job-cards', JobCardController::class);
        Route::get('job-cards/{jobCard}/route-pdf', [JobCardController::class, 'routePdf']);
        Route::get('job-cards/export/excel', [JobCardController::class, 'exportExcel']);
        Route::get('job-cards/export/pdf', [JobCardController::class, 'exportPdf']);

        // Materials: BOM requirements are read-only (created lazily by the first material issue)
        Route::get('job-cards/{jobCard}/bom-requirements', [JobCardBomRequirementController::class, 'index']);
        Route::get('job-cards/{jobCard}/bom-requirements/material-summary', [JobCardBomRequirementController::class, 'materialSummary']);
        Route::get('job-cards/{jobCard}/material-issues', [MaterialIssueController::class, 'index']);
        Route::post('job-cards/{jobCard}/material-issues', [MaterialIssueController::class, 'store']);
        Route::delete('material-issues/{materialIssue}', [MaterialIssueController::class, 'destroy']);
        Route::get('job-cards/{jobCard}/material-returns', [MaterialReturnController::class, 'index']);
        Route::post('job-cards/{jobCard}/material-returns', [MaterialReturnController::class, 'store']);
        Route::delete('material-returns/{materialReturn}', [MaterialReturnController::class, 'destroy']);
        Route::get('job-cards/{jobCard}/qty-revisions', [JobCardQtyRevisionController::class, 'index']);
        Route::post('job-cards/{jobCard}/qty-revisions', [JobCardQtyRevisionController::class, 'store']);
        Route::delete('qty-revisions/{qtyRevision}', [JobCardQtyRevisionController::class, 'destroy']);

        // Shop-floor process logging (nested under job card for creation/listing; flat for
        // direct lookup). Logging against the first route step is blocked until at least
        // one material issue exists for the job card.
        Route::get('job-cards/{jobCard}/process-logs', [ProcessLogController::class, 'index']);
        Route::post('job-cards/{jobCard}/process-logs', [ProcessLogController::class, 'store']);
        Route::get('process-logs/{processLog}', [ProcessLogController::class, 'show']);
        Route::delete('process-logs/{processLog}', [ProcessLogController::class, 'destroy']);

        // Output: both tables are auto-created as a side effect of shop-floor logging (see
        // ProcessLogService) — rejected_qty>0 raises a rejection, and ok_qty>0 logged at the
        // job card's last route step auto-posts finished-goods stock (no QC hold, mirrors GRN)
        Route::get('job-cards/{jobCard}/rejections', [RejectionController::class, 'index']);
        Route::get('rejections/pending', [RejectionController::class, 'pending']);
        Route::get('rejections/pending-by-job-card', [RejectionController::class, 'pendingByJobCard']);
        Route::get('job-cards/{jobCard}/production-receipts', [ProductionReceiptController::class, 'index']);

        // Rejection Review: a rejection's rejected_qty can be split across multiple partial
        // reviews over time (pending_qty = rejected_qty - sum of reviewed_qty so far). Each
        // review records a decision — Reject/scrap (capturing whether the defect originated
        // inhouse on a machine or from an outsourced vendor's challan) or Rework (capturing
        // which route step, at or before this one, the qty goes back to) — then needs its own
        // approval. Approving a Rework review auto-creates a tagged JobCardMovement back to
        // that step (see RejectionReviewService::approve()); the redo is then logged against
        // it via inbound_rework_review_id on Process Log - Create.
        Route::get('rejections/{rejection}/reviews', [RejectionReviewController::class, 'index']);
        Route::post('rejections/{rejection}/reviews', [RejectionReviewController::class, 'store']);
        Route::post('rejection-reviews/{rejectionReview}/approve', [RejectionReviewController::class, 'approve']);

        // Rejection reason master (type: 1=Reject, 2=Rework) — a review's reason_id must
        // point at a reason whose type matches its own decision.
        Route::apiResource('rejection-reasons', RejectionReasonController::class);

        // Movements (pure logistics/paperwork tracking between processes — no stock effect;
        // job_cards.current_process_id is updated on move)
        Route::get('job-cards/{jobCard}/movements', [JobCardMovementController::class, 'index']);
        Route::get('job-cards/{jobCard}/process-summary', [JobCardMovementController::class, 'processSummary']);
        Route::post('job-cards/{jobCard}/movements', [JobCardMovementController::class, 'store']);
        Route::delete('movements/{movement}', [JobCardMovementController::class, 'destroy']);
        Route::post('movements/{movement}/accept', [JobCardAcceptanceController::class, 'store']);
        Route::delete('acceptances/{acceptance}', [JobCardAcceptanceController::class, 'destroy']);

        // Outsourced challans: a challan request asks for qty at a job-card/process to be sent
        // out; the store/purchase person bundles pending requests (possibly from several job
        // cards/processes) into one challan (one number/date/vendor). Receiving back from the
        // vendor is just a normal process log with performed_by_type=OUTSOURCED referencing the
        // dispatched item, so no stock effect happens here either.
        Route::get('job-cards/{jobCard}/challan-requests', [JobCardChallanRequestController::class, 'index']);
        Route::post('job-cards/{jobCard}/challan-requests', [JobCardChallanRequestController::class, 'store']);
        Route::delete('challan-requests/{challanRequest}', [JobCardChallanRequestController::class, 'destroy']);
        Route::get('challan-requests/pending', [JobCardChallanRequestController::class, 'pending']);
        Route::get('job-cards/{jobCard}/challans', [JobCardChallanController::class, 'index']);
        Route::get('challans', [JobCardChallanController::class, 'allChallans']);
        Route::get('challans/counts', [JobCardChallanController::class, 'counts']);
        Route::post('challans', [JobCardChallanController::class, 'store']);
        Route::delete('challans/{challan}', [JobCardChallanController::class, 'destroy']);
        Route::patch('challans/{challan}/received', [JobCardChallanController::class, 'markReceived']);
        Route::patch('challans/{challan}/unreceived', [JobCardChallanController::class, 'unmarkReceived']);
        Route::patch('challans/{challan}/close', [JobCardChallanController::class, 'close']);
        Route::get('challans/{challan}/pdf', [JobCardChallanController::class, 'pdf']);

        // Quality: inspection_reports covers IPR (in-process), FIR (final) and IIR (incoming,
        // via GRN) — one table/lifecycle distinguished by report_type, since all three are the
        // same shape (report + readings, draft->submitted->approved). Each reading references
        // an inspection_parameters row by parameter_id, snapshotting its tolerance at creation
        // time and auto-computing pass/fail from measured_value — never blocks Phase 4's
        // automatic production-receipt stock post, purely a quality record)
        Route::get('job-cards/{jobCard}/inspection-reports', [InspectionReportController::class, 'index']);
        Route::post('job-cards/{jobCard}/inspection-reports', [InspectionReportController::class, 'store']);
        // In-progress job cards flattened one row per route process, scoped to a
        // single report_type (IPR/FIR) — backs the quality worklist pages so the
        // frontend doesn't have to pull every job card's full route/item list and
        // filter client-side against inspection_parameters itself.
        Route::get('reports/inspection-worklist', [InspectionReportController::class, 'worklist']);
        // Incoming Inspection Reports (IIR) share the same inspection_reports table/lifecycle
        // as IPR/FIR, distinguished by report_type; job_card_id/process_id are null on these.
        Route::get('grn-items/{grnItem}/iir-reports', [InspectionReportController::class, 'indexForGrnItem']);
        Route::post('grn-items/{grnItem}/iir-reports', [InspectionReportController::class, 'storeIncoming']);
        Route::get('inspection-reports/{inspectionReport}', [InspectionReportController::class, 'show']);
        Route::get('inspection-reports/{inspectionReport}/pdf', [InspectionReportController::class, 'pdf']);
        Route::post('inspection-reports/{inspectionReport}/approve', [InspectionReportController::class, 'approve']);
        Route::get('inspection-reports/{inspectionReport}/readings', [InspectionReadingController::class, 'index']);
        Route::post('inspection-reports/{inspectionReport}/readings', [InspectionReadingController::class, 'store']);
        // The parameter list a report's fill-in form should offer: same item_id as the report
        // (+ same process_id too, for IPR/FIR), filtered to inspection_parameters whose
        // control_method tags it for this report's type (IIR/IPR/FIR) — so an IIR form only
        // shows parameters authored for incoming inspection, etc.
        Route::get('inspection-reports/{inspectionReport}/fillable-parameters', [InspectionReportController::class, 'fillableParameters']);

        // Cutting (raw-material issue/return dedicated to a cutting workflow, kept fully
        // separate from the general Materials module by design — issues stock at creation,
        // returns offcut/scrap + unused material at completion, both via StockService)
        Route::get('job-cards/{jobCard}/cutting-jobs', [CuttingJobController::class, 'index']);
        Route::post('job-cards/{jobCard}/cutting-jobs', [CuttingJobController::class, 'store']);
        Route::delete('cutting-jobs/{cuttingJob}', [CuttingJobController::class, 'destroy']);
        Route::post('cutting-jobs/{cuttingJob}/complete', [CuttingJobController::class, 'complete']);
        Route::post('cutting-jobs/{cuttingJob}/uncomplete', [CuttingJobController::class, 'uncomplete']);
        Route::get('cutting-jobs/{cuttingJob}/logs', [CuttingLogController::class, 'index']);
        Route::post('cutting-jobs/{cuttingJob}/logs', [CuttingLogController::class, 'store']);
        Route::delete('cutting-logs/{log}', [CuttingLogController::class, 'destroy']);

        // Production plans (scheduling layer above job cards; sales_order_line_id is a
        // nullable placeholder — no Sales Order module exists yet. Content fields are only
        // editable while draft; status only moves forward draft->planned->in_progress->completed)
        Route::apiResource('production-plans', ProductionPlanController::class);
        Route::patch('production-plans/{productionPlan}/status', [ProductionPlanController::class, 'updateStatus']);

        // Machine plans (per-job-card machine scheduling per process step; status only
        // moves forward queued->running->done)
        Route::get('job-cards/{jobCard}/machine-plans', [MachinePlanController::class, 'index']);
        Route::post('job-cards/{jobCard}/machine-plans', [MachinePlanController::class, 'store']);
        Route::patch('machine-plans/{machinePlan}/status', [MachinePlanController::class, 'updateStatus']);

        // Maintenance schedules (PM plan per machine; each nested checklist item tracks
        // its own frequency/next_due_at independently of its siblings)
        Route::apiResource('maintenance-schedules', MaintenanceScheduleController::class);

        Route::get('maintenance-checklist-items/due', [MaintenanceChecklistItemController::class, 'due']);
        Route::post('maintenance-checklist-items/{maintenanceChecklistItem}/complete', [MaintenanceChecklistItemController::class, 'complete']);
        Route::put('maintenance-checklist-items/{maintenanceChecklistItem}', [MaintenanceChecklistItemController::class, 'update']);
        Route::delete('maintenance-checklist-items/{maintenanceChecklistItem}', [MaintenanceChecklistItemController::class, 'destroy']);

        // Maintenance logs (preventive completions + breakdowns; breakdowns move
        // open->in_progress->completed->approved)
        Route::post('maintenance-logs/{maintenanceLog}/start', [MaintenanceLogController::class, 'start']);
        Route::post('maintenance-logs/{maintenanceLog}/complete', [MaintenanceLogController::class, 'complete']);
        Route::post('maintenance-logs/{maintenanceLog}/approve', [MaintenanceLogController::class, 'approve']);
        Route::apiResource('maintenance-logs', MaintenanceLogController::class);

        // Purchase requisitions (internal department request for material; Draft -> Submitted -> Approved/Rejected -> Converted -> Closed)
        Route::get('purchase-requisitions/counts', [PurchaseRequisitionController::class, 'counts']);
        Route::apiResource('purchase-requisitions', PurchaseRequisitionController::class);
        Route::post('purchase-requisitions/{purchaseRequisition}/approve', [PurchaseRequisitionController::class, 'approve']);
        Route::post('purchase-requisitions/{purchaseRequisition}/reject', [PurchaseRequisitionController::class, 'reject']);
        Route::post('purchase-requisitions/{purchaseRequisition}/close', [PurchaseRequisitionController::class, 'close']);
        Route::post('purchase-requisitions/{purchaseRequisition}/cancel', [PurchaseRequisitionController::class, 'cancel']);
        Route::get('purchase-requisitions/{purchaseRequisition}/pdf', [PurchaseRequisitionController::class, 'pdf']);

        // Stock requisitions (general, non-production department request for stock; Draft -> Submitted -> Approved/Rejected -> Issued -> Closed)
        Route::apiResource('stock-requisitions', StockRequisitionController::class);
        Route::post('stock-requisitions/{stockRequisition}/approve', [StockRequisitionController::class, 'approve']);
        Route::post('stock-requisitions/{stockRequisition}/reject', [StockRequisitionController::class, 'reject']);
        Route::post('stock-requisitions/{stockRequisition}/close', [StockRequisitionController::class, 'close']);
        Route::post('stock-requisitions/{stockRequisition}/cancel', [StockRequisitionController::class, 'cancel']);
        Route::get('stock-requisitions/{stockRequisition}/issues', [StockIssueController::class, 'index']);
        Route::post('stock-requisitions/{stockRequisition}/issues', [StockIssueController::class, 'store']);

        // Direct stock issue (no requisition — store issues straight to a recipient) + all-issues listing
        Route::get('stock-issues', [StockIssueController::class, 'all']);
        Route::post('stock-issues', [StockIssueController::class, 'storeDirect']);

        // Stock adjustments (physical count reconciliation / damage write-off; saves
        // directly as PENDING_APPROVAL, editable/deletable until Approved posts the
        // variance as stock movements — Approved is final, no cancel step)
        Route::apiResource('stock-adjustments', StockAdjustmentController::class)
            ->only(['index', 'show', 'store', 'update', 'destroy']);
        Route::post('stock-adjustments/{stockAdjustment}/approve', [StockAdjustmentController::class, 'approve']);

        // Opening stock (initial/ad-hoc stock load; posts directly, no draft/approval step —
        // delete reverses the stock movement it posted)
        Route::apiResource('opening-stocks', OpeningStockController::class)
            ->only(['index', 'show', 'store', 'destroy']);

        // Stock transfer (single-step move between two of the company's own locations;
        // posts both OUT and IN atomically, no draft/approval/in-transit step —
        // delete reverses both legs)
        Route::apiResource('stock-transfers', StockTransferController::class)
            ->only(['index', 'show', 'store', 'destroy']);

        // Purchase enquiries (request prices/terms from suppliers before ordering; optional step before a PO)
        Route::apiResource('purchase-enquiries', PurchaseEnquiryController::class);
        Route::post('purchase-enquiries/from-requisitions', [PurchaseEnquiryController::class, 'fromRequisitions']);
        Route::post('purchase-enquiries/{purchaseEnquiry}/cancel', [PurchaseEnquiryController::class, 'cancel']);
        Route::get('purchase-enquiries/{purchaseEnquiry}/quotation-comparison', [PurchaseEnquiryController::class, 'quotationComparison']);
        Route::post('purchase-enquiries/{purchaseEnquiry}/select-supplier', [PurchaseEnquiryController::class, 'selectSupplier']);
        Route::post('purchase-enquiries/{purchaseEnquiry}/create-purchase-order', [PurchaseEnquiryController::class, 'createPurchaseOrder']);
        Route::get('purchase-enquiries/{purchaseEnquiry}/pdf', [PurchaseEnquiryController::class, 'pdf']);

        // Purchase enquiry items, item-wise flat listing across every enquiry (filters: item_id, purchase_enquiry_id, status, priority, from_date, to_date)
        Route::get('purchase-enquiry-items/counts', [PurchaseEnquiryItemController::class, 'counts']);
        Route::get('purchase-enquiry-items', [PurchaseEnquiryItemController::class, 'index']);

        // Supplier quotations (recorded against a purchase enquiry + supplier pair)
        Route::post('purchase-enquiries/{purchaseEnquiry}/quotations', [SupplierQuotationController::class, 'store']);
        Route::get('purchase-enquiries/{purchaseEnquiry}/quotations', [SupplierQuotationController::class, 'index']);
        Route::get('quotations/{quotation}', [SupplierQuotationController::class, 'show']);
        Route::put('quotations/{quotation}', [SupplierQuotationController::class, 'update']);

        // Purchase orders (direct creation supported; creation from an enquiry goes through PurchaseEnquiryController::createPurchaseOrder)
        Route::apiResource('purchase-orders', PurchaseOrderController::class);
        Route::post('purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve']);
        Route::get('purchase-orders/{purchaseOrder}/pdf', [PurchaseOrderController::class, 'pdf']);

        // Purchase order items, item-wise flat listing across every PO (filters: item_id, purchase_order_id, supplier_id, status, from_date, to_date)
        Route::get('purchase-order-items', [PurchaseOrderItemController::class, 'index']);
        Route::get('purchase-requisition-items', [PurchaseRequisitionItemController::class, 'index']);

        // Sales enquiries (customer enquires for a product; Open -> Quoted -> Closed)
        Route::apiResource('sales-enquiries', SalesEnquiryController::class);
        Route::post('sales-enquiries/{salesEnquiry}/close', [SalesEnquiryController::class, 'close']);

        // Sales enquiry items, item-wise flat listing across every enquiry (filters: item_id, sales_enquiry_id, party_id, status, feasible_status, from_date, to_date)
        Route::get('sales-enquiry-items', [SalesEnquiryItemController::class, 'index']);

        // Sales quotations (priced response to an enquiry, or created standalone)
        Route::apiResource('sales-quotations', SalesQuotationController::class);
        Route::post('sales-quotations/from-enquiry/{salesEnquiry}', [SalesQuotationController::class, 'fromEnquiry']);
        Route::post('sales-quotations/{salesQuotation}/accept', [SalesQuotationController::class, 'accept']);
        Route::post('sales-quotations/{salesQuotation}/reject', [SalesQuotationController::class, 'reject']);
        Route::post('sales-quotations/{salesQuotation}/revise', [SalesQuotationController::class, 'revise']);
        Route::get('sales-quotations/{salesQuotation}/pdf', [SalesQuotationController::class, 'pdf']);

        // Sales orders (accepted quotation becomes a confirmed order; approval gate before dispatch)
        Route::apiResource('sales-orders', SalesOrderController::class);
        Route::post('sales-orders/from-quotation/{salesQuotation}', [SalesOrderController::class, 'fromQuotation']);
        Route::post('sales-orders/{salesOrder}/approve', [SalesOrderController::class, 'approve']);
        Route::post('sales-orders/{salesOrder}/cancel', [SalesOrderController::class, 'cancel']);
        Route::get('sales-orders/{salesOrder}/pdf', [SalesOrderController::class, 'pdf']);

        // Sales order items, item-wise flat listing across every SO (filters: item_id, sales_order_id, party_id, status, from_date, to_date)
        Route::get('sales-order-items', [SalesOrderItemController::class, 'index']);
        Route::get('sales-order-items/production-status', [SalesOrderProductionStatusController::class, 'index']);

        // Delivery challans (dispatch against one or more confirmed sales orders, partial shipments allowed, or a direct/ad-hoc dispatch)
        Route::apiResource('delivery-challans', DeliveryChallanController::class)->only(['index', 'show']);
        Route::post('delivery-challans', [DeliveryChallanController::class, 'store']);
        Route::get('sales-orders/{salesOrder}/delivery-challans', [DeliveryChallanController::class, 'byOrder']);
        Route::post('delivery-challans/{deliveryChallan}/cancel', [DeliveryChallanController::class, 'cancel']);
        Route::get('delivery-challans/{deliveryChallan}/pdf', [DeliveryChallanController::class, 'pdf']);

        // Delivery challan items, item-wise flat listing across every challan (filters: item_id, delivery_challan_id, party_id, status, from_date, to_date)
        Route::get('delivery-challan-items', [DeliveryChallanItemController::class, 'index']);

        // Customer price list: price history per customer + item (filters: item_id, party_id, from_date, to_date). A record only.
        Route::apiResource('customer-item-prices', CustomerItemPriceController::class)
            ->parameters(['customer-item-prices' => 'customerItemPrice']);

        // Sales invoices (bill against one or more delivery-challan lines, possibly across challans, or a direct invoice with its own stock-out)
        Route::apiResource('sales-invoices', SalesInvoiceController::class);
        Route::post('sales-invoices/from-challan', [SalesInvoiceController::class, 'fromChallan']);
        Route::post('sales-invoices/{salesInvoice}/post', [SalesInvoiceController::class, 'post']);
        Route::post('sales-invoices/{salesInvoice}/cancel', [SalesInvoiceController::class, 'cancel']);
        Route::get('sales-invoices/{salesInvoice}/pdf', [SalesInvoiceController::class, 'pdf']);

        // Sales invoice items, item-wise flat listing across every invoice (filters: item_id, sales_invoice_id, party_id, status, from_date, to_date)
        Route::get('sales-invoice-items', [SalesInvoiceItemController::class, 'index']);

        // Customer complaints: a returned item (product_returned=true) auto-credits stock via
        // StockService::stockIn() (tagged StockMovement::TYPE_CUSTOMER_RETURN) in the same
        // transaction as the complaint save. status: 0=Open,1=In Review,2=Resolved,3=Closed —
        // filing a resolution moves it to Resolved; close() only allowed from there, which is
        // how "no closing without a resolution" is enforced without extra bookkeeping.
        Route::apiResource('customer-complaints', CustomerComplaintController::class);
        Route::post('customer-complaints/{customerComplaint}/start-review', [CustomerComplaintController::class, 'startReview']);
        Route::post('customer-complaints/{customerComplaint}/close', [CustomerComplaintController::class, 'close']);
        Route::get('customer-complaints/{customerComplaint}/resolutions', [ComplaintResolutionController::class, 'index']);
        Route::post('customer-complaints/{customerComplaint}/resolutions', [ComplaintResolutionController::class, 'store']);

        // Location master (self-referencing hierarchy; a top-level row (no parent) acts as a warehouse; location_type>0 is system-generated and locked from edit/deactivate via API)
        Route::get('locations/{location}/tree', [LocationController::class, 'tree']);
        Route::patch('locations/{location}/deactivate', [LocationController::class, 'deactivate']);
        Route::apiResource('locations', LocationController::class);

        // GRN (Goods Receipt Note) + centralized stock balance lookup
        Route::apiResource('grn', GrnController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
        Route::get('grn/{grn}/pdf', [GrnController::class, 'pdf']);

        // GRN items, item-wise flat listing across every GRN (filters: item_id, grn_id, supplier_id, line_status, from_date, to_date)
        Route::get('grn-items', [GrnItemController::class, 'index']);
        Route::patch('grn-items/{grnItem}/qc', [GrnController::class, 'saveQc']);
        Route::patch('grn-items/{grnItem}/rate', [GrnController::class, 'updateItemRate']);
        Route::apiResource('grn-items.test-reports', GrnTestReportController::class)
            ->only(['index', 'store']);
        Route::apiResource('test-reports', GrnTestReportController::class)
            ->parameters(['test-reports' => 'testReport'])
            ->only(['show', 'update', 'destroy']);
        Route::post('test-reports/{testReport}/approve', [GrnTestReportController::class, 'approve']);

        // Purchase Invoice (vendor AP bill) - direct or billed against QC-accepted GRN lines
        Route::apiResource('purchase-invoices', PurchaseInvoiceController::class);
        Route::post('purchase-invoices/from-grn', [PurchaseInvoiceController::class, 'fromGrn']);
        Route::post('purchase-invoices/{purchaseInvoice}/post', [PurchaseInvoiceController::class, 'post']);
        Route::post('purchase-invoices/{purchaseInvoice}/cancel', [PurchaseInvoiceController::class, 'cancel']);
        Route::get('purchase-invoices/{purchaseInvoice}/pdf', [PurchaseInvoiceController::class, 'pdf']);

        Route::apiResource('terms-conditions', TermsConditionController::class);
        Route::post('grn/{grn}/cancel', [GrnController::class, 'cancel']);
        Route::get('stock/balance', [StockController::class, 'balance']);
        Route::post('stock/balances', [StockController::class, 'balances']);
        Route::post('stock/balances/batch', [StockController::class, 'balancesBatch']);
        Route::get('stock/ledger', [StockController::class, 'ledger']);
        Route::get('stock/reorder-alerts', [StockController::class, 'reorderAlerts']);
    });
});

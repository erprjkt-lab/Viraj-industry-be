# Customer Complaints — Flow

A complaint is logged against a customer, optionally with the defective goods
being returned (which auto-credits stock in the same request), then investigated
and closed only once a resolution is on record.

## Status lifecycle

```mermaid
stateDiagram-v2
    [*] --> Open: Complaint created
    Open --> InReview: start-review
    Open --> Resolved: file a resolution
    InReview --> Resolved: file a resolution
    Resolved --> Closed: close
    Closed --> [*]
```

`close` only works from **Resolved** — since Resolved is only reachable by filing
at least one `complaint_resolutions` row, this alone enforces "no closing without
a recorded root cause," with no extra bookkeeping needed.

## End-to-end flow

```mermaid
flowchart TD
    A[Customer complaint logged<br/>party + item + description] --> B{product_returned?}
    B -- No --> C[Complaint saved, status Open<br/>no stock effect]
    B -- Yes --> D[Same request: StockService.stockIn<br/>tagged TYPE_CUSTOMER_RETURN]
    D --> E[stock_movement_id stamped<br/>on the complaint, status Open]
    C --> F[Quality/CS files a resolution<br/>8D root cause + action taken]
    E --> F
    F --> G[Complaint auto-moves<br/>to Resolved]
    G --> H[close: Resolved to Closed]
```

## Worked example

1. **Complaint logged.** Customer "Acme Fabricators" reports 4 units of Bracket-XYZ
   arrived with wrong dimensions, invoice `SI-2026-0042`.
   ```
   POST /api/v1/customer-complaints
   { "complaint_date": "2026-09-29", "party_id": 51, "sales_invoice_id": 42,
     "item_id": 9, "complaint_description": "Wrong dimension on the full lot.",
     "product_returned": true, "return_location_id": 3,
     "batch_no": "B-2026-914", "returned_qty": 4, "defect_image": <file> }
   ```
   Response: `complaint_number: "CC/26/007"`, `status: 0` (Open), and —
   because `product_returned=true` — `stock_movement_id: 881` is already set.
   4 units of item 9 are now sitting in location 3's balance, tagged
   `StockMovement::TYPE_CUSTOMER_RETURN`, all from this one request.
2. **Quality investigates.** `POST /customer-complaints/7/start-review` →
   `status: 1` (In Review).
3. **Resolution filed.**
   ```
   POST /api/v1/customer-complaints/7/resolutions
   { "report_number": "8D-2026-014",
     "action_taken": "Re-calibrated the CNC fixture; 100% re-inspected the batch.",
     "customer_feedback_reference": "Acme confirmed replacements are within spec.",
     "report_document": <8D PDF> }
   ```
   The complaint automatically moves to `status: 2` (Resolved) — no separate
   "mark resolved" call needed.
4. **Closed.** `POST /customer-complaints/7/close` → `status: 3` (Closed). Trying
   this *before* step 3 would 422 with "A complaint can only be closed once it
   has a recorded resolution."

## Why stock credit doesn't go through GRN

The obvious instinct is "returned goods = a receipt, just like GRN." But GRN is
purpose-built for purchase inbound: it requires an active **supplier**-role party
and, for Raw Material items, an approved Incoming Inspection Report before stock
posts. Neither applies to a customer sending back a *finished* good they bought.
Bolting a "customer return" exception onto GRN's supplier/IIR checks would add
risky branching to a working, tested Purchase module for no real benefit.

Instead, `CustomerComplaintService::createComplaint()` calls
`StockService::stockIn()` directly — the same call GRN's own QC-accept step,
Stock Adjustment, and Production receipts all make under the hood — tagged with
a new `StockMovement::TYPE_CUSTOMER_RETURN`. If it throws, the whole transaction
(complaint row included) rolls back, so the complaint is never saved without its
promised stock effect actually happening.

## Endpoint reference

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/v1/customer-complaints` | List (filters: `status`, `party_id`) |
| POST | `/api/v1/customer-complaints` | Create (multipart if `defect_image` attached) |
| GET | `/api/v1/customer-complaints/{id}` | Show |
| PUT/PATCH | `/api/v1/customer-complaints/{id}` | Update (blocked once Closed) |
| POST | `/api/v1/customer-complaints/{id}/start-review` | Open → In Review |
| POST | `/api/v1/customer-complaints/{id}/close` | Resolved → Closed |
| GET | `/api/v1/customer-complaints/{id}/resolutions` | List resolutions |
| POST | `/api/v1/customer-complaints/{id}/resolutions` | File a resolution (multipart if `report_document` attached) → auto-sets Resolved |

## Key files

| File | Role |
| --- | --- |
| `app/Models/CustomerComplaint.php`, `ComplaintResolution.php` | Models + status constants |
| `app/Services/CustomerComplaintService.php` | Create (file upload + atomic stock credit), status transitions |
| `app/Services/ComplaintResolutionService.php` | Resolution creation, auto-resolves the complaint |
| `app/Http/Controllers/Api/v1/CustomerComplaintController.php`, `ComplaintResolutionController.php` | Controllers |
| `postman/CustomerComplaints.postman_collection.json` | End-to-end Postman coverage incl. guard rules |
| `tests/Feature/CustomerComplaintApiTest.php` | Feature tests |

# Rejection Review & Rework Execution Flow

Covers the full lifecycle of a production rejection: how it's raised, how it's reviewed
(Reject/Scrap or Rework), how a Rework decision actually moves material, and how to
tell rework vs regular production apart in reports.

## 1. How a Rejection is raised

A `Rejection` row is never created directly by a client — it's a side effect of logging
a Process Log with `rejected_qty > 0`.

```
POST /api/v1/job-cards/{jobCard}/process-logs
{ "process_id": 12, "performed_by_type": 1, "processor_employee_id": 1,
  "operator_id": 1, "shift_id": 1, "ok_qty": 8, "rejected_qty": 2 }
```

`ProcessLogService::createLog()` (`app/Services/ProcessLogService.php`) inserts a
`Rejection` (table `rejections`) with `job_card_id`, `process_id`, `process_log_id`,
`rejected_qty`, and `review_status = Rejection::STATUS_PENDING`.

## 2. Finding rejections to review

| Endpoint | Purpose |
| --- | --- |
| `GET /api/v1/job-cards/{jobCard}/rejections` | Rejections for one job card |
| `GET /api/v1/rejections/pending` | Global queue — every rejection across every job card with `pending_qty > 0`. This is what a review screen starts from. |

`RejectionResource` exposes `pending_qty = rejected_qty - SUM(reviewed_qty across its reviews)`,
and `review_status` (`0 = Pending`, `1 = Reviewed` once `pending_qty` reaches 0).

A rejection's `rejected_qty` can be split across **multiple partial reviews** over
time — e.g. 5 rejected, reviewed as 3 Rework + 2 Reject in two separate calls.

## 3. Rejection Reasons (master table)

Every review must cite a reason from `rejection_reasons`, and the reason's `type`
must match the review's `decision` (enforced in `RejectionReviewService::resolveReason()`).

| Endpoint | Notes |
| --- | --- |
| `GET/POST/PUT/DELETE /api/v1/rejection-reasons` | Standard CRUD (`RejectionReasonController`) |
| `?type=1` / `?type=2` | Filter: `1 = Reject`, `2 = Rework` (`RejectionReason::TYPE_REJECT` / `TYPE_REWORK`) |

## 4. Creating a review

```
POST /api/v1/rejections/{rejection}/reviews
```

| Field | Required | Notes |
| --- | --- | --- |
| `reviewed_qty` | always | Must not exceed the rejection's current `pending_qty` |
| `decision` | always | `1 = Reject`, `2 = Rework` |
| `reason_id` | always | Must exist in `rejection_reasons` with matching `type` |
| `origin_type` | if `decision=1` | `1 = Inhouse`, `2 = Outsource` |
| `machine_id` | if Inhouse Reject | Must be an `ItemMaster` of `TYPE_MACHINE` |
| `challan_item_id` | if Outsource Reject | Optional — auto-derived from the rejection's own process log if that log was itself an outsourced receipt (`inbound_challan_item_id`) |
| `vendor_id` | — | Always derived server-side from the challan, never entered directly |
| `rework_process_id` | if `decision=2` | Must be on the job card's route, and its `sequence_no` must be ≤ the rejection's own process step — **current step or earlier only, never later** |
| `remark` | optional | Free text |

Logic lives in `RejectionReviewService::createReview()` (`app/Services/RejectionReviewService.php`).

## 5. Approving a review

```
POST /api/v1/rejection-reviews/{rejectionReview}/approve
```

- A review can only be approved once (`status` must be `STATUS_SUBMITTED`).
- **If `decision = Reject`**: approval just marks the review approved — nothing else happens (the qty is scrap/gone).
- **If `decision = Rework`**: approval auto-creates a `JobCardMovement`:

  | Field | Value |
  | --- | --- |
  | `from_process_id` | the rejection's own process |
  | `to_process_id` | the review's `rework_process_id` |
  | `moved_qty` | the review's `reviewed_qty` |
  | `rejection_review_id` | the review's id — this is the rework tag |

  This bypasses `JobCardMovementService::createMovement()`'s normal ok_qty balance
  check on purpose: reworked qty comes from `rejected_qty`, which that check never
  counts as available.

  Blocked if the job card is `COMPLETED`/`CLOSED` (mirrors every other
  movement-creating path).

## 6. Executing the rework (Reject vs Rework diverge here)

A Rework decision doesn't just get logged — the material physically moves and gets
reprocessed, reusing the **same screens as any normal internal transfer**:

```mermaid
flowchart LR
    A[Process Log:<br/>rejected_qty] --> B[Rejection<br/>created]
    B --> C[Review<br/>decision=Rework]
    C --> D[Approve →<br/>auto Movement]
    D --> E[Accept the<br/>movement]
    E --> F[Redo Process Log,<br/>tagged to the review]
    F --> G[ok → forward as<br/>normal WIP /<br/>rejected → new Rejection]
```

1. **Accept the movement** — `POST /api/v1/movements/{movement}/accept` with `accepted_qty`. No different from accepting any other movement.
2. **Log the redo** — `POST /api/v1/job-cards/{jobCard}/process-logs`, at `process_id = rework_process_id`, with `inbound_rework_review_id` set to the review's id (same idea as `inbound_challan_item_id` for outsourced receipts — it tells the system which pending rework this log is closing out).
3. **Optionally keep citing the same review at every step after the redo**, all the way to the last process — `inbound_rework_review_id` isn't restricted to the one redo log; any log at a step *at or after* `rework_process_id` (by route sequence) may include it, purely as an **entry-type classification tag**, not a second balance ledger. This is how a reworked batch's qty stays visibly separate from regular qty all the way through, without any new linking infrastructure — see §6a.

`ProcessLogService::assertReworkReviewIfProvided()` validates, with two distinct paths:
- **At the exact `rework_process_id` step (the real redo)**: review exists, `decision = Rework`, `status = Approved`, job card matches, and the incoming qty (`ok_qty + rejected_qty + bypassed_qty`) doesn't exceed the review's `reviewed_qty` minus whatever's already been logged against it (supports multiple partial redo logs against one review). This is the one balance-tracked point.
- **At any later step** (same job card, route sequence at or after the rework step): same existence/approval/job-card checks, but **no balance check against `reviewed_qty`** — the step's own ordinary ceiling (`assertQty()`) governs it instead, exactly like a regular log. Citing the review at a step *before* the rework point is rejected outright.

**Important fix baked in:** a redo log at the exact rework step **skips** the normal "can't exceed ordered_qty at this step" ceiling (`ProcessLogService::assertQty()`). That ceiling assumes every unit passes through a process exactly once; a rework redo is the *same* physical qty passing through *again*, so it's checked against the review's own balance instead. This skip applies **only** at the redo step itself — later steps citing the same review go through the ordinary ceiling like any other log.

### 6a. Entry-type summary (rework kept separate from regular)

`GET /api/v1/job-cards/{jobCard}/process-logs` now returns a `meta.entry_type_summary`
block alongside the usual pagination meta:
```json
"meta": {
    "current_page": 1, "per_page": 15, "total": 7, "last_page": 1,
    "entry_type_summary": { "regular": 25, "rework": 4 }
}
```
`regular` sums every log with `inbound_rework_review_id = null`; `rework` sums every
log citing one (redo step or later), across the **whole job card** — the same
`ok_qty + rejected_qty + bypassed_qty` shape `sumQtyForStep()` already uses, just
grouped by entry type instead of by process (`ProcessLogRepository::sumQtyByEntryType()`).

Note this is a **running total, not a per-step balance** — it doesn't track whether
a specific unit of reworked qty has "reached" a given later step yet, only how much
has been logged as rework-tagged so far anywhere on the job card. That's a
deliberate scope decision (see the end of §7) — full row-by-row lineage with
per-step balance tracking was explicitly ruled out in favor of this simpler
classification + running-total approach.

If the redo fails again, it raises a **brand-new** `Rejection` — the loop closes or continues exactly like any first-time rejection.

## 7. Telling rework apart from regular production (for reports)

The tag is set at the backward movement and the redo log, and **may optionally be
carried forward** by citing the same `inbound_rework_review_id` on later-step logs
too (§6a) — it's up to whoever's logging whether to keep marking a batch as rework
as it proceeds, or let it blend back into ordinary WIP once past the redo point.
Either way, there's still no automatic row-by-row lineage chain (no FK linking a
later log back to the specific earlier one) — each citing log stands on its own as
a classification, not a tracked handoff. Full per-unit lineage tracking was
explicitly ruled out in favor of this simpler approach (see the "Rework Execution
Flow" design doc for the alternative considered).

| Table | Column | Resource field |
| --- | --- | --- |
| `job_card_movements` | `rejection_review_id` | `is_rework` (boolean) |
| `process_logs` | `inbound_rework_review_id` | `is_rework` (boolean) |

```sql
-- Rework movements this month
SELECT * FROM job_card_movements
WHERE rejection_review_id IS NOT NULL AND created_at >= '2026-09-01';

-- Did a given rework attempt actually pass?
SELECT rr.id AS review_id, pl.ok_qty, pl.rejected_qty
FROM rejection_reviews rr
JOIN process_logs pl ON pl.inbound_rework_review_id = rr.id
WHERE rr.id = 22;
```

A "rework yield" report is `SUM(ok_qty) / SUM(reviewed_qty)` grouped by process, item, or reason.

## 8. Worked example

7-step route: CNC1 → CNC2 → VMC1 → Oiling → VMC2 → Bathing → Final Inspection. 10 qty ordered.

| Step | What happens | Tag |
| --- | --- | --- |
| CNC1 (1st pass) | ok=10 | Regular |
| CNC2 (1st pass) | ok=10 | Regular |
| VMC1 (1st pass) | ok=5, rejected=5 → Rejection created | Regular |
| Review: decision=Rework, `rework_process_id`=CNC1 | 5 qty | — |
| Approve → Movement VMC1→CNC1 | auto-created | **Rework** (`rejection_review_id`) |
| CNC1 (redo) | ok=5 | **Rework** (`inbound_rework_review_id`) |
| CNC2 (2nd pass, the redone 5) | ok=5 | Regular |
| VMC1 (2nd pass, the redone 5) | ok=5 | Regular |
| Oiling → Final Inspection | ok=5 | Regular |

## 9. Endpoint reference

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/v1/job-cards/{jobCard}/rejections` | Rejections for a job card |
| GET | `/api/v1/rejections/pending` | Global pending queue |
| GET | `/api/v1/rejections/{rejection}/reviews` | Reviews for a rejection |
| POST | `/api/v1/rejections/{rejection}/reviews` | Create a review (Reject or Rework) |
| POST | `/api/v1/rejection-reviews/{rejectionReview}/approve` | Approve a review (auto-creates the movement if Rework) |
| GET/POST/PUT/DELETE | `/api/v1/rejection-reasons` | Reason master table CRUD |
| GET/POST | `/api/v1/job-cards/{jobCard}/movements` | List / manually create movements |
| POST | `/api/v1/movements/{movement}/accept` | Accept a movement (including the auto-created rework one) |
| GET/POST | `/api/v1/job-cards/{jobCard}/process-logs` | List / create process logs (redo logs included) |

## 10. Key files

| File | Role |
| --- | --- |
| `app/Models/Rejection.php`, `RejectionReview.php`, `RejectionReason.php` | Models |
| `app/Services/RejectionReviewService.php` | Review creation, approval, auto-movement |
| `app/Services/ProcessLogService.php` | Rejection creation, redo-log validation |
| `app/Services/JobCardMovementService.php`, `JobCardAcceptanceService.php` | Ordinary movement/acceptance (reused as-is for rework) |
| `app/Http/Controllers/Api/v1/RejectionController.php`, `RejectionReviewController.php`, `RejectionReasonController.php` | Controllers |
| `postman/Output.postman_collection.json` | End-to-end Postman coverage, including the "Rework Execution" folder |
| `tests/Feature/RejectionReviewApiTest.php` | Feature tests for the whole flow, including guard rules |

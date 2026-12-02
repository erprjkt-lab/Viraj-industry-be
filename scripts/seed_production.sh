#!/bin/bash
set -e
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
source /tmp/seed_vars.sh

post() { curl -s -X POST "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"; }
get() { curl -s "$BASE/$1" -H "Accept: application/json" -H "$AUTH"; }
get_id() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'; }

echo "== Item BOM: FG needs 2kg of RM per unit =="
post "items/$FG_ITEM_ID/bom" "{\"component_item_id\":$RM_ITEM_ID,\"quantity_per_unit\":2,\"uom_id\":2}"
echo

echo "== Job Card =="
JC=$(post job-cards "{\"job_card_date\":\"2026-09-30\",\"target_date\":\"2026-10-07\",\"item_id\":$FG_ITEM_ID,\"ordered_qty\":20,\"output_location_id\":$FG_LOC_ID,\"route\":[{\"process_id\":$P_CNC_ID},{\"process_id\":$P_VMC_ID},{\"process_id\":$P_INSP_ID}]}")
JC_ID=$(echo "$JC" | get_id)
echo "$JC"; echo
echo "JC_ID=$JC_ID"

echo "== Material Issue: 40kg RM from batch B-2026-001 =="
post "job-cards/$JC_ID/material-issues" "{\"component_item_id\":$RM_ITEM_ID,\"batches\":[{\"store_location_id\":$RM_LOC_ID,\"batch_no\":\"B-2026-001\",\"issued_qty\":40}]}"
echo

echo "== Process Log: CNC Turning, ok=18, rejected=2 =="
post "job-cards/$JC_ID/process-logs" "{\"process_id\":$P_CNC_ID,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$SHIFT_ID,\"ok_qty\":18,\"rejected_qty\":2}"
echo

echo "== Get rejection =="
REJ=$(get "job-cards/$JC_ID/rejections")
echo "$REJ"; echo
REJ_ID=$(echo "$REJ" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"][0]["id"] ?? "FAIL";')
echo "REJ_ID=$REJ_ID"

echo "== Rejection Review: Rework back to CNC Turning (current step) =="
REVIEW=$(post "rejections/$REJ_ID/reviews" "{\"reviewed_qty\":2,\"decision\":2,\"reason_id\":$RR_REMACH_ID,\"rework_process_id\":$P_CNC_ID,\"remark\":\"Undersize diameter, can be re-turned\"}")
echo "$REVIEW"; echo
REVIEW_ID=$(echo "$REVIEW" | get_id)
echo "REVIEW_ID=$REVIEW_ID"

echo "== Approve Review (auto-creates movement) =="
post "rejection-reviews/$REVIEW_ID/approve" '{}'
echo

echo "== Get auto-created movement =="
MOV=$(get "job-cards/$JC_ID/movements")
echo "$MOV"; echo
MOV_ID=$(echo "$MOV" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"][0]["id"] ?? "FAIL";')
echo "MOV_ID=$MOV_ID"

echo "== Accept movement =="
post "movements/$MOV_ID/accept" '{"accepted_qty":2}'
echo

echo "== Redo Process Log: CNC Turning, ok=2, tagged to rework review =="
post "job-cards/$JC_ID/process-logs" "{\"process_id\":$P_CNC_ID,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$SHIFT_ID,\"ok_qty\":2,\"inbound_rework_review_id\":$REVIEW_ID}"
echo

echo "== Process Log: VMC Milling, ok=20 =="
post "job-cards/$JC_ID/process-logs" "{\"process_id\":$P_VMC_ID,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$SHIFT_ID,\"ok_qty\":20}"
echo

echo "== Process Log: Final Inspection (last step), ok=20 -> auto FG receipt =="
post "job-cards/$JC_ID/process-logs" "{\"process_id\":$P_INSP_ID,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$SHIFT_ID,\"ok_qty\":20}"
echo

echo "== Production receipts =="
get "job-cards/$JC_ID/production-receipts"
echo

echo "== FG stock balance at FG Store =="
get "stock/balance?item_id=$FG_ITEM_ID&location_id=$FG_LOC_ID"
echo

cat >> /tmp/seed_vars.sh <<EOF
JC_ID=$JC_ID
REJ_ID=$REJ_ID
REVIEW_ID=$REVIEW_ID
MOV_ID=$MOV_ID
EOF

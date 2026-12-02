#!/bin/bash
set -e
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
source /tmp/seed_vars.sh
source /tmp/seed_vars2.sh

post() { curl -s -X POST "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"; }
get() { curl -s "$BASE/$1" -H "Accept: application/json" -H "$AUTH"; }
get_id() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'; }

FLANGE_ID=${FG_IDS[0]}; CYL_ID=${FG_IDS[1]}; GEARBOX_ID=${FG_IDS[2]}
SS304_ID=${RM_IDS[0]}; MS_ID=${RM_IDS[1]}; AL_ID=${RM_IDS[2]}

echo "== BOMs for new FG items =="
post "items/$FLANGE_ID/bom" "{\"component_item_id\":$SS304_ID,\"quantity_per_unit\":1.5,\"uom_id\":2}" >/dev/null
post "items/$CYL_ID/bom" "{\"component_item_id\":$MS_ID,\"quantity_per_unit\":5,\"uom_id\":2}" >/dev/null
post "items/$GEARBOX_ID/bom" "{\"component_item_id\":$AL_ID,\"quantity_per_unit\":3,\"uom_id\":2}" >/dev/null
echo "BOMs added"

declare -a JC_IDS

run_clean_jobcard() {
  local fg=$1 rm=$2 qty=$3 rm_qty=$4 rm_batch=$5 p1=$6 p2=$7 p3=$8 shift=$9
  JC=$(post job-cards "{\"job_card_date\":\"2026-09-30\",\"target_date\":\"2026-10-10\",\"item_id\":$fg,\"ordered_qty\":$qty,\"output_location_id\":$FG_LOC_ID,\"route\":[{\"process_id\":$p1},{\"process_id\":$p2},{\"process_id\":$p3}]}")
  JC_ID=$(echo "$JC" | get_id)
  post "job-cards/$JC_ID/material-issues" "{\"component_item_id\":$rm,\"batches\":[{\"store_location_id\":$RM_LOC_ID,\"batch_no\":\"$rm_batch\",\"issued_qty\":$rm_qty}]}" >/dev/null
  post "job-cards/$JC_ID/process-logs" "{\"process_id\":$p1,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$shift,\"ok_qty\":$qty}" >/dev/null
  post "job-cards/$JC_ID/process-logs" "{\"process_id\":$p2,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$shift,\"ok_qty\":$qty}" >/dev/null
  post "job-cards/$JC_ID/process-logs" "{\"process_id\":$p3,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$shift,\"ok_qty\":$qty}" >/dev/null
  echo "Job Card $JC_ID (item $fg, qty $qty): DONE, clean run"
  JC_IDS+=("$JC_ID")
}

echo "== Job Card 1: Shaft Assembly x15, clean =="
run_clean_jobcard $FG_ITEM_ID $RM_ITEM_ID 15 30 "B-2026-002" $P_CNC_ID $P_VMC_ID $P_INSP_ID $SHIFT_ID

echo "== Job Card 2: Flange x30, clean =="
run_clean_jobcard $FLANGE_ID $SS304_ID 30 45 "B-2026-003" $P_CNC_ID $P_GRIND_ID $P_INSP_ID $SHIFT_ID

echo "== Job Card 3: Cylinder Body x10, clean =="
run_clean_jobcard $CYL_ID $MS_ID 10 50 "B-2026-004" $P_WELD_ID $P_VMC_ID $P_INSP_ID $SHIFT2_ID

echo "== Job Card 4: Gearbox Housing x12, clean =="
run_clean_jobcard $GEARBOX_ID $AL_ID 12 36 "B-2026-005" $P_CNC_ID $P_GRIND_ID $P_INSP_ID $SHIFT_ID

echo "== Job Card 5: Shaft Assembly x8, WITH rejection + rework =="
JC=$(post job-cards "{\"job_card_date\":\"2026-09-30\",\"target_date\":\"2026-10-10\",\"item_id\":$FG_ITEM_ID,\"ordered_qty\":8,\"output_location_id\":$FG_LOC_ID,\"route\":[{\"process_id\":$P_CNC_ID},{\"process_id\":$P_VMC_ID},{\"process_id\":$P_INSP_ID}]}")
JC5_ID=$(echo "$JC" | get_id)
post "job-cards/$JC5_ID/material-issues" "{\"component_item_id\":$RM_ITEM_ID,\"batches\":[{\"store_location_id\":$RM_LOC_ID,\"batch_no\":\"B-2026-006\",\"issued_qty\":16}]}" >/dev/null
post "job-cards/$JC5_ID/process-logs" "{\"process_id\":$P_CNC_ID,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$SHIFT_ID,\"ok_qty\":6,\"rejected_qty\":2}" >/dev/null
REJ=$(get "job-cards/$JC5_ID/rejections")
REJ5_ID=$(echo "$REJ" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"][0]["id"] ?? "FAIL";')
REVIEW=$(post "rejections/$REJ5_ID/reviews" "{\"reviewed_qty\":2,\"decision\":2,\"reason_id\":$RR3_ID,\"rework_process_id\":$P_CNC_ID,\"remark\":\"Surface scratch, re-turnable\"}")
REVIEW5_ID=$(echo "$REVIEW" | get_id)
post "rejection-reviews/$REVIEW5_ID/approve" '{}' >/dev/null
MOV=$(get "job-cards/$JC5_ID/movements")
MOV5_ID=$(echo "$MOV" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"][0]["id"] ?? "FAIL";')
post "movements/$MOV5_ID/accept" '{"accepted_qty":2}' >/dev/null
post "job-cards/$JC5_ID/process-logs" "{\"process_id\":$P_CNC_ID,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$SHIFT_ID,\"ok_qty\":2,\"inbound_rework_review_id\":$REVIEW5_ID}" >/dev/null
post "job-cards/$JC5_ID/process-logs" "{\"process_id\":$P_VMC_ID,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$SHIFT_ID,\"ok_qty\":8}" >/dev/null
post "job-cards/$JC5_ID/process-logs" "{\"process_id\":$P_INSP_ID,\"performed_by_type\":1,\"processor_employee_id\":1,\"operator_id\":1,\"shift_id\":$SHIFT_ID,\"ok_qty\":8}" >/dev/null
echo "Job Card $JC5_ID (item $FG_ITEM_ID, qty 8): DONE, with rework (review $REVIEW5_ID)"
JC_IDS+=("$JC5_ID")

echo "== Job Card 6: Flange x20, clean =="
run_clean_jobcard $FLANGE_ID $SS304_ID 20 30 "B-2026-006" $P_CNC_ID $P_GRIND_ID $P_INSP_ID $SHIFT2_ID

echo "== FG stock balances =="
for fg in $FG_ITEM_ID $FLANGE_ID $CYL_ID $GEARBOX_ID; do
  curl -s "$BASE/stock/balance?item_id=$fg&location_id=$FG_LOC_ID" -H "Accept: application/json" -H "$AUTH"
  echo " (item $fg)"
done

echo "JC_IDS=(${JC_IDS[@]})" >> /tmp/seed_vars2.sh
echo "FLANGE_ID=$FLANGE_ID" >> /tmp/seed_vars2.sh
echo "CYL_ID=$CYL_ID" >> /tmp/seed_vars2.sh
echo "GEARBOX_ID=$GEARBOX_ID" >> /tmp/seed_vars2.sh

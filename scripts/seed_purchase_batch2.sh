#!/bin/bash
set -e
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
source /tmp/seed_vars.sh
source /tmp/seed_vars2.sh

post() { curl -s -X POST "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"; }
patch() { curl -s -X PATCH "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"; }
get_id() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'; }
get_field() { php -r "echo json_decode(file_get_contents('php://stdin'),true)['data']['$1'] ?? 'FAIL';"; }

# Create one IIR-tagged inspection parameter per new RM item
declare -A PARAM_FOR
for item in "${RM_IDS[@]}"; do
  R=$(post "items/$item/inspection-parameters" "{\"process_id\":$P_CNC_ID,\"param_type\":1,\"parameter\":\"Dimension Check\",\"specification\":\"As per drawing\",\"control_method\":\"IIR\"}")
  PID=$(echo "$R" | get_id)
  PARAM_FOR[$item]=$PID
  echo "Param for item $item -> $PID"
done

# 5 purchase cycles: supplier_id|item_id|qty|rate|batch_no
CYCLES=(
  "$SUPP_ID|$RM_ITEM_ID|50|255|B-2026-002"
  "${SUPP_IDS[0]}|${RM_IDS[0]}|80|325|B-2026-003"
  "${SUPP_IDS[1]}|${RM_IDS[1]}|150|70|B-2026-004"
  "${SUPP_IDS[2]}|${RM_IDS[2]}|60|415|B-2026-005"
  "$SUPP_ID|${RM_IDS[0]}|40|330|B-2026-006"
)

n=1
for cycle in "${CYCLES[@]}"; do
  IFS='|' read -r supplier item qty rate batch <<< "$cycle"
  echo "== Cycle $n: supplier=$supplier item=$item qty=$qty batch=$batch =="

  PO=$(post purchase-orders "{\"po_date\":\"2026-09-30\",\"supplier_id\":$supplier,\"items\":[{\"item_id\":$item,\"ordered_qty\":$qty,\"uom_id\":2,\"rate\":$rate}]}")
  PO_ITEM_ID=$(echo "$PO" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["items"][0]["id"] ?? "FAIL";')

  GRN=$(post grn "{\"supplier_id\":$supplier,\"grn_date\":\"2026-09-30\",\"items\":[{\"po_item_id\":$PO_ITEM_ID,\"item_id\":$item,\"received_qty\":$qty,\"rate\":$rate,\"batch_no\":\"$batch\",\"location_id\":$RM_LOC_ID}]}")
  GRN_ITEM_ID=$(echo "$GRN" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["items"][0]["id"] ?? "FAIL";')

  PARAM_ID=${PARAM_FOR[$item]:-$PARAM_ID}
  IIR=$(post "grn-items/$GRN_ITEM_ID/iir-reports" "{\"sampling_qty\":5,\"ok_qty\":$qty,\"rejected_qty\":0}")
  IIR_ID=$(echo "$IIR" | get_id)

  if [ -n "$PARAM_ID" ] && [ "$PARAM_ID" != "FAIL" ]; then
    post "inspection-reports/$IIR_ID/readings" "{\"parameter_id\":$PARAM_ID,\"measured_value\":1}" > /dev/null
  fi

  curl -s -X POST "$BASE/inspection-reports/$IIR_ID/submit" -H "Accept: application/json" -H "$AUTH" > /dev/null
  curl -s -X POST "$BASE/inspection-reports/$IIR_ID/approve" -H "Accept: application/json" -H "$AUTH" > /dev/null

  QC=$(patch "grn-items/$GRN_ITEM_ID/qc" "{\"accepted_qty\":$qty,\"rejected_qty\":0,\"short_qty\":0}")
  STATUS=$(echo "$QC" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["line_status"] ?? json_decode(file_get_contents("php://stdin"),true)["message"] ?? "?";' 2>/dev/null || echo "$QC")
  echo "  -> PO item $PO_ITEM_ID, GRN item $GRN_ITEM_ID, IIR $IIR_ID, QC result: $STATUS"
  n=$((n+1))
done

echo "== Stock balances after batch =="
for cycle in "${CYCLES[@]}"; do
  IFS='|' read -r supplier item qty rate batch <<< "$cycle"
  BAL=$(curl -s "$BASE/stock/balance?item_id=$item&location_id=$RM_LOC_ID&batch_no=$batch" -H "Accept: application/json" -H "$AUTH")
  echo "item $item batch $batch: $BAL"
done

#!/bin/bash
set -e
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
source /tmp/seed_vars.sh

post() {
  curl -s -X POST "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"
}
patch() {
  curl -s -X PATCH "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"
}
get_id() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'; }
get() { php -r "echo json_decode(file_get_contents('php://stdin'),true)['data']['$1'] ?? 'FAIL';"; }

echo "== Purchase Order (direct) =="
PO=$(post purchase-orders "{\"po_date\":\"2026-09-30\",\"supplier_id\":$SUPP_ID,\"payment_terms\":\"Net 30\",\"items\":[{\"item_id\":$RM_ITEM_ID,\"ordered_qty\":100,\"uom_id\":2,\"rate\":250}]}")
PO_ID=$(echo "$PO" | get_id)
PO_ITEM_ID=$(echo "$PO" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["items"][0]["id"] ?? "FAIL";')
echo "PO: $PO_ID, PO Item: $PO_ITEM_ID"
echo "$PO" | php -r 'echo file_get_contents("php://stdin");'; echo

echo "== GRN (receive against PO) =="
GRN=$(post grn "{\"supplier_id\":$SUPP_ID,\"grn_date\":\"2026-09-30\",\"supplier_doc_no\":\"TATA-INV-4521\",\"items\":[{\"po_item_id\":$PO_ITEM_ID,\"item_id\":$RM_ITEM_ID,\"received_qty\":100,\"rate\":250,\"batch_no\":\"B-2026-001\",\"location_id\":$RM_LOC_ID}]}")
GRN_ID=$(echo "$GRN" | get_id)
GRN_ITEM_ID=$(echo "$GRN" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["items"][0]["id"] ?? "FAIL";')
echo "GRN: $GRN_ID, GRN Item: $GRN_ITEM_ID"
echo "$GRN" | php -r 'echo file_get_contents("php://stdin");'; echo

echo "== IIR (required for RM before QC) =="
IIR=$(post "grn-items/$GRN_ITEM_ID/iir-reports" '{"sampling_qty":5,"ok_qty":100,"rejected_qty":0}')
IIR_ID=$(echo "$IIR" | get_id)
echo "IIR: $IIR_ID"
echo "$IIR"; echo

echo "== IIR Submit =="
curl -s -X POST "$BASE/inspection-reports/$IIR_ID/submit" -H "Accept: application/json" -H "$AUTH"; echo

echo "== IIR Approve =="
curl -s -X POST "$BASE/inspection-reports/$IIR_ID/approve" -H "Accept: application/json" -H "$AUTH"; echo

echo "== QC Accept (posts stock) =="
QC=$(patch "grn-items/$GRN_ITEM_ID/qc" '{"accepted_qty":100,"rejected_qty":0,"short_qty":0,"heat_verified":false}')
echo "$QC"; echo

echo "== Stock balance check (RM at RM Store, batch B-2026-001) =="
curl -s "$BASE/stock/balance?item_id=$RM_ITEM_ID&location_id=$RM_LOC_ID&batch_no=B-2026-001" -H "Accept: application/json" -H "$AUTH"; echo

cat >> /tmp/seed_vars.sh <<EOF
PO_ID=$PO_ID
PO_ITEM_ID=$PO_ITEM_ID
GRN_ID=$GRN_ID
GRN_ITEM_ID=$GRN_ITEM_ID
IIR_ID=$IIR_ID
EOF

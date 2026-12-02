#!/bin/bash
set -e
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
V=/tmp/seed_vars.sh
echo "# seed vars" > $V

post() {
  local path=$1; shift
  curl -s -X POST "$BASE/$path" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$1"
}

get_id() {
  php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'
}

echo "== Locations =="
WH=$(post locations '{"code":"WH-01","name":"Main Warehouse"}'); WH_ID=$(echo "$WH" | get_id); echo "Main Warehouse: $WH_ID"
RM_LOC=$(post locations "{\"code\":\"RM-STORE\",\"name\":\"Raw Material Store\",\"parent_location_id\":$WH_ID}"); RM_LOC_ID=$(echo "$RM_LOC" | get_id); echo "RM Store: $RM_LOC_ID"
FG_LOC=$(post locations "{\"code\":\"FG-STORE\",\"name\":\"Finished Goods Store\",\"parent_location_id\":$WH_ID}"); FG_LOC_ID=$(echo "$FG_LOC" | get_id); echo "FG Store: $FG_LOC_ID"
RET_LOC=$(post locations "{\"code\":\"RETURNS-STORE\",\"name\":\"Customer Returns Store\",\"parent_location_id\":$WH_ID}"); RET_LOC_ID=$(echo "$RET_LOC" | get_id); echo "Returns Store: $RET_LOC_ID"

echo "== Item Categories =="
RM_CAT=$(post item-categories '{"name":"Raw Materials","code":"RM-CAT"}'); RM_CAT_ID=$(echo "$RM_CAT" | get_id)
FG_CAT=$(post item-categories '{"name":"Finished Goods","code":"FG-CAT"}'); FG_CAT_ID=$(echo "$FG_CAT" | get_id)
echo "RM Category: $RM_CAT_ID, FG Category: $FG_CAT_ID"

echo "== Material Grades =="
GRADE=$(post material-grades '{"material_grade":"EN8","material_type":"Carbon Steel","standard":"BS 970","specification":"Medium carbon steel, unhardened"}'); GRADE_ID=$(echo "$GRADE" | get_id)
echo "EN8 Grade: $GRADE_ID"

echo "== HSN Codes =="
HSN_STEEL=$(post hsn-codes '{"hsn":"7326","description":"Other articles of iron or steel","gst_rate":18,"cgst_rate":9,"sgst_rate":9}'); HSN_STEEL_ID=$(echo "$HSN_STEEL" | get_id)
HSN_MACHINE=$(post hsn-codes '{"hsn":"8466","description":"Parts and accessories for machine tools","gst_rate":18,"cgst_rate":9,"sgst_rate":9}'); HSN_MACHINE_ID=$(echo "$HSN_MACHINE" | get_id)
echo "HSN Steel: $HSN_STEEL_ID, HSN Machine: $HSN_MACHINE_ID"

echo "== Processes =="
P_CNC=$(post processes '{"process_name":"CNC Turning","process_code":"CNC-T"}'); P_CNC_ID=$(echo "$P_CNC" | get_id)
P_VMC=$(post processes '{"process_name":"VMC Milling","process_code":"VMC-M"}'); P_VMC_ID=$(echo "$P_VMC" | get_id)
P_INSP=$(post processes '{"process_name":"Final Inspection","process_code":"FIN-INSP","inspection_required":true}'); P_INSP_ID=$(echo "$P_INSP" | get_id)
echo "CNC Turning: $P_CNC_ID, VMC Milling: $P_VMC_ID, Final Inspection: $P_INSP_ID"

echo "== Shifts =="
SHIFT=$(post shifts '{"shift_name":"Day Shift","shift_start":"09:00","shift_end":"18:00","lunch_start":"13:00","lunch_end":"13:30"}'); SHIFT_ID=$(echo "$SHIFT" | get_id)
echo "Day Shift: $SHIFT_ID"

echo "== Rejection Reasons =="
RR_DIM=$(post rejection-reasons '{"type":1,"reason":"Dimension Out of Tolerance","code":"DIM-OOT"}'); RR_DIM_ID=$(echo "$RR_DIM" | get_id)
RR_REMACH=$(post rejection-reasons '{"type":2,"reason":"Re-machining Required","code":"REMACH"}'); RR_REMACH_ID=$(echo "$RR_REMACH" | get_id)
echo "Reject reason: $RR_DIM_ID, Rework reason: $RR_REMACH_ID"

echo "== Parties =="
CUST=$(post customers '{"party_code":"CUST-BAJAJ","party_name":"Bajaj Auto Components Ltd","mobile":"9825012345","email":"purchase@bajajautocomp.example","city":"Pune","status":1}'); CUST_ID=$(echo "$CUST" | get_id)
SUPP=$(post suppliers '{"party_code":"SUPP-TATA","party_name":"Tata Steel Processing Ltd","mobile":"9825098765","email":"sales@tatasteelproc.example","city":"Jamshedpur","status":1}'); SUPP_ID=$(echo "$SUPP" | get_id)
echo "Customer: $CUST_ID, Supplier: $SUPP_ID"

echo "== Items =="
RM_ITEM=$(post raw-materials "{\"item_name\":\"EN8 Round Bar 50mm\",\"category_id\":$RM_CAT_ID,\"uom_id\":2,\"hsn_code\":\"7326\",\"gst_percent\":18,\"material_grade\":$GRADE_ID,\"material_type\":\"Carbon Steel\",\"shape\":\"Round\",\"diameter\":50,\"batch_tracking\":true,\"heat_tracking\":false,\"price\":250,\"reorder_level\":50}"); RM_ITEM_ID=$(echo "$RM_ITEM" | get_id)
FG_ITEM=$(post finished-goods "{\"item_name\":\"CNC Machined Shaft Assembly\",\"category_id\":$FG_CAT_ID,\"uom_id\":1,\"hsn_code\":\"8466\",\"gst_percent\":18,\"batch_tracking\":true,\"heat_tracking\":false,\"price\":1450,\"reorder_level\":10}"); FG_ITEM_ID=$(echo "$FG_ITEM" | get_id)
MC_ITEM=$(post machines '{"item_name":"CNC Lathe - HAAS ST-20","uom_id":9}'); MC_ITEM_ID=$(echo "$MC_ITEM" | get_id)
echo "RM Item: $RM_ITEM_ID, FG Item: $FG_ITEM_ID, Machine: $MC_ITEM_ID"

cat >> $V <<EOF
WH_ID=$WH_ID
RM_LOC_ID=$RM_LOC_ID
FG_LOC_ID=$FG_LOC_ID
RET_LOC_ID=$RET_LOC_ID
RM_CAT_ID=$RM_CAT_ID
FG_CAT_ID=$FG_CAT_ID
GRADE_ID=$GRADE_ID
HSN_STEEL_ID=$HSN_STEEL_ID
HSN_MACHINE_ID=$HSN_MACHINE_ID
P_CNC_ID=$P_CNC_ID
P_VMC_ID=$P_VMC_ID
P_INSP_ID=$P_INSP_ID
SHIFT_ID=$SHIFT_ID
RR_DIM_ID=$RR_DIM_ID
RR_REMACH_ID=$RR_REMACH_ID
CUST_ID=$CUST_ID
SUPP_ID=$SUPP_ID
RM_ITEM_ID=$RM_ITEM_ID
FG_ITEM_ID=$FG_ITEM_ID
MC_ITEM_ID=$MC_ITEM_ID
EOF

echo "=== SAVED VARS ==="
cat $V

#!/bin/bash
set -e
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
V=/tmp/seed_vars2.sh
echo "# batch2 vars" > $V

post() { curl -s -X POST "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"; }
get_id() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'; }

echo "== More Customers =="
declare -a CUST_IDS
CUST_NAMES=("Precision Auto Parts Pvt Ltd|9825011111|Pune" "Mahindra Vehicle Systems Ltd|9825022222|Nashik" "TVS Motor Ancillaries Pvt Ltd|9825033333|Hosur" "Force Motors Component Div|9825044444|Pithampur" "Ashok Leyland Suppliers Network|9825055555|Chennai")
i=2
for entry in "${CUST_NAMES[@]}"; do
  IFS='|' read -r name mobile city <<< "$entry"
  R=$(post customers "{\"party_code\":\"CUST-$(printf '%03d' $i)\",\"party_name\":\"$name\",\"mobile\":\"$mobile\",\"city\":\"$city\",\"status\":1}")
  ID=$(echo "$R" | get_id)
  echo "$name -> $ID"
  CUST_IDS+=("$ID")
  i=$((i+1))
done

echo "== More Suppliers =="
declare -a SUPP_IDS
SUPP_NAMES=("Bhavya Steel Traders|9825066666|Rajkot" "Jindal Steel Distributors|9825077777|Raipur" "SAIL Authorized Dealer|9825088888|Bhilai")
i=2
for entry in "${SUPP_NAMES[@]}"; do
  IFS='|' read -r name mobile city <<< "$entry"
  R=$(post suppliers "{\"party_code\":\"SUPP-$(printf '%03d' $i)\",\"party_name\":\"$name\",\"mobile\":\"$mobile\",\"city\":\"$city\",\"status\":1}")
  ID=$(echo "$R" | get_id)
  echo "$name -> $ID"
  SUPP_IDS+=("$ID")
  i=$((i+1))
done

echo "== More RM Items =="
declare -a RM_IDS
R=$(post raw-materials '{"item_name":"SS304 Sheet 2mm","uom_id":2,"hsn_code":"7326","gst_percent":18,"material_type":"Stainless Steel","shape":"Sheet","thickness":2,"batch_tracking":true,"price":320,"reorder_level":100}'); ID=$(echo "$R" | get_id); echo "SS304 Sheet -> $ID"; RM_IDS+=("$ID")
R=$(post raw-materials '{"item_name":"MS IS2062 Plate 10mm","uom_id":2,"hsn_code":"7326","gst_percent":18,"material_type":"Mild Steel","shape":"Plate","thickness":10,"batch_tracking":true,"price":68,"reorder_level":200}'); ID=$(echo "$R" | get_id); echo "MS Plate -> $ID"; RM_IDS+=("$ID")
R=$(post raw-materials '{"item_name":"Al6061 Round Bar 25mm","uom_id":2,"hsn_code":"7326","gst_percent":18,"material_type":"Aluminium Alloy","shape":"Round","diameter":25,"batch_tracking":true,"price":410,"reorder_level":50}'); ID=$(echo "$R" | get_id); echo "Al6061 Bar -> $ID"; RM_IDS+=("$ID")

echo "== More FG Items =="
declare -a FG_IDS
R=$(post finished-goods '{"item_name":"Precision Machined Flange","uom_id":1,"hsn_code":"8466","gst_percent":18,"batch_tracking":true,"price":890,"reorder_level":20}'); ID=$(echo "$R" | get_id); echo "Flange -> $ID"; FG_IDS+=("$ID")
R=$(post finished-goods '{"item_name":"Hydraulic Cylinder Body","uom_id":1,"hsn_code":"8466","gst_percent":18,"batch_tracking":true,"price":3200,"reorder_level":5}'); ID=$(echo "$R" | get_id); echo "Cylinder Body -> $ID"; FG_IDS+=("$ID")
R=$(post finished-goods '{"item_name":"Gearbox Housing Casting","uom_id":1,"hsn_code":"8466","gst_percent":18,"batch_tracking":true,"price":2650,"reorder_level":8}'); ID=$(echo "$R" | get_id); echo "Gearbox Housing -> $ID"; FG_IDS+=("$ID")

echo "== More Machines =="
R=$(post machines '{"item_name":"VMC Machining Center - BFW","uom_id":9}'); MC2_ID=$(echo "$R" | get_id); echo "VMC Center -> $MC2_ID"

echo "== More Processes =="
R=$(post processes '{"process_name":"Welding","process_code":"WELD"}'); P_WELD_ID=$(echo "$R" | get_id); echo "Welding -> $P_WELD_ID"
R=$(post processes '{"process_name":"Surface Grinding","process_code":"GRIND"}'); P_GRIND_ID=$(echo "$R" | get_id); echo "Grinding -> $P_GRIND_ID"

echo "== Night Shift =="
R=$(post shifts '{"shift_name":"Night Shift","shift_start":"21:00","shift_end":"06:00","lunch_start":"01:00","lunch_end":"01:30"}'); SHIFT2_ID=$(echo "$R" | get_id); echo "Night Shift -> $SHIFT2_ID"

echo "== More Rejection Reasons =="
R=$(post rejection-reasons '{"type":1,"reason":"Surface Defect / Scratch","code":"SURF-DEF"}'); RR3_ID=$(echo "$R" | get_id); echo "Surface Defect -> $RR3_ID"
R=$(post rejection-reasons '{"type":2,"reason":"Under Tolerance - Correctable","code":"UNDER-TOL"}'); RR4_ID=$(echo "$R" | get_id); echo "Under Tolerance -> $RR4_ID"

{
  echo "CUST_IDS=(${CUST_IDS[@]})"
  echo "SUPP_IDS=(${SUPP_IDS[@]})"
  echo "RM_IDS=(${RM_IDS[@]})"
  echo "FG_IDS=(${FG_IDS[@]})"
  echo "MC2_ID=$MC2_ID"
  echo "P_WELD_ID=$P_WELD_ID"
  echo "P_GRIND_ID=$P_GRIND_ID"
  echo "SHIFT2_ID=$SHIFT2_ID"
  echo "RR3_ID=$RR3_ID"
  echo "RR4_ID=$RR4_ID"
} >> $V

echo "=== BATCH2 VARS ==="
cat $V

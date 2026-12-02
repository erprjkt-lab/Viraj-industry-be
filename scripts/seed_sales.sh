#!/bin/bash
set -e
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
source /tmp/seed_vars.sh

post() { curl -s -X POST "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"; }
get() { curl -s "$BASE/$1" -H "Accept: application/json" -H "$AUTH"; }
get_id() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'; }

echo "== Sales Enquiry =="
ENQ=$(post sales-enquiries "{\"enquiry_date\":\"2026-09-30\",\"party_id\":$CUST_ID,\"ref_by\":\"Purchase Head - Rakesh Sharma\",\"items\":[{\"item_id\":$FG_ITEM_ID,\"uom_id\":1,\"qty\":20,\"drawing_no\":\"DWG-SHAFT-001\"}]}")
echo "$ENQ"; echo
ENQ_ID=$(echo "$ENQ" | get_id)
echo "ENQ_ID=$ENQ_ID"

echo "== Sales Quotation from Enquiry =="
QUOT=$(post "sales-quotations/from-enquiry/$ENQ_ID" "{\"quotation_date\":\"2026-09-30\",\"valid_until\":\"2026-10-30\",\"items\":[{\"item_id\":$FG_ITEM_ID,\"uom_id\":1,\"qty\":20,\"rate\":1450,\"tax_percent\":18}]}")
echo "$QUOT"; echo
QUOT_ID=$(echo "$QUOT" | get_id)
echo "QUOT_ID=$QUOT_ID"

echo "== Send Quotation =="
post "sales-quotations/$QUOT_ID/send" '{}'
echo
echo "== Accept Quotation =="
post "sales-quotations/$QUOT_ID/accept" '{}'
echo

echo "== Sales Order from Quotation =="
SO=$(get "sales-quotations/$QUOT_ID")
SQ_ITEM_ID=$(echo "$SO" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["items"][0]["id"] ?? "FAIL";')
echo "SQ_ITEM_ID=$SQ_ITEM_ID"
ORDER=$(post "sales-orders/from-quotation/$QUOT_ID" "{\"order_date\":\"2026-09-30\",\"customer_po_no\":\"BAJAJ-PO-7788\",\"items\":[{\"sales_quotation_item_id\":$SQ_ITEM_ID}]}")
echo "$ORDER"; echo
ORDER_ID=$(echo "$ORDER" | get_id)
echo "ORDER_ID=$ORDER_ID"

echo "== Approve Sales Order =="
post "sales-orders/$ORDER_ID/approve" '{}'
echo

echo "== Get sales order item id =="
ORD=$(get "sales-orders/$ORDER_ID")
echo "$ORD"; echo
SO_ITEM_ID=$(echo "$ORD" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["items"][0]["id"] ?? "FAIL";')
echo "SO_ITEM_ID=$SO_ITEM_ID"

echo "== Delivery Challan (dispatch 20 units from FG Store) =="
CHALLAN=$(post delivery-challans "{\"party_id\":$CUST_ID,\"challan_date\":\"2026-09-30\",\"vehicle_no\":\"GJ-05-AB-1234\",\"transporter_name\":\"Shree Cargo Movers\",\"items\":[{\"sales_order_item_id\":$SO_ITEM_ID,\"stocks\":[{\"location_id\":$FG_LOC_ID,\"batch_no\":\"GENERAL\",\"qty\":20}]}]}")
echo "$CHALLAN"; echo
CHALLAN_ID=$(echo "$CHALLAN" | get_id)
CHALLAN_ITEM_ID=$(echo "$CHALLAN" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["items"][0]["id"] ?? "FAIL";')
echo "CHALLAN_ID=$CHALLAN_ID, CHALLAN_ITEM_ID=$CHALLAN_ITEM_ID"

echo "== Sales Invoice from Challan =="
INV=$(post sales-invoices/from-challan "{\"invoice_date\":\"2026-09-30\",\"items\":[{\"delivery_challan_item_id\":$CHALLAN_ITEM_ID,\"qty\":20}]}")
echo "$INV"; echo
INV_ID=$(echo "$INV" | get_id)
echo "INV_ID=$INV_ID"

echo "== Post Invoice =="
post "sales-invoices/$INV_ID/post" '{}'
echo

echo "== FG stock balance after dispatch (should be 0) =="
get "stock/balance?item_id=$FG_ITEM_ID&location_id=$FG_LOC_ID"
echo

cat >> /tmp/seed_vars.sh <<EOF
ENQ_ID=$ENQ_ID
QUOT_ID=$QUOT_ID
ORDER_ID=$ORDER_ID
SO_ITEM_ID=$SO_ITEM_ID
CHALLAN_ID=$CHALLAN_ID
CHALLAN_ITEM_ID=$CHALLAN_ITEM_ID
INV_ID=$INV_ID
EOF

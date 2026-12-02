#!/bin/bash
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
source /tmp/seed_vars.sh
source /tmp/seed_vars2.sh

post() { curl -s -X POST "$BASE/$1" -H "Accept: application/json" -H "Content-Type: application/json" -H "$AUTH" -d "$2"; }
get() { curl -s "$BASE/$1" -H "Accept: application/json" -H "$AUTH"; }
jid() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'; }
jitem0() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["items"][0]["id"] ?? "FAIL";'; }

run_sales_chain() {
  local cust=$1 item=$2 qty=$3 rate=$4 poref=$5

  ENQ=$(post sales-enquiries "{\"enquiry_date\":\"2026-09-30\",\"party_id\":$cust,\"items\":[{\"item_id\":$item,\"uom_id\":1,\"qty\":$qty}]}")
  ENQ_ID=$(echo "$ENQ" | jid)
  [ "$ENQ_ID" = "FAIL" ] && { echo "FAILED at enquiry: $ENQ"; return 1; }

  QUOT=$(post "sales-quotations/from-enquiry/$ENQ_ID" "{\"quotation_date\":\"2026-09-30\",\"items\":[{\"item_id\":$item,\"uom_id\":1,\"qty\":$qty,\"rate\":$rate,\"tax_percent\":18}]}")
  QUOT_ID=$(echo "$QUOT" | jid)
  [ "$QUOT_ID" = "FAIL" ] && { echo "FAILED at quotation: $QUOT"; return 1; }

  post "sales-quotations/$QUOT_ID/send" '{}' >/dev/null
  post "sales-quotations/$QUOT_ID/accept" '{}' >/dev/null

  SQ=$(get "sales-quotations/$QUOT_ID")
  SQ_ITEM_ID=$(echo "$SQ" | jitem0)

  ORDER=$(post "sales-orders/from-quotation/$QUOT_ID" "{\"order_date\":\"2026-09-30\",\"customer_po_no\":\"$poref\",\"items\":[{\"sales_quotation_item_id\":$SQ_ITEM_ID}]}")
  ORDER_ID=$(echo "$ORDER" | jid)
  [ "$ORDER_ID" = "FAIL" ] && { echo "FAILED at order: $ORDER"; return 1; }
  post "sales-orders/$ORDER_ID/approve" '{}' >/dev/null

  ORD=$(get "sales-orders/$ORDER_ID")
  SO_ITEM_ID=$(echo "$ORD" | jitem0)

  CHALLAN=$(post delivery-challans "{\"party_id\":$cust,\"challan_date\":\"2026-09-30\",\"transporter_name\":\"Shree Cargo Movers\",\"items\":[{\"sales_order_item_id\":$SO_ITEM_ID,\"stocks\":[{\"location_id\":$FG_LOC_ID,\"batch_no\":\"GENERAL\",\"qty\":$qty}]}]}")
  CHALLAN_ID=$(echo "$CHALLAN" | jid)
  [ "$CHALLAN_ID" = "FAIL" ] && { echo "FAILED at challan: $CHALLAN"; return 1; }
  CHALLAN_ITEM_ID=$(echo "$CHALLAN" | jitem0)

  INV=$(post sales-invoices/from-challan "{\"invoice_date\":\"2026-09-30\",\"items\":[{\"delivery_challan_item_id\":$CHALLAN_ITEM_ID,\"qty\":$qty}]}")
  INV_ID=$(echo "$INV" | jid)
  [ "$INV_ID" = "FAIL" ] && { echo "FAILED at invoice: $INV"; return 1; }
  post "sales-invoices/$INV_ID/post" '{}' >/dev/null

  echo "OK: customer=$cust item=$item qty=$qty -> ENQ=$ENQ_ID QUOT=$QUOT_ID ORDER=$ORDER_ID CHALLAN=$CHALLAN_ID INVOICE=$INV_ID"
  echo "$INV_ID" >> /tmp/seed_invoice_ids.txt
}

rm -f /tmp/seed_invoice_ids.txt

echo "== Chain 1: Bajaj buys Shaft Assembly x10 =="
run_sales_chain $CUST_ID $FG_ITEM_ID 10 1450 "BAJAJ-PO-7801"

echo "== Chain 2: Precision Auto buys Flange x15 =="
run_sales_chain ${CUST_IDS[0]} $FLANGE_ID 15 890 "PAP-PO-3301"

echo "== Chain 3: Mahindra buys Cylinder Body x5 =="
run_sales_chain ${CUST_IDS[1]} $CYL_ID 5 3200 "MVS-PO-9910"

echo "== Chain 4: TVS buys Gearbox Housing x6 =="
run_sales_chain ${CUST_IDS[2]} $GEARBOX_ID 6 2650 "TVS-PO-5521"

echo "== Chain 5: Force Motors buys Shaft Assembly x8 =="
run_sales_chain ${CUST_IDS[3]} $FG_ITEM_ID 8 1450 "FORCE-PO-1187"

echo "== Chain 6: Ashok Leyland buys Flange x20 =="
run_sales_chain ${CUST_IDS[4]} $FLANGE_ID 20 890 "AL-PO-6602"

echo "== Remaining FG balances =="
for item in $FG_ITEM_ID $FLANGE_ID $CYL_ID $GEARBOX_ID; do
  get "stock/balance?item_id=$item&location_id=$FG_LOC_ID"
  echo " (item $item)"
done

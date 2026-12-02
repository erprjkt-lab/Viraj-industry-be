#!/bin/bash
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(cat /tmp/seed_token.txt)
AUTH="Authorization: Bearer $TOKEN"
source /tmp/seed_vars.sh
source /tmp/seed_vars2.sh

jid() { php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["id"] ?? "FAIL";'; }

run_complaint() {
  local cust=$1 inv=$2 item=$3 desc=$4 returned=$5 qty=$6 image=$7 report=$8 report_no=$9 action="${10}"

  if [ "$returned" = "1" ]; then
    CC=$(curl -s -X POST "$BASE/customer-complaints" -H "Accept: application/json" -H "$AUTH" \
      -F "complaint_date=2026-09-30" -F "party_id=$cust" -F "sales_invoice_id=$inv" -F "item_id=$item" \
      -F "complaint_description=$desc" -F "product_returned=1" -F "return_location_id=$RET_LOC_ID" \
      -F "batch_no=GENERAL" -F "returned_qty=$qty" -F "defect_image=@$image")
  else
    CC=$(curl -s -X POST "$BASE/customer-complaints" -H "Accept: application/json" -H "$AUTH" \
      -F "complaint_date=2026-09-30" -F "party_id=$cust" -F "sales_invoice_id=$inv" -F "item_id=$item" \
      -F "complaint_description=$desc" -F "product_returned=0")
  fi
  CC_ID=$(echo "$CC" | jid)
  if [ "$CC_ID" = "FAIL" ]; then echo "FAILED complaint: $CC"; return 1; fi

  RES=$(curl -s -X POST "$BASE/customer-complaints/$CC_ID/resolutions" -H "Accept: application/json" -H "$AUTH" \
    -F "report_number=$report_no" -F "action_taken=$action" \
    -F "customer_feedback_reference=Customer QA confirmed corrective action is acceptable." \
    -F "report_document=@$report")
  RES_ID=$(echo "$RES" | jid)
  if [ "$RES_ID" = "FAIL" ]; then echo "FAILED resolution for complaint $CC_ID: $RES"; return 1; fi

  CLOSE=$(curl -s -X POST "$BASE/customer-complaints/$CC_ID/close" -H "Accept: application/json" -H "$AUTH")
  echo "Complaint $CC_ID (returned=$returned) -> resolution $RES_ID -> $(echo "$CLOSE" | php -r 'echo json_decode(file_get_contents("php://stdin"),true)["data"]["status"] ?? "?";')"
}

IMG=storage/app/tmp_seed
echo "== Complaint 1: Bajaj, Shaft Assembly, WITH return =="
run_complaint $CUST_ID 2 $FG_ITEM_ID "1 of 10 Shaft Assembly units has an oversized bore, out of tolerance." 1 1 "$IMG/defect1.jpg" "$IMG/8d_a.pdf" "8D-2026-002" "Replaced worn boring insert, re-inspected batch, updated tool-change interval."

echo "== Complaint 2: Precision Auto, Flange, WITH return =="
run_complaint ${CUST_IDS[0]} 3 $FLANGE_ID "2 of 15 Flange units failed flatness check during incoming inspection." 1 2 "$IMG/defect2.jpg" "$IMG/8d_b.pdf" "8D-2026-003" "Re-ground affected units, adjusted grinding fixture pressure, added flatness check to in-process QC."

echo "== Complaint 3: Mahindra, Cylinder Body, WITHOUT return (packaging note) =="
run_complaint ${CUST_IDS[1]} 4 $CYL_ID "Minor paint scratch on 1 unit during transit, cosmetic only, no functional impact. Customer accepted unit as-is." 0 0 "" "$IMG/8d_c.pdf" "8D-2026-004" "Reviewed packaging foam placement, added extra corner protection for cylindrical parts in transit."

echo "== Complaint 4: TVS, Gearbox Housing, WITHOUT return =="
run_complaint ${CUST_IDS[2]} 5 $GEARBOX_ID "Casting surface roughness slightly above customer's internal spec on 1 unit, functionally acceptable, customer requested a review only." 0 0 "" "$IMG/8d_d.pdf" "8D-2026-005" "Reviewed casting supplier's process parameters, added surface roughness as a documented inspection point going forward."

echo "== Complaint 5: Force Motors, Shaft Assembly, WITH return =="
run_complaint ${CUST_IDS[3]} 6 $FG_ITEM_ID "1 of 8 Shaft Assembly units found with thread damage on installation." 1 1 "$IMG/defect1.jpg" "$IMG/8d_e.pdf" "8D-2026-006" "Inspected tapping tool, found chipped tooth, replaced tool and re-verified thread gauge on remaining stock."

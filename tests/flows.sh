#!/usr/bin/env bash
# End-to-end write flows over HTTP against the demo database (changes demo data: reinstall afterwards).
# Usage: bash tests/flows.sh [base-url]
BASE="${1:-http://localhost/school360}"
TMP="$(mktemp -d)"; fail=0

login() { local jar="$TMP/$1.jar" tok
  tok=$(curl -s -c "$jar" -b "$jar" "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -c "$jar" -b "$jar" --data-urlencode "_csrf=$tok" --data-urlencode "username=$1" --data-urlencode "password=$2" "$BASE/login"; echo "$jar"; }
tok() { curl -s -b "$1" "$BASE/${2:-app}" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
# post JAR PATH field=value... ; prints the flash message shown on the page we land on
post() { local jar=$1 path=$2; shift 2; local t; t=$(tok "$jar")
  local args=(--data-urlencode "_csrf=$t"); for kv in "$@"; do args+=(--data-urlencode "$kv"); done
  curl -s -L -b "$jar" -c "$jar" -e "$BASE/$path" "${args[@]}" "$BASE/$path" > "$TMP/out.html"
  if grep -qiE "<b>(Warning|Notice|Fatal)|Undefined (index|variable|array key)|Uncaught" "$TMP/out.html"; then echo "  PHPERR"; grep -oiE "(Warning|Notice|Fatal error|Undefined|Uncaught)[^<]{0,240}" "$TMP/out.html" | head -3; fail=1; fi
  grep -oE 'class="alert alert-(ok|error|info)"[^>]*>[^<]*' "$TMP/out.html" | head -2 | sed 's/.*">/  → /'; }
expect() { grep -q "$1" "$TMP/out.html" && echo "  ✓ $2" || { echo "  ✕ $2"; fail=1; }; }
sql() { /c/xampp/mysql/bin/mysql -uroot -N "${DB_NAME:-gh_school360}" -e "$1" | tr -d "\015"; }

PID=$(sql "SELECT p.id FROM pupils p WHERE p.status='Active' ORDER BY p.id LIMIT 1")
REF="MM$(date +%s)"
B=$(login bursar school123); A=$(login accountant school123); H=$(login head school123); T=$(login teacher school123); AD=$(login admin school123)

echo "1. Bursar: cash payment"
post "$B" app/finance do=pay pupil_id=$PID amount=10.00 method=Cash; expect "Payment received" "cash receipt issued"
echo "2. Bursar: MoMo payment goes Pending"
post "$B" app/finance do=pay pupil_id=$PID amount=20.00 "method=MTN Mobile Money" reference=$REF; expect "Pending" "MoMo pending"
MID=$(sql "SELECT id FROM payments WHERE reference='$REF'")
echo "3. Duplicate reference refused"
post "$B" app/finance do=pay pupil_id=$PID amount=20.00 "method=MTN Mobile Money" reference=$REF; expect "already used" "duplicate blocked"
echo "4. Bursar cannot verify own payment (permission)"
post "$B" app/finance/$MID do=verify ok=1; [ "$(sql "SELECT status FROM payments WHERE id=$MID")" = "Pending" ] && echo "  ✓ still pending" || { echo "  ✕ verified by bursar"; fail=1; }
echo "5. Accountant verifies"
post "$A" app/finance/$MID do=verify ok=1; [ "$(sql "SELECT status FROM payments WHERE id=$MID")" = "Manually Verified" ] && echo "  ✓ verified" || { echo "  ✕ not verified"; fail=1; }
echo "6. Bursar closes the day; accountant approves"
post "$B" app/finance do=close cdate=$(date +%F) counted=10.00 note=test; CID=$(sql "SELECT id FROM closings ORDER BY id DESC LIMIT 1")
post "$A" app/finance/$CID do=approve_closing; [ "$(sql "SELECT status FROM closings WHERE id=$CID")" = "Approved" ] && echo "  ✓ closing approved" || { echo "  ✕ closing"; fail=1; }
echo "7. Expense by bursar → Pending → accountant approves"
post "$B" app/finance do=expense edate=$(date +%F) "category=Utilities (ECG/Water)" description="ECG prepaid" amount=150 method=Cash reference=PV/T/$(date +%s); XID=$(sql "SELECT id FROM expenses ORDER BY id DESC LIMIT 1")
post "$A" app/finance/$XID do=decide_expense ok=1; [ "$(sql "SELECT status FROM expenses WHERE id=$XID")" = "Approved" ] && echo "  ✓ expense approved" || { echo "  ✕ expense"; fail=1; }
echo "8. Debtor reminder SMS"
post "$B" app/finance do=remind_all; expect "Fee reminder queued" "reminders queued to all debtors"
echo "9. Head: bulk message (auto-approved for head)"
post "$H" app/communication do=send channel=SMS audience=class class_id=4 "body=Test notice from tests" category=General; expect "Message sent" "message sent"
echo "10. Teacher: large message needs approval; head approves"
post "$T" app/communication do=send channel=SMS audience=all "body=Whole school notice" category=General; expect "approval" "awaiting approval"
MSG=$(sql "SELECT id FROM messages ORDER BY id DESC LIMIT 1")
post "$H" app/communication/$MSG do=approve ok=1; [ "$(sql "SELECT status FROM messages WHERE id=$MSG")" = "Sent" ] && echo "  ✓ approved & sent" || { echo "  ✕ approval"; fail=1; }
echo "11. Teacher: welfare concern; welfare officer acts"
post "$T" app/welfare do=report pupil_id=$PID type=Welfare "category=Behaviour" occurred_on=$(date +%F) risk=Low "concern=Test concern text"
WID=$(sql "SELECT id FROM welfare_cases ORDER BY id DESC LIMIT 1"); W=$(login welfare school123)
post "$W" app/welfare/$WID do=act "action_text=Spoke with pupil" "status=Under Review"; [ "$(sql "SELECT status FROM welfare_cases WHERE id=$WID")" = "Under Review" ] && echo "  ✓ case moved" || { echo "  ✕ case"; fail=1; }
echo "12. Nurse: clinic visit"
N=$(login nurse school123); post "$N" app/health do=visit pupil_id=$PID complaint=Headache action_taken="Rested 30 min" outcome="Returned to class" notify=1; expect "Visit recorded" "visit saved"
echo "13. Admin: event + website post"
post "$AD" app/events do=save "title=Test Excursion" kind=Excursion start_date=$(date -d '+20 days' +%F) audience="Whole school" is_public=1 needs_consent=1 cost=50; expect "Event saved" "event saved"
post "$AD" app/website do=post "title=Test news $(date +%s)" category=News status=Published "body=Hello Ghana"; expect "Post saved" "post saved"
echo "14. Librarian: lend + return"
L=$(login librarian school123); BK=$(sql "SELECT id FROM books ORDER BY id LIMIT 1"); LP=$(sql "SELECT id FROM pupils WHERE status='Active' AND id NOT IN (SELECT borrower_id FROM loans WHERE returned_on IS NULL) LIMIT 1")
post "$L" app/library do=lend book_id=$BK borrower_type=pupil pupil_id=$LP; LID=$(sql "SELECT id FROM loans ORDER BY id DESC LIMIT 1")
post "$L" app/library/$LID do=return condition=Good; [ -n "$(sql "SELECT returned_on FROM loans WHERE id=$LID")" ] && echo "  ✓ returned" || { echo "  ✕ loan"; fail=1; }
echo "15. Inventory OUT movement"
post "$B" app/inventory/1 do=move dir=OUT qty=1 note=test
echo "16. Super: create user, reset password, settings rules"
post "$AD" app/users do=create username=testclerk$RANDOM role=bursar name="Test Clerk"; expect "Temporary password" "user created"
post "$AD" app/settings do=rules ca_max=50 ca_weight=40 ex_max=100 ex_weight=50 promo_min_average=40 promo_min_attendance=70 promo_conditional_band=8 chronic_threshold_pct=85 sibling_discount_pct=5 mass_approval_threshold=20 library_loan_days=14 library_max_loans=2; expect "must add up to 100" "weights validated"
echo "17. Parent: MoMo via portal sandbox + consent"
P=$(login 0244000001 parent123); KID=$(curl -s -b "$P" "$BASE/portal" | grep -o 'portal/child/[0-9]*' | head -1 | grep -o '[0-9]*$')
post "$P" "portal/child/$KID?tab=fees" do=pay amount=5.00 "network=MTN Mobile Money" wallet=0244000001; expect "Approve payment" "sandbox prompt shown"
TOKEN=$(sql "SELECT provider_token FROM payments WHERE channel='Portal' ORDER BY id DESC LIMIT 1")
post "$P" "pay/sandbox/$TOKEN" decision=approve; expect "received" "portal payment successful"
EV=$(sql "SELECT id FROM events WHERE needs_consent=1 AND start_date>=CURDATE() ORDER BY id DESC LIMIT 1")
post "$P" "portal/child/$KID?tab=events" do=consent event_id=$EV decision=Yes; expect "response has been recorded" "consent saved"
echo "18. Parent cannot reach another child's receipt"
OTHER=$(sql "SELECT py.id FROM payments py WHERE py.pupil_id NOT IN (SELECT pg.pupil_id FROM pupil_guardians pg JOIN users u ON u.guardian_id=pg.guardian_id WHERE u.username='0244000001') LIMIT 1")
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$P" "$BASE/print/receipt/$OTHER"); [ "$code" = 403 ] && echo "  ✓ 403" || { echo "  ✕ got $code"; fail=1; }
echo "19. CSRF: post without token is refused"
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$B" --data "do=pay&pupil_id=$PID&amount=1&method=Cash" "$BASE/app/finance"); [ "$code" = 403 ] && echo "  ✓ 403" || { echo "  ✕ got $code"; fail=1; }
echo "20. Audit chain intact"
curl -s -b "$AD" "$BASE/app/audit?verify=1" | grep -q "Chain intact" && echo "  ✓ intact" || { echo "  ✕ chain"; fail=1; }

rm -rf "$TMP"; [ $fail = 0 ] && echo "FLOWS OK" || { echo "FLOWS FAILED"; exit 1; }

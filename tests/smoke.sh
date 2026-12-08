#!/usr/bin/env bash
# Smoke test: sign in as each role and request every page; report non-200s and PHP notices/warnings.
# Usage: bash tests/smoke.sh [base-url]
BASE="${1:-http://localhost/school360}"
TMP="$(mktemp -d)"
fail=0

login() { # $1 user $2 password -> cookie jar path
  local jar="$TMP/$1.jar"
  local tok
  tok=$(curl -s -c "$jar" -b "$jar" "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -c "$jar" -b "$jar" --data-urlencode "_csrf=$tok" --data-urlencode "username=$1" --data-urlencode "password=$2" "$BASE/login"
  echo "$jar"
}

check() { # $1 jar $2 path $3 label
  local out="$TMP/page.html" code
  code=$(curl -s -o "$out" -w "%{http_code}" -b "$1" "$BASE/$2")
  if grep -qiE "(Warning|Notice|Deprecated|Fatal error|Uncaught|Stack trace)</b>:|<b>(Warning|Notice|Deprecated|Fatal)</b>|Undefined (index|variable|array key)" "$out"; then
    echo "PHPERR $3 $2"; grep -oiE "(Warning|Notice|Deprecated|Fatal error|Undefined)[^<]{0,220}" "$out" | head -3; fail=1
  elif [ "$code" != "200" ]; then
    echo "HTTP$code $3 $2"; grep -o '<pre[^>]*>[^<]*' "$out" | head -5; fail=1
  fi
}

STAFF_PAGES="app app/notifications app/admissions app/admissions?new=1 app/admissions/1 app/pupils app/pupils?new=1 app/pupils/1 app/pupils/1?tab=guardians app/pupils/1?tab=attendance app/pupils/1?tab=results app/pupils/1?tab=fees app/pupils/1?tab=health app/pupils/1?tab=welfare app/guardians app/guardians/1 app/exits
app/academics app/academics?tab=subjects app/academics?tab=levels app/timetable app/timetable?view=teacher app/lessons app/attendance app/attendance?tab=summary app/attendance?tab=corrections app/assessments app/assessments?tab=review app/assessments/1 app/reportcards app/promotion
app/finance app/finance?tab=collect app/finance?tab=collect&pupil=1 app/finance?tab=payments app/finance?tab=invoices app/finance/1?tab=invoices app/finance?tab=verify app/finance?tab=debtors app/finance?tab=structure app/finance?tab=scholarships app/finance?tab=closing app/finance?tab=expenses
app/communication app/communication?tab=history app/communication?tab=outbox app/communication?tab=templates app/communication?tab=compose&tpl=pta app/events app/events?new=1 app/events/1 app/website app/website?tab=enquiries app/website/1
app/health app/health?tab=conditions app/health?tab=nhis app/health?tab=immunisation app/welfare app/welfare?new=1 app/welfare/1 app/staff app/staff?tab=licences app/staff?tab=leave app/staff/1 app/staff?new=1
app/transport app/transport?route=1 app/library app/library?tab=history app/library?tab=catalogue app/inventory app/inventory/1 app/reports app/settings app/settings?tab=calendar app/settings?tab=rules app/settings?tab=grading app/users app/audit app/audit?verify=1
app/finance?tab=overview app/finance?tab=payments app/finance?tab=invoices app/finance?tab=structure app/finance?tab=debtors app/finance?tab=discounts app/finance?tab=closing app/finance?tab=recon app/finance?tab=expenses app/finance?tab=payments&receipt=1 app/finance?tab=payments&reverse=1 app/finance?tab=invoices&inv=1 app/finance?tab=collect&pupil=5 app/health?tab=due app/health?tab=visits app/health?tab=imm app/health?tab=meds app/health?tab=alerts app/health?tab=stats app/health?tab=supplies app/health?tab=nhis&log=1 app/health?tab=due&log=7 app/attendance?tab=take app/attendance?tab=daily app/attendance?tab=summary app/attendance?tab=requests app/attendance?tab=late app/attendance?tab=staff app/attendance?tab=register app/timetable?tab=teacher app/timetable?tab=subs app/timetable?tab=periods app/assessments?tab=broadsheet app/assessments?tab=analysis app/assessments?tab=ecd app/assessments?tab=exams&go=1 app/academics?tab=topics app/academics?tab=topics&lv=9&sb=1 app/academics?tab=grading app/academics?tab=workload app/staff?tab=dir app/staff?tab=lic app/staff?tab=lic&log=1 app/staff?tab=leave app/staff?tab=licences app?dq=last7 app?dq=lastm&cw=attClass&cq=last30 app?dq=custom&df=2026-11-30&dt=2026-10-01 app?cw=cash&cq=year app?cw=dq&cq=thism app?cw=myTT&cq=today app?cw=events&cq=last30 app?cw=attClass&cq=page app?dq=term app/birthdays app/birthdays?q=lastm app/birthdays?q=year&g=Staff app/birthdays?q=custom&from=2026-12-20&to=2026-12-01 app/documents app/documents?category=Policy&q=fire app/pupils/1?tab=docs app/idcards app/idcards?tab=cards app/idcards?class=4&card=Issued app/staffcards app/staffcards?tab=cards app/admissions?rq=last7 app/finance?tab=payments&rq=thism app/audit?rq=custom&rf=2026-12-31&rt=2026-09-01 app/staff?tab=leave&rq=term app/events?rq=lastm app/library?tab=history&rq=year app/documents?rq=bogus&rf=x app/notifications app/admissions?rq=all app/events?tab=calendar app/events?tab=calendar&m=2027-01 app/events?tab=calendar&m=bogus app/events?tab=all app/events?tab=houses app/events?tab=houses&house=1 app/events?tab=clubs app/events?tab=clubs&club=2 app/events?tab=clubs&export=clubs
print/report?pupil=1 print/report?class=4 print/receipt/1 print/invoice/1 print/statement/1 print/idcards?class=4 print/staffcards"

echo "== super (admin) =="
J=$(login admin school123)
for p in $STAFF_PAGES; do check "$J" "$p" admin; done

for r in head bursar accountant teacher maths nurse welfare librarian transport auditor coordinator office proprietor; do
  echo "== $r =="
  J=$(login $r school123)
  for p in app app/pupils app/attendance app/assessments app/reportcards app/promotion app/finance app/finance?tab=verify app/communication app/health app/welfare app/staff app/library app/inventory app/transport app/reports app/settings app/audit app/events app/birthdays app/documents app/idcards app/staffcards; do
    code=$(curl -s -o "$TMP/p.html" -w "%{http_code}" -b "$J" "$BASE/$p")
    if grep -qiE "<b>(Warning|Notice|Deprecated|Fatal)[^<]*</b>:|Undefined (index|variable|array key)|Uncaught" "$TMP/p.html"; then echo "PHPERR $r $p"; grep -oiE "(Warning|Notice|Fatal error|Undefined|Uncaught)[^<]{0,220}" "$TMP/p.html" | head -3; fail=1; fi
    case "$code" in 200|403) ;; *) echo "HTTP$code $r $p"; fail=1;; esac
  done
done

echo "== parent =="
J=$(login 0244000001 parent123)
check "$J" portal parent
kid=$(curl -s -b "$J" "$BASE/portal" | grep -o 'portal/child/[0-9]*' | head -1 | grep -o '[0-9]*$')
for t in overview results attendance fees homework events; do check "$J" "portal/child/$kid?tab=$t" parent; done
check "$J" "print/statement/$kid" parent
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$J" "$BASE/app"); echo "parent -> /app: $code (expect 302/403)"
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$J" "$BASE/portal/child/2"); echo "parent -> other child: $code (expect 404 unless own)"

echo "== pupil =="
J=$(login pupil pupil123)
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$J" "$BASE/portal"); echo "pupil /portal: $code (expect 302 to own page)"
pk=$(curl -s -o /dev/null -w "%{redirect_url}" -b "$J" "$BASE/portal" | grep -o '[0-9]*$')
for t in overview results attendance homework events; do check "$J" "portal/child/$pk?tab=$t" pupil; done

rm -rf "$TMP"
[ $fail = 0 ] && echo "SMOKE OK" || { echo "SMOKE FAILED"; exit 1; }

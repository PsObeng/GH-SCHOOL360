#!/usr/bin/env bash
# Teaching & learning write flows over HTTP (changes demo data: reinstall afterwards).
BASE="${1:-http://localhost/school360}"
TMP="$(mktemp -d)"; fail=0
login() { local jar="$TMP/$1.jar" tok
  tok=$(curl -s -c "$jar" -b "$jar" "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -c "$jar" -b "$jar" --data-urlencode "_csrf=$tok" --data-urlencode "username=$1" --data-urlencode "password=$2" "$BASE/login"; echo "$jar"; }
tok() { curl -s -b "$1" "$BASE/app" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
post() { local jar=$1 path=$2; shift 2; local t; t=$(tok "$jar"); local args=(--data-urlencode "_csrf=$t"); for kv in "$@"; do args+=(--data-urlencode "$kv"); done
  curl -s -L -b "$jar" -c "$jar" -e "$BASE/$path" "${args[@]}" "$BASE/$path" > "$TMP/out.html"
  if grep -qiE "<b>(Warning|Notice|Fatal)|Undefined (index|variable|array key)|Uncaught" "$TMP/out.html"; then echo "  PHPERR"; grep -oiE "(Warning|Notice|Fatal error|Undefined|Uncaught)[^<]{0,240}" "$TMP/out.html" | head -3; fail=1; fi
  grep -oE 'class="alert alert-(ok|error|info)"[^>]*>[^<]*' "$TMP/out.html" | head -2 | sed 's/.*">/  → /'; }
sql() { /c/xampp/mysql/bin/mysql -uroot -N "${DB_NAME:-gh_school360}" -e "$1" | tr -d "\015"; }
ok() { if [ "$1" = "$2" ]; then echo "  ✓ $3"; else echo "  ✕ $3 (got '$1', want '$2')"; fail=1; fi; }

T=$(login teacher school123); M=$(login maths school123); H=$(login head school123)
CLS=$(sql "SELECT c.id FROM classes c JOIN users u ON u.staff_id=c.teacher_id WHERE u.username='teacher' LIMIT 1")
# re-take the class's most recent register (removed first) so the test is repeatable
DAY=$(sql "SELECT MAX(rdate) FROM registers WHERE class_id=$CLS")
sql "DELETE c FROM att_corrections c JOIN registers r ON r.id=c.register_id WHERE r.class_id=$CLS AND r.rdate='$DAY'; DELETE m FROM register_marks m JOIN registers r ON r.id=m.register_id WHERE r.class_id=$CLS AND r.rdate='$DAY'; DELETE FROM registers WHERE class_id=$CLS AND rdate='$DAY'"

echo "1. Class teacher submits a register for $DAY"
args=(do=submit class_id=$CLS date=$DAY); i=0
for p in $(sql "SELECT id FROM pupils WHERE class_id=$CLS AND status='Active'"); do i=$((i+1)); m=P; [ $i = 2 ] && m=A; args+=("m[$p]=$m"); done
post "$T" "app/attendance?class=$CLS&date=$DAY" "${args[@]}"
ok "$(sql "SELECT COUNT(*) FROM registers WHERE class_id=$CLS AND rdate='$DAY'")" 1 "register saved"
echo "2. Future date refused"
post "$T" "app/attendance" do=submit class_id=$CLS date=$(date -d '+7 days' +%F) "m[1]=P"
echo "3. Correction request → head approves"
REG=$(sql "SELECT id FROM registers WHERE class_id=$CLS AND rdate='$DAY'"); AP=$(sql "SELECT pupil_id FROM register_marks WHERE register_id=$REG AND mark='A' LIMIT 1")
post "$T" app/attendance do=correct register_id=$REG pupil_id=$AP to=E "reason=Hospital visit, note brought"
CR=$(sql "SELECT id FROM att_corrections ORDER BY id DESC LIMIT 1")
post "$H" app/attendance/$CR do=decide ok=1
ok "$(sql "SELECT mark FROM register_marks WHERE register_id=$REG AND pupil_id=$AP")" E "mark corrected to Excused"

echo "4. Subject teacher enters marks and submits"
read SH SUSER <<<"$(sql "SELECT ms.id, u.username FROM mark_sheets ms JOIN timetable t ON t.class_id=ms.class_id AND t.subject_id=ms.subject_id JOIN users u ON u.staff_id=t.teacher_id AND u.role IN ('teacher','subject') WHERE ms.status='Draft' LIMIT 1")"
M=$(login "$SUSER" school123); echo "  as $SUSER, sheet $SH"
if [ -z "$SH" ]; then echo "  (no draft sheet for maths — skipped)"; else
  read SCLS STERM <<<"$(sql "SELECT class_id, term_id FROM mark_sheets WHERE id=$SH")"
  args=(do=submit); for p in $(sql "SELECT p.id FROM pupils p JOIN enrolments e ON e.pupil_id=p.id AND e.class_id=$SCLS JOIN terms t ON t.year_id=e.year_id AND t.id=$STERM"); do args+=("ca[$p]=$((RANDOM%40+10))" "ex[$p]=$((RANDOM%60+40))"); done
  # an out-of-range score is refused, nothing is saved, and the typed entries come back flagged
  P1=$(sql "SELECT p.id FROM pupils p JOIN enrolments e ON e.pupil_id=p.id AND e.class_id=$SCLS JOIN terms t ON t.year_id=e.year_id AND t.id=$STERM LIMIT 1")
  post "$M" app/assessments/$SH do=save "ca[$P1]=33" "ex[$P1]=120"
  ok "$(grep -c "name=\"ex\[$P1\]\" value=\"120\" aria-invalid=\"true\"" "$TMP/out.html")" 1 "out-of-range entry kept and flagged"
  ok "$(sql "SELECT COUNT(*) FROM marks WHERE sheet_id=$SH AND pupil_id=$P1 AND ex=120")" 0 "out-of-range score not saved"
  post "$M" app/assessments/$SH "${args[@]}"
  ok "$(sql "SELECT status FROM mark_sheets WHERE id=$SH")" "Teacher Submitted" "sheet submitted"
  echo "6. Head reviews → approves → publishes"
  for to in Reviewed Approved Published; do post "$H" app/assessments/$SH do=advance to=$to; done
  ok "$(sql "SELECT status FROM mark_sheets WHERE id=$SH")" Published "sheet published"
  echo "7. Published marks change only through an amendment"
  PP=$(sql "SELECT pupil_id FROM marks WHERE sheet_id=$SH LIMIT 1")
  post "$H" app/assessments/$SH do=amend pupil_id=$PP comp=ca value=45 "reason=Re-marked script after parent query"
  ok "$(sql "SELECT ROUND(ca) FROM marks WHERE sheet_id=$SH AND pupil_id=$PP")" 45 "amended CA = 45"
fi

echo "8. Report cards: remarks + publish a ready class"
RC=$(sql "SELECT c.id FROM classes c WHERE NOT EXISTS (SELECT 1 FROM subject_levels sl JOIN subjects s ON s.id=sl.subject_id AND s.examinable=1 AND s.active=1 WHERE sl.level_id=c.level_id AND NOT EXISTS (SELECT 1 FROM mark_sheets m WHERE m.class_id=c.id AND m.subject_id=s.id AND m.term_id=(SELECT v FROM settings WHERE k='current_term_id') AND m.status IN ('Published','Locked'))) AND EXISTS (SELECT 1 FROM pupils p WHERE p.class_id=c.id AND NOT EXISTS (SELECT 1 FROM report_cards r WHERE r.pupil_id=p.id AND r.status='Published' AND r.term_id=(SELECT v FROM settings WHERE k='current_term_id'))) LIMIT 1")
if [ -n "$RC" ]; then post "$H" "app/reportcards?class=$RC" do=publish; else echo "  (no unpublished ready class — publish already covered by seed)"; fi
post "$H" "app/reportcards?class=4" do=remarks "rc[$(sql "SELECT id FROM pupils WHERE class_id=4 AND status='Active' LIMIT 1")][teacher_comment]=Good progress" "rc[$(sql "SELECT id FROM pupils WHERE class_id=4 AND status='Active' LIMIT 1")][conduct]=Good"

echo "9. Promotion: calculate for P4 (previous year closed → use current)"
YID=$(sql "SELECT v FROM settings WHERE k='current_year_id'")
post "$H" "app/promotion?class=$CLS&year=$YID" do=calculate
ok "$([ "$(sql "SELECT COUNT(*) FROM promotions WHERE class_id=$CLS AND year_id=$YID")" -gt 0 ] && echo yes)" yes "recommendations created"
post "$T" "app/promotion?class=$CLS&year=$YID" do=bulk "to=Teacher Recommended"

echo "10. Homework posted by teacher"
SUB=$(sql "SELECT subject_id FROM timetable WHERE class_id=$CLS LIMIT 1")
post "$T" app/lessons do=create class_id=$CLS subject_id=$SUB kind=Homework "title=Read chapter 3" set_on=$(date +%F) due_on=$(date -d '+3 days' +%F)

rm -rf "$TMP"; [ $fail = 0 ] && echo "ACADEMIC OK" || { echo "ACADEMIC FAILED"; exit 1; }

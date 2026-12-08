<?php
declare(strict_types=1);

/* The row of cylinder KPIs that heads every module page in the specification
   (UI.kpi inside .kgrid.krow.k8). page_kpis() gathers each page's figures, kpi_row() draws them.
   A card is [colour, label, value, sub-line, link|null]; colour is wine|green|gold|red|info|muted. */

function kpi_row(array $cards, string $cls = 'kgrid krow k8', int $max = 8, string $style = ''): string
{
    $cards = array_values(array_filter($cards));
    if (!$cards) return '';
    $out = '<div class="' . $cls . '"' . ($style ? ' style="' . $style . '"' : '') . '>';
    foreach (array_slice($cards, 0, $max) as $c) {
        [$col, $label, $value, $sub, $href] = array_pad($c, 5, null);
        $vl = mb_strlen((string) $value);
        // glass cylinder (as GH-Starlink 360): a coloured liquid fills it relative to the largest figure in the row (assets/js/app.js)
        $vh = e((string) $value); if (preg_match('/^(-?)GH₵\s*(.+)$/u', (string) $value, $mm)) $vh = '<span class="cur">GH₵</span>' . e($mm[1] . $mm[2]);
        $inner = '<span class="liq" aria-hidden="true"></span><div class="l">' . e($label) . '</div><div class="v' . ($vl > 12 ? ' xlong' : ($vl > 9 ? ' long' : '')) . '">' . $vh . '</div><div class="s">' . e((string) $sub) . '</div>';
        $out .= $href ? '<a class="kpi ' . $col . '" href="' . e($href) . '">' . $inner . '</a>' : '<div class="kpi ' . $col . '">' . $inner . '</div>';
    }
    return $out . '</div>';
}

function page_kpis(string $page): string
{
    $t = current_term();
    $tid = (int) ($t['id'] ?? 0);
    $scope = scope_sql('class_id');
    $n = fn(string $sql, array $p = []) => (int) val($sql, $p);
    $c = [];
    switch ($page) {
        case 'pupils':
            $act = $n("SELECT COUNT(*) FROM pupils WHERE status='Active' AND $scope");
            $f = $n("SELECT COUNT(*) FROM pupils WHERE status='Active' AND sex='F' AND $scope");
            $early = $n("SELECT COUNT(*) FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE p.status='Active' AND l.stage IN ('Creche','Nursery','KG') AND " . scope_sql('p.class_id'));
            $c[] = ['green', 'Active pupils', number_format($act), $f . ' girls · ' . ($act - $f) . ' boys'];
            $c[] = ['wine', 'Girls', $f, pct($f, $act) . '% of active'];
            $c[] = ['info', 'Boys', $act - $f, pct($act - $f, $act) . '% of active'];
            $c[] = ['gold', 'Creche – KG', $early, 'early years'];
            $c[] = ['green', 'Primary – JHS', $act - $early, 'basic school'];
            if (can('fin.view')) { $d = Finance::debtors(); $c[] = ['red', 'Owing fees', count($d), ghs(array_sum(array_column($d, 'balance'))) . ' outstanding', url('app/finance?tab=debtors')]; }
            break;
        case 'admissions':
            $cnt = array_column(rows('SELECT status, COUNT(*) n FROM applications GROUP BY status'), 'n', 'status');
            $all = array_sum($cnt);
            foreach ([['info', 'Submitted'], ['wine', 'Under Review'], ['gold', 'Interview Scheduled'], ['green', 'Offer Sent'], ['green', 'Offer Accepted'], ['muted', 'Waitlisted'], ['green', 'Enrolled'], ['red', 'Rejected']] as [$col, $s])
                $c[] = [$col, $s, (int) ($cnt[$s] ?? 0), $all ? pct((int) ($cnt[$s] ?? 0), $all) . '% of all' : '', url('app/admissions?status=' . rawurlencode($s))];
            break;

        case 'guardians':
            $g = $n("SELECT COUNT(DISTINCT pg.guardian_id) FROM pupil_guardians pg JOIN pupils p ON p.id=pg.pupil_id WHERE p.status='Active' AND " . scope_sql('p.class_id'));
            $all = max(1, $n('SELECT COUNT(*) FROM guardians'));
            $noPortal = $n('SELECT COUNT(*) FROM guardians g WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.guardian_id=g.id)');
            $c[] = ['green', 'Guardians', number_format($g), 'linked to visible pupils'];
            $c[] = ['wine', 'Families with 2+', $n("SELECT COUNT(*) FROM (SELECT pg.guardian_id FROM pupil_guardians pg JOIN pupils p ON p.id=pg.pupil_id WHERE p.status='Active' GROUP BY pg.guardian_id HAVING COUNT(*)>1) x"), 'sibling discount eligible'];
            $c[] = ['red', 'Invalid phone numbers', $n("SELECT COUNT(*) FROM guardians WHERE phone IS NULL OR phone NOT REGEXP '^0[2-5][0-9]{8}$'"), 'SMS will fail'];
            $c[] = ['gold', 'No portal account', number_format($noPortal), pct($noPortal, $all) . '% of all'];
            $c[] = ['red', 'Restricted contacts', $n('SELECT COUNT(*) FROM pupil_guardians WHERE restricted=1'), 'collection / access limited'];
            if (can('fin.view')) {
                $d = Finance::debtors(); $fam = [];
                $prim = array_column(rows('SELECT pupil_id, guardian_id FROM pupil_guardians WHERE is_primary=1'), 'guardian_id', 'pupil_id');
                foreach ($d as $x) $fam[$prim[$x['id']] ?? 'p' . $x['id']] = true;
                $c[] = ['wine', 'Families owing fees', count($fam), ghs((int) array_sum(array_column($d, 'balance'))) . ' in all', url('app/finance?tab=debtors')];
            }
            break;
        case 'academics':
            $cls = $n('SELECT COUNT(*) FROM classes WHERE active=1');
            $pup = $n("SELECT COUNT(*) FROM pupils WHERE status='Active'");
            $f = $n("SELECT COUNT(*) FROM pupils WHERE status='Active' AND sex='F'");
            $core = $n('SELECT COUNT(*) FROM subjects WHERE active=1 AND is_core=1'); $subs = $n('SELECT COUNT(*) FROM subjects WHERE active=1');
            $tch = $n("SELECT COUNT(*) FROM staff WHERE status<>'Left' AND (job_title LIKE '%Teacher%' OR job_title LIKE '%Caregiver%')");
            $over = $n("SELECT COUNT(*) FROM classes c WHERE c.active=1 AND c.capacity>0 AND (SELECT COUNT(*) FROM pupils p WHERE p.class_id=c.id AND p.status='Active') >= c.capacity");
            $noT = $n('SELECT COUNT(*) FROM classes WHERE active=1 AND teacher_id IS NULL');
            $c[] = ['wine', 'Classes & streams', $cls, $n('SELECT COUNT(DISTINCT l.stage) FROM classes c JOIN levels l ON l.id=c.level_id WHERE c.active=1') . ' stages'];
            $c[] = ['green', 'Learners on roll', number_format($pup), $f . ' girls · ' . ($pup - $f) . ' boys'];
            $c[] = ['info', 'Average class size', $cls ? round($pup / $cls) : '—', 'pupils per stream'];
            $c[] = [$over ? 'red' : 'green', 'At / over capacity', $over, 'of ' . $cls . ' streams'];
            $c[] = [$noT ? 'gold' : 'green', 'No class teacher', $noT, $noT ? 'classes to assign' : 'all assigned'];
            $c[] = ['wine', 'Subjects', $subs, $core . ' core · ' . ($subs - $core) . ' elective'];
            $c[] = ['gold', 'Curriculum topics', $n('SELECT COUNT(*) FROM curriculum_topics'), $n('SELECT COUNT(DISTINCT subject_id) FROM curriculum_topics') . ' subjects mapped', url('app/academics?tab=topics')];
            $c[] = ['info', 'Teaching staff', $tch, $tch ? round($n('SELECT COUNT(*) FROM timetable WHERE teacher_id IS NOT NULL') / $tch) . ' periods avg' : ''];
            break;
        case 'timetable':
            $slots = $n('SELECT COUNT(*) FROM (SELECT DISTINCT day, period FROM timetable) x');
            $basic = $n("SELECT COUNT(*) FROM classes c JOIN levels l ON l.id=c.level_id WHERE c.active=1 AND l.stage IN ('Primary','JHS')");
            $done = $n('SELECT COUNT(DISTINCT class_id) FROM timetable');
            $per = $n('SELECT COUNT(*) FROM timetable');
            $tch = $n("SELECT COUNT(*) FROM staff WHERE status<>'Left' AND (job_title LIKE '%Teacher%' OR job_title LIKE '%Caregiver%')");
            $grid = $slots * $done;
            $loads = rows("SELECT t.teacher_id, COUNT(*) n, CONCAT(s.title,' ',s.first_name,' ',s.last_name) name FROM timetable t JOIN staff s ON s.id=t.teacher_id GROUP BY t.teacher_id ORDER BY n DESC");
            $c[] = ['wine', 'Periods scheduled', $per, $slots . ' slots per class'];
            $c[] = ['green', 'Classes timetabled', $done . ' / ' . $basic, 'excludes early years'];
            $c[] = ['info', 'Teachers on the grid', count($loads), 'of ' . $tch . ' teaching staff'];
            $c[] = ['gold', 'Free slots', max(0, $grid - $per), pct(max(0, $grid - $per), max(1, $grid)) . '% of the grid'];
            $clash = $n('SELECT COUNT(*) FROM (SELECT teacher_id FROM timetable WHERE teacher_id IS NOT NULL GROUP BY teacher_id, day, period HAVING COUNT(*)>1) x');
            $c[] = [$clash ? 'red' : 'green', 'Clashes', $clash, $clash ? 'teacher double-booked' : 'none detected'];
            $c[] = ['red', 'Overloaded teachers', count(array_filter($loads, fn($l) => (int) $l['n'] > 30)), 'above 30 periods'];
            if ($loads) $c[] = ['muted', 'Heaviest load', (int) $loads[0]['n'], $loads[0]['name']];
            break;
        case 'lessons':
            $c[] = ['wine', 'Homework running', $n("SELECT COUNT(*) FROM homework WHERE $scope AND due_on >= CURDATE()"), $n("SELECT COUNT(*) FROM homework WHERE $scope") . ' set in total'];
            $c[] = ['gold', 'Due this week', $n("SELECT COUNT(*) FROM homework WHERE $scope AND due_on BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY"), 'next 7 days'];
            $c[] = ['green', 'Published', $n("SELECT COUNT(*) FROM homework WHERE $scope AND status='Published'"), 'on the parent portal'];
            $c[] = ['info', 'Set this term', $n("SELECT COUNT(*) FROM homework WHERE $scope" . ($t ? ' AND set_on >= ?' : ''), $t ? [$t['start_date']] : []), $t ? ($t['name'] ?? '') : ''];
            break;
        case 'attendance':
            // the latest day with registers (today once a register is in), as the specification does
            $day = (string) (val('SELECT MAX(rdate) FROM registers r WHERE rdate <= CURDATE() AND ' . scope_sql('r.class_id')) ?: today());
            $s = Attendance::dayStats($day, $scope);
            $cls = $n('SELECT COUNT(*) FROM classes WHERE active=1 AND ' . scope_sql('id'));
            $miss = count(Attendance::missingRegisters(today()));
            $c[] = [$s['pct'] !== null && $s['pct'] < 90 ? 'gold' : 'green', 'Attendance rate', $s['pct'] !== null ? $s['pct'] . '%' : '—', fdate($day, 'd M Y')];
            $c[] = ['green', 'Present', $s['P'], 'of ' . $s['total'] . ' marks'];
            $c[] = ['red', 'Absent', $s['A'], 'unexcused'];
            $c[] = ['gold', 'Late', $s['L'], 'after ' . school('late_after', '07:45')];
            $c[] = ['info', 'Excused', $s['E'], 'approved absence'];
            if (can('att.correct') || can('pup.all')) $c[] = [$miss ? 'red' : 'green', 'Registers missing', $miss, is_school_day(today()) ? 'of ' . $cls . ' classes' : 'not a school day'];
            if (can('att.correct')) $c[] = ['wine', 'Corrections pending', $n("SELECT COUNT(*) FROM att_corrections WHERE status='Pending'"), 'awaiting approval', url('app/attendance?tab=corrections')];
            if ($tid) {
                $sc = class_scope(); $ch = Attendance::chronic($tid);
                if ($sc !== null) { $ids = array_map('intval', array_column(rows('SELECT id FROM pupils WHERE ' . scope_sql('class_id')), 'id')); $ch = array_filter($ch, fn($r) => in_array((int) $r['id'], $ids, true)); }
                $c[] = ['red', 'Chronic absentees', count($ch), 'below ' . school('chronic_threshold_pct', 85) . '% this term', url('app/attendance?tab=summary')];
            }
            break;
        case 'assessments':
            $tid = input_int('term', $tid);
            $tn = $tid ? term_name($tid) : '';
            $cnt = array_column(rows("SELECT status, COUNT(*) n FROM mark_sheets WHERE term_id=? AND $scope GROUP BY status", [$tid]), 'n', 'status');
            $sheets = array_sum($cnt);
            $expected = $n("SELECT COUNT(*) FROM classes c JOIN subject_levels sl ON sl.level_id=c.level_id JOIN subjects s ON s.id=sl.subject_id AND s.active=1 AND s.examinable=1 WHERE c.active=1 AND " . scope_sql('c.id'));
            $slots = $n("SELECT COUNT(*) FROM mark_sheets ms JOIN pupils p ON p.class_id=ms.class_id AND p.status='Active' WHERE ms.term_id=? AND " . scope_sql('ms.class_id'), [$tid]);
            $filled = $n("SELECT COUNT(*) FROM marks m JOIN mark_sheets ms ON ms.id=m.sheet_id WHERE ms.term_id=? AND (m.ca IS NOT NULL OR m.ex IS NOT NULL) AND " . scope_sql('ms.class_id'), [$tid]);
            $c[] = ['wine', 'Mark sheets', $sheets, $tn];
            $c[] = ['muted', 'Not started', max(0, $expected - $sheets), 'of ' . $expected . ' expected'];
            $c[] = ['gold', 'In draft', (int) ($cnt['Draft'] ?? 0), 'teachers entering marks'];
            $c[] = ['info', 'Awaiting review', (int) ($cnt['Teacher Submitted'] ?? 0), 'academic review'];
            $c[] = ['wine', 'Awaiting approval', (int) ($cnt['Reviewed'] ?? 0) + (int) ($cnt['Approved'] ?? 0), 'headteacher'];
            $c[] = ['green', 'Published', (int) ($cnt['Published'] ?? 0), 'visible to parents'];
            $c[] = ['red', 'Locked', (int) ($cnt['Locked'] ?? 0), 'amendment needs a reason'];
            $c[] = ['info', 'Marks entered', pct($filled, max(1, $slots)) . '%', number_format($filled) . ' of ' . number_format($slots) . ' slots'];
            break;
        case 'reportcards':
            // the class and term chosen on the page (the controller defaults to the first class in scope)
            $tid = input_int('term', $tid);
            $sc = class_scope();
            $first = array_values(array_filter(all_classes(), fn($x) => $sc === null || in_array((int) $x['id'], $sc, true)));
            $cid = input_int('class', (int) ($first[0]['id'] ?? 0));
            $cname = (string) val('SELECT name FROM classes WHERE id=?', [$cid]);
            $act = $n("SELECT COUNT(*) FROM pupils WHERE status='Active' AND class_id=?", [$cid]);
            $pub = $n("SELECT COUNT(*) FROM report_cards WHERE term_id=? AND class_id=? AND status='Published'", [$tid, $cid]);
            $c[] = ['green', 'Pupils', $act, 'in ' . $cname];
            $c[] = ['wine', 'Published', $pub, pct($pub, $act) . '% of the class'];
            $c[] = ['gold', 'Awaiting publication', max(0, $act - $pub), 'not yet released'];
            $avg = val("SELECT ROUND(AVG(average),1) FROM report_cards WHERE term_id=? AND class_id=? AND status='Published'", [$tid, $cid]);
            $c[] = ['info', 'Class average', $avg !== null ? $avg . '%' : '—', 'published cards'];
            $c[] = ['red', 'Teacher comments due', $n("SELECT COUNT(*) FROM report_cards WHERE term_id=? AND class_id=? AND (teacher_comment IS NULL OR teacher_comment='')", [$tid, $cid]), 'cards without one'];
            $c[] = ['red', 'Head comments due', $n("SELECT COUNT(*) FROM report_cards WHERE term_id=? AND class_id=? AND (head_comment IS NULL OR head_comment='')", [$tid, $cid]), 'cards without one'];
            $tatt = val('SELECT ROUND(SUM(att_present)/NULLIF(SUM(att_days),0)*100,1) FROM report_cards WHERE term_id=? AND class_id=?', [$tid, $cid]);
            $c[] = ['green', 'Term attendance', $tatt !== null ? $tatt . '%' : '—', 'present or late'];
            break;

        case 'promotion':
            $y = current_year_id();
            $yn = (string) val('SELECT name FROM academic_years WHERE id=?', [$y]);
            $st = array_column(rows("SELECT status, COUNT(*) n FROM promotions WHERE year_id=? AND $scope GROUP BY status", [$y]), 'n', 'status');
            $rec = array_column(rows("SELECT COALESCE(decision, teacher_rec, system_rec) r, COUNT(*) n FROM promotions WHERE year_id=? AND $scope GROUP BY r", [$y]), 'n', 'r');
            $c[] = ['wine', 'Pupils calculated', array_sum($st), $yn];
            $c[] = ['green', 'Promote', (int) ($rec['Promote'] ?? 0), 'meets policy'];
            $c[] = ['gold', 'Conditional', (int) ($rec['Conditional Promote'] ?? 0), 'within the band'];
            $c[] = ['red', 'Repeat', (int) ($rec['Repeat'] ?? 0), 'below minimum'];
            $c[] = ['info', 'Completing', (int) ($rec['Complete'] ?? 0), 'final year'];
            $c[] = ['muted', 'Awaiting teacher', (int) ($st['Calculated'] ?? 0), 'recommendation'];
            $c[] = ['gold', 'Awaiting head', (int) ($st['Teacher Recommended'] ?? 0) + (int) ($st['Reviewed'] ?? 0), 'approval'];
            $c[] = ['green', 'Applied', (int) ($st['Applied'] ?? 0), 'next-year enrolment made'];
            break;
        case 'communication':
            $sent = $n("SELECT COUNT(*) FROM outbox WHERE status='Sent'"); $fail = $n("SELECT COUNT(*) FROM outbox WHERE status='Failed'");
            $parts = (int) val("SELECT COALESCE(SUM(CEIL(CHAR_LENGTH(body)/160)),0) FROM outbox WHERE channel='SMS' AND DATE_FORMAT(created_at,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')");
            $c[] = ['green', 'Messages sent', $n("SELECT COUNT(*) FROM messages WHERE status='Sent'"), number_format($n('SELECT COUNT(*) FROM outbox')) . ' deliveries'];
            $c[] = ['gold', 'Awaiting approval', $n("SELECT COUNT(*) FROM messages WHERE status='Awaiting Approval'"), 'large audiences'];
            $c[] = ['wine', 'Queued', $n("SELECT COUNT(*) FROM outbox WHERE status='Queued'"), 'still to go out'];
            $c[] = ['red', 'Failed', $fail, $fail ? 'retry available' : 'none'];
            $c[] = ['info', 'Delivery rate', ($sent + $fail) ? pct($sent, $sent + $fail) . '%' : '—', 'all channels'];
            $c[] = ['muted', 'SMS parts', number_format($parts), 'billed this month'];
            $c[] = ['red', 'Unreachable', $n("SELECT COUNT(*) FROM pupils p WHERE p.status='Active' AND NOT EXISTS (SELECT 1 FROM pupil_guardians pg JOIN guardians g ON g.id=pg.guardian_id WHERE pg.pupil_id=p.id AND g.phone REGEXP '^0[2-5][0-9]{8}$')"), 'pupils · no usable number'];
            break;
        case 'website':
            $c[] = ['green', 'Published posts', $n("SELECT COUNT(*) FROM posts WHERE status='Published'"), 'news and notices'];
            $c[] = ['muted', 'Drafts', $n("SELECT COUNT(*) FROM posts WHERE status<>'Published'"), 'not yet public'];
            $c[] = ['red', 'New enquiries', $n("SELECT COUNT(*) FROM enquiries WHERE status='New'"), 'to answer', url('app/website?tab=enquiries')];
            $c[] = ['info', 'Enquiries', $n('SELECT COUNT(*) FROM enquiries'), 'all time'];
            $c[] = ['wine', 'Online applications', $n("SELECT COUNT(*) FROM applications WHERE source='Online'"), 'through the website'];
            break;

        case 'health':
            $c[] = ['wine', 'Visits today', $n('SELECT COUNT(*) FROM clinic_visits WHERE DATE(vdate)=CURDATE()'), 'sick bay'];
            $c[] = ['info', 'Visits this month', $n("SELECT COUNT(*) FROM clinic_visits WHERE DATE_FORMAT(vdate,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')"), $n("SELECT COUNT(*) FROM clinic_visits WHERE outcome='Referred to hospital' AND DATE_FORMAT(vdate,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')") . ' referred'];
            $c[] = ['red', 'Medical alerts', $n("SELECT COUNT(*) FROM health_profiles h JOIN pupils p ON p.id=h.pupil_id WHERE p.status='Active' AND (COALESCE(h.allergies,'')<>'' OR COALESCE(h.conditions,'')<>'')"), 'allergies & conditions'];
            $c[] = ['gold', 'Under-5s immunisation', count(Imm::children()), 'children tracked (GHS EPI)', url('app/health?tab=imm')];
            $c[] = ['red', 'NHIS not active', $n("SELECT COUNT(*) FROM pupils p LEFT JOIN health_profiles h ON h.pupil_id=p.id WHERE p.status='Active' AND (h.nhis_expiry IS NULL OR h.nhis_expiry < CURDATE())"), 'remind parents to renew', url('app/health?tab=nhis')];
            $c[] = ['green', 'Medication plans', $n('SELECT COUNT(*) FROM med_plans WHERE CURDATE() BETWEEN from_date AND to_date'), 'active', url('app/health?tab=meds')];
            break;
        case 'welfare':
            [$w, $wp] = Welfare::visibleSql(current_user());
            $c[] = ['wine', 'Open cases', $n("SELECT COUNT(*) FROM welfare_cases w WHERE w.status<>'Closed' AND $w", $wp), 'you can see'];
            $c[] = ['red', 'High risk', $n("SELECT COUNT(*) FROM welfare_cases w WHERE w.status<>'Closed' AND w.risk='High' AND $w", $wp), 'restricted'];
            $c[] = ['gold', 'Follow-up', $n("SELECT COUNT(*) FROM welfare_cases w WHERE w.status='Follow-up' AND $w", $wp), 'awaiting review'];
            $c[] = ['green', 'Closed', $n("SELECT COUNT(*) FROM welfare_cases w WHERE w.status='Closed' AND $w", $wp), 'resolved'];
            break;

        case 'staff':
            $act = $n("SELECT COUNT(*) FROM staff WHERE status<>'Left'");
            $tch = $n("SELECT COUNT(*) FROM staff WHERE status<>'Left' AND (job_title LIKE '%Teacher%' OR job_title LIKE '%Caregiver%')");
            $pup = $n("SELECT COUNT(*) FROM pupils WHERE status='Active'");
            $c[] = ['green', 'Active staff', $act, $tch . ' teaching · ' . ($act - $tch) . ' support'];
            $c[] = ['info', 'Pupil–teacher ratio', $tch ? '1 : ' . round($pup / $tch) : '—', 'all levels'];
            $c[] = ['red', 'Licence expired', $n("SELECT COUNT(*) FROM staff WHERE status<>'Left' AND licence_expiry < CURDATE()"), 'may not take a class', url('app/staff?tab=licences')];
            $c[] = ['gold', 'Expiring soon', $n("SELECT COUNT(*) FROM staff WHERE status<>'Left' AND licence_expiry BETWEEN CURDATE() AND CURDATE() + INTERVAL 90 DAY"), 'NTC, within 90 days', url('app/staff?tab=licences')];
            $c[] = ['muted', 'No licence', $n("SELECT COUNT(*) FROM staff WHERE status<>'Left' AND (ntc_licence IS NULL OR ntc_licence='') AND job_title LIKE '%Teacher%'"), 'teaching staff on file'];
            $c[] = ['wine', 'Leave pending', $n("SELECT COUNT(*) FROM staff_leave WHERE status='Pending'"), 'awaiting approval', url('app/staff?tab=leave')];
            $c[] = ['gold', 'On leave', $n("SELECT COUNT(*) FROM staff WHERE status='On Leave'"), 'today'];
            $c[] = ['red', 'Record gaps', $n("SELECT COUNT(*) FROM staff WHERE status<>'Left' AND (COALESCE(phone,'')='' OR COALESCE(ssnit_no,'')='' OR (job_title LIKE '%Teacher%' AND COALESCE(ntc_licence,'')=''))"), 'mobile · NTC · SSNIT'];
            break;
        case 'transport':
            $c[] = ['green', 'Pupils on transport', $n("SELECT COUNT(*) FROM pupils WHERE status='Active' AND route_id IS NOT NULL"), 'school bus users'];
            $c[] = ['wine', 'Routes', $n('SELECT COUNT(*) FROM routes WHERE active=1'), 'active'];
            $c[] = ['info', 'Vehicles', $n("SELECT COUNT(*) FROM vehicles WHERE status='Active'"), 'in service'];
            $c[] = ['red', 'Compliance due', $n("SELECT COUNT(*) FROM vehicles WHERE LEAST(COALESCE(insurance_expiry,'9999-12-31'), COALESCE(roadworthy_expiry,'9999-12-31'), COALESCE(next_service,'9999-12-31')) <= CURDATE() + INTERVAL 30 DAY"), 'within 30 days'];
            break;

        case 'library':
            $c[] = ['wine', 'Titles', $n('SELECT COUNT(*) FROM books'), $n('SELECT COALESCE(SUM(copies),0) FROM books') . ' copies'];
            $c[] = ['info', 'On loan', $n('SELECT COUNT(*) FROM loans WHERE returned_on IS NULL'), 'borrowed now'];
            $c[] = ['red', 'Overdue', $n('SELECT COUNT(*) FROM loans WHERE returned_on IS NULL AND due_on < CURDATE()'), 'past the due date'];
            $c[] = ['gold', 'Lost / damaged', $n('SELECT COALESCE(SUM(lost_damaged),0) FROM books'), 'copies written off'];
            break;

        case 'inventory':
            $st = ['In Stock' => 0, 'Low' => 0, 'Out of Stock' => 0];
            foreach (rows('SELECT * FROM stock_items') as $it) $st[Inventory::status($it)]++;
            $mi = $n("SELECT COUNT(*) FROM stock_moves WHERE direction='IN' AND DATE_FORMAT(mdate,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')");
            $mo = $n("SELECT COUNT(*) FROM stock_moves WHERE direction='OUT' AND DATE_FORMAT(mdate,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')");
            $c[] = ['wine', 'Items', array_sum($st), $n('SELECT COUNT(DISTINCT category) FROM stock_items') . ' categories'];
            $c[] = ['green', 'In stock', $st['In Stock'], 'above minimum'];
            $c[] = ['gold', 'Low stock', $st['Low'], 'at or below minimum'];
            $c[] = ['red', 'Out of stock', $st['Out of Stock'], 'reorder now'];
            $c[] = ['info', 'Movements this month', $mi + $mo, $mi . ' in · ' . $mo . ' out'];
            break;
        case 'finance':
            // follows the term chosen on the page
            if ($pick = input_int('term', 0)) { $t = row('SELECT * FROM terms WHERE id=?', [$pick]) ?: $t; $tid = (int) ($t['id'] ?? 0); }
            if (!$tid) break;
            $f = Finance::termSummary($tid);
            $exp = $n("SELECT COALESCE(SUM(amount_p),0) FROM expenses WHERE status='Approved' AND edate BETWEEN ? AND ?", [$t['start_date'], $t['end_date']]);
            $c[] = ['wine', 'Billed this term', ghs($f['billed']), $n("SELECT COUNT(*) FROM invoices WHERE term_id=? AND status<>'Cancelled'", [$tid]) . ' invoices'];
            $c[] = ['green', 'Collected', ghs($f['collected']), $f['rate'] . '% collection rate'];
            $c[] = ['red', 'Outstanding (term)', ghs($f['outstanding']), 'due ' . fdate($t['fee_due'] ?? $t['end_date'])];
            // arrears: what is still unpaid on invoices of earlier terms
            $arr = 0; $arrPupils = [];
            foreach (rows("SELECT i.id, i.pupil_id FROM invoices i JOIN terms x ON x.id=i.term_id WHERE i.status<>'Cancelled' AND x.start_date < ?", [$t['start_date']]) as $iv) {
                $due = Finance::invoiceTotal((int) $iv['id']) - Finance::paidOn((int) $iv['id']);
                if ($due > 0) { $arr += $due; $arrPupils[$iv['pupil_id']] = true; }
            }
            $c[] = ['gold', 'Arrears from past terms', ghs($arr), count($arrPupils) . ' pupils'];
            $c[] = ['red', 'Expenses (term)', ghs($exp), 'approved vouchers'];
            $c[] = ['green', 'Net position (term)', ghs($f['collected'] - $exp), 'collected − expenses'];
            $c[] = ['gold', 'Pending MoMo', $n("SELECT COUNT(*) FROM payments WHERE status='Pending'"), 'awaiting verification', url('app/finance?tab=verify')];
            $c[] = ['muted', 'Reversed / refunded', $n("SELECT COUNT(*) FROM payments WHERE status='Reversed' OR kind='refund'"), 'this year'];
            break;

        case 'audit':
            $wk = 'occurred_at >= NOW() - INTERVAL 7 DAY';
            $c[] = ['wine', 'Events (7 days)', number_format($n("SELECT COUNT(*) FROM audit_events WHERE $wk")), number_format($n('SELECT COUNT(*) FROM audit_events')) . ' total'];
            $c[] = ['red', 'Failed logins', $n("SELECT COUNT(*) FROM audit_events WHERE action='login-failed' AND $wk"), 'last 7 days'];
            $c[] = ['gold', 'Financial amendments', $n("SELECT COUNT(*) FROM audit_events WHERE entity='payments' AND action IN ('reverse','refund','verify') AND $wk"), 'reversals, refunds, credits'];
            $c[] = ['info', 'Result amendments', $n('SELECT COUNT(*) FROM mark_amendments WHERE at >= NOW() - INTERVAL 7 DAY'), 'after publication'];
            $c[] = ['wine', 'Permission changes', $n("SELECT COUNT(*) FROM audit_events WHERE entity='users' AND action IN ('role','update','create','deactivate','reset') AND $wk"), 'accounts & roles'];
            $c[] = ['muted', 'Exports', $n("SELECT COUNT(*) FROM audit_events WHERE action IN ('export','download') AND $wk"), 'data leaving the system'];
            $c[] = ['red', 'Sensitive record views', $n("SELECT COUNT(*) FROM audit_events WHERE action='view' AND $wk"), 'health, welfare, reports'];
            $c[] = ['green', 'Chain', number_format($n('SELECT COUNT(*) FROM audit_events')), 'hash-linked entries'];
            break;
    }
    return kpi_row($c);
}

/** Put a block straight after the page's head (.page-h / .phead), or at the top if it has none. */
function after_page_head(string $html, string $block, string $inside = ''): string
{
    if ($block === '' && $inside === '') return $html;
    if (!preg_match('/<div class="(page-h|phead)">/', $html, $m, PREG_OFFSET_CAPTURE)) return $block . $html;
    $depth = 0; $pos = $m[0][1];
    while (preg_match('#<(/?)div(?=[\s>])[^>]*>#', $html, $t, PREG_OFFSET_CAPTURE, $pos)) {
        $depth += $t[1][0] === '/' ? -1 : 1;
        $pos = $t[0][1] + strlen($t[0][0]);
        // $inside rides in the heading row itself (before its closing tag); $block follows the heading
        if ($depth === 0) return substr($html, 0, $t[0][1]) . $inside . $t[0][0] . $block . substr($html, $pos);
    }
    return $inside . $block . $html;
}

/** Dialogs marked data-add="label" get an opening button in the page head's action row (the specification's "+ Add …" buttons). */
function add_dialog_buttons(string $html): string
{
    if (!preg_match_all('#<div class="dlg" id="([\w-]+)"[^>]*?data-add="([^"]*)"#', $html, $mm, PREG_SET_ORDER)) return $html;
    $btns = '';
    foreach ($mm as $m) $btns .= '<button type="button" class="btn pri" data-dlg="' . $m[1] . '">' . $m[2] . '</button>';
    $block = '<div class="row dlg-acts">' . $btns . '</div>';
    if (!preg_match('/<div class="(page-h|phead)">/', $html, $m, PREG_OFFSET_CAPTURE)) return $block . $html;
    $depth = 0; $pos = $m[0][1];
    while (preg_match('#<(/?)div(?=[\s>])[^>]*>#', $html, $t, PREG_OFFSET_CAPTURE, $pos)) {
        $depth += $t[1][0] === '/' ? -1 : 1;
        $pos = $t[0][1] + strlen($t[0][0]);
        if ($depth === 0) return substr($html, 0, $t[0][1]) . $block . substr($html, $t[0][1]);
    }
    return $html;
}

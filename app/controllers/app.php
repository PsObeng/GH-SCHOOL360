<?php
/** Staff webapp: navigation, page dispatcher, dashboard, notifications. */

function app_nav(): array
{
    // groups, order, titles and icons follow the specification's NAV
    $g = [
        'Overview' => [['app', 'Dashboard', '▦', 'dash.view'], ['app/notifications', 'Notifications', '🔔', 'dash.view']],
        'Finance' => [['app/finance', 'Fees & Finance', '💰', 'fin.view']],
        'Pupils' => [['app/admissions', 'Admissions', '📝', 'adm.view'], ['app/pupils', 'Pupils', '🧒', 'pup.view'], ['app/idcards', 'ID Cards', '🪪', 'pup.all'], ['app/guardians', 'Parents & Guardians', '👨‍👩‍👧', 'grd.view'], ['app/exits', 'Transfers & Withdrawals', '🚪', 'exit.manage']],
        'Teaching & Learning' => [['app/academics', 'Classes & Curriculum', '🏫', 'aca.view'], ['app/timetable', 'Timetable', '🗓', 'tt.view'], ['app/lessons', 'Lessons & Homework', '📘', 'les.edit'], ['app/attendance', 'Attendance', '✅', 'att.view'], ['app/assessments', 'Assessments', '✏️', 'ass.view'], ['app/reportcards', 'Report Cards', '📄', 'rc.view'], ['app/promotion', 'Promotion', '⬆️', 'pro.view']],
        'Community' => [['app/birthdays', 'Birthdays', '🎂', 'com.view'], ['app/communication', 'Communication', '📣', 'com.view'], ['app/events', 'Events & Activities', '🎉', 'evt.view'], ['app/website', 'Website & Enquiries', '🌐', 'web.edit']],
        'Health & Welfare' => [['app/health', 'Health & Clinic', '⚕️', 'hlt.view'], ['app/welfare', 'Welfare & Safeguarding', '🛡', 'welfare.menu']],
        'Operations' => [['app/staff', 'Staff', '👩‍🏫', 'staff.view'], ['app/staffcards', 'ID Cards', '🪪', 'staff.view'], ['app/transport', 'Transport', '🚌', 'trn.view'], ['app/library', 'Library', '📚', 'lib.view'], ['app/inventory', 'Inventory & Assets', '📦', 'inv.view'], ['app/documents', 'Documents', '📁', 'doc.view']],
        'Administration' => [['app/reports', 'Reports', '📊', 'rep.view'], ['app/settings', 'Settings', '⚙️', 'set.view'], ['app/users', 'Users & Roles', '🔐', 'usr.manage'], ['app/audit', 'Audit & Security', '🧾', 'aud.view']],
    ];
    $out = [];
    foreach ($g as $name => $items) {
        $out[$name] = [];
        foreach ($items as [$p, $l, $i, $perm]) {
            $ok = $perm === 'welfare.menu' ? can_any(['wel.view', 'saf.manage', 'att.take', 'hlt.edit']) : can($perm);
            if ($ok) $out[$name][] = [$p, $l, $i];
        }
    }
    return $out;
}

/** Counts shown on the menu, as in the specification's App.badges(). */
function app_badges(): array
{
    $u = current_user(); $b = [];
    $tid = (int) (current_term()['id'] ?? 0);
    if (can('adm.decide')) $b['app/admissions'] = (int) val("SELECT COUNT(*) FROM applications WHERE status IN ('Submitted','Under Review','Interview Scheduled')");
    if (can_any(['ass.review', 'ass.approve'])) $b['app/assessments'] = (int) val('SELECT COUNT(*) FROM mark_sheets WHERE term_id=? AND status IN (' . (can('ass.approve') ? "'Teacher Submitted','Reviewed','Approved'" : "'Teacher Submitted'") . ')', [$tid]);
    if (can('fin.approve')) $b['app/finance'] = (int) val("SELECT (SELECT COUNT(*) FROM payments WHERE status='Pending') + (SELECT COUNT(*) FROM closings WHERE status='Pending') + (SELECT COUNT(*) FROM scholarships WHERE status='Pending')");
    if (can('com.approve')) $b['app/communication'] = (int) val("SELECT COUNT(*) FROM messages WHERE status='Awaiting Approval'");
    if (can('att.correct')) $b['app/attendance'] = (int) val("SELECT COUNT(*) FROM att_corrections WHERE status='Pending'");
    if (can_any(['wel.view', 'saf.manage'])) { [$w, $p] = Welfare::visibleSql($u); $b['app/welfare'] = (int) val("SELECT COUNT(*) FROM welfare_cases w WHERE w.status<>'Closed' AND $w", $p); }
    $b['app/notifications'] = Messaging::unread($u);
    return array_filter($b);
}

function app_page(string $name, ?string $id = null): void
{
    require_staff();
    $fn = 'page_' . $name;
    if (!function_exists($fn)) not_found();
    $fn($id === null ? null : (int) $id);
}

function app_dashboard(): void
{
    $u = need('dash.view');
    $t = current_term();
    $tid = (int) ($t['id'] ?? 0);
    $scope = class_scope();
    $ssql = scope_sql('class_id');
    $pw = dash_page();
    $from = $pw['from']; $to = $pw['to'];
    $oneDay = $from === $to;
    $winDays = dash_days($from, $to) + 1;
    $win = $oneDay ? fdate($from, 'd M Y') : $winDays . ' days';
    $OK = "status IN ('Successful','Manually Verified')";
    $d = ['t' => $t, 'u' => $u, 'pw' => $pw, 'scope' => $scope];
    $cards = []; $strip = [];

    /* ---- the strip of facts that answer "what is today?" ---- */
    $wk = $t ? max(1, intdiv(dash_days($t['start_date'], today()), 7) + 1) : 0;
    $strip[] = ['p1', '📅', e(fdate(today(), 'd M Y')) . ($t ? ' · <b>week ' . $wk . '</b> of ' . e(term_name($tid)) : '')];
    $strip[] = is_school_day(today()) ? ['p3', '🏫', 'School day'] : ['p4', '🌴', 'Not a school day'];

    /* ---- pupils & attendance ---- */
    $pupils = (int) val("SELECT COUNT(*) FROM pupils WHERE status='Active' AND $ssql");
    $girls = (int) val("SELECT COUNT(*) FROM pupils WHERE status='Active' AND sex='F' AND $ssql");
    if (can('pup.view')) $cards[] = ['green', $scope === null ? 'Active pupils' : 'Pupils in my classes', number_format($pupils), $girls . ' girls · ' . ($pupils - $girls) . ' boys', url('app/pupils')];
    if (can('att.view')) {
        $rsc = str_replace('class_id', 'r.class_id', $ssql);
        $a = row("SELECT SUM(m.mark='P') p, SUM(m.mark='A') a, SUM(m.mark='L') l, SUM(m.mark='E') x FROM registers r JOIN register_marks m ON m.register_id=r.id WHERE " . dash_in('r.rdate', $pw) . " AND $rsc");
        $tot = (int) $a['p'] + (int) $a['a'] + (int) $a['l'] + (int) $a['x'];
        $wp = $tot ? pct((int) $a['p'] + (int) $a['l'], $tot) : null;
        $cards[] = [$wp === null ? 'muted' : ($wp >= 90 ? 'green' : 'gold'), 'Attendance · ' . $win, $wp === null ? '—' : $wp . '%', ((int) $a['p'] + (int) $a['l']) . ' present · ' . (int) $a['a'] . ' absent · ' . (int) $a['x'] . ' excused', url('app/attendance?tab=summary')];
        $cls = rows('SELECT c.id, c.name FROM classes c JOIN levels l ON l.id=c.level_id WHERE c.active=1 AND ' . scope_sql('c.id') . ' ORDER BY l.ord, c.name');
        if (is_school_day(today())) {
            $miss = array_filter(Attendance::missingRegisters(today()), fn($c) => $scope === null || in_array((int) $c['id'], $scope, true));
            $withPupils = array_filter($cls, fn($c) => (int) val("SELECT COUNT(*) FROM pupils WHERE class_id=? AND status='Active'", [$c['id']]) > 0);
            $cards[] = [$miss ? 'red' : 'green', 'Registers not yet taken', count($miss), 'of ' . count($cls) . ' classes today', url('app/attendance')];
            $strip[] = [$miss ? 'p5' : 'p3', $miss ? '🔴' : '🟢', 'Registers <b>' . (count($withPupils) - count($miss)) . '/' . count($cls) . '</b> taken'];
            $d['missingRegs'] = array_values($miss);
        }
        $chronic = $tid ? array_filter(Attendance::chronic($tid), fn($x) => $scope === null || in_array((int) val('SELECT class_id FROM pupils WHERE id=?', [$x['id']]), $scope, true)) : [];
        $cards[] = [$chronic ? 'red' : 'green', 'Chronic absence alerts', count($chronic), 'below ' . school('chronic_threshold_pct', 85) . '% — whole term', url('app/attendance?tab=summary')];
    }

    /* ---- money ---- */
    $fin = can('dash.finance') && can('fin.view');
    if ($fin && $tid) {
        $fs = Finance::termSummary($tid);
        $cards[] = ['gold', 'Fees collected (term)', dash_money($fs['collected']), $fs['rate'] . '% of ' . ghs($fs['billed']), url('app/finance')];
        $debt = Finance::debtors();
        $d['debt'] = $debt;
        $cards[] = ['red', 'Outstanding balances', dash_money(array_sum(array_column($debt, 'balance'))), count($debt) . ' pupils owing', url('app/finance?tab=debtors')];
        $wp2 = row("SELECT COUNT(*) n, COALESCE(SUM(amount_p),0) s FROM payments WHERE kind='payment' AND $OK AND " . dash_in('pay_date', $pw));
        $cards[] = ['green', 'Collected · ' . $win, dash_money($wp2['s']), (int) $wp2['n'] . ' receipt(s)', url('app/finance?tab=payments')];
        $we = row("SELECT COUNT(*) n, COALESCE(SUM(amount_p),0) s FROM expenses WHERE status<>'Rejected' AND " . dash_in('edate', $pw));
        $cards[] = ['red', 'Spent · ' . $win, dash_money($we['s']), (int) $we['n'] . ' voucher(s)', url('app/finance?tab=expenses')];
        $pv = row("SELECT COUNT(*) n, COALESCE(SUM(amount_p),0) s FROM payments WHERE status='Pending'");
        $cards[] = [$pv['n'] ? 'gold' : 'green', 'MoMo awaiting verification', (int) $pv['n'], ghs($pv['s']), url('app/finance?tab=verify')];
        $today = (int) val("SELECT COALESCE(SUM(amount_p),0) FROM payments WHERE pay_date=CURDATE() AND kind='payment' AND $OK");
        $strip[] = ['p4', '💰', 'Collected today <b>' . e(dash_money($today)) . '</b>'];
    }
    if (can('adm.view')) $cards[] = ['info', 'Open applications', (int) val("SELECT COUNT(*) FROM applications WHERE status IN ('Submitted','Under Review','Interview Scheduled','Changes Requested')"), (int) val("SELECT COUNT(*) FROM applications WHERE status='Offer Accepted'") . ' accepted, awaiting enrolment', url('app/admissions')];
    if (can('ass.view') && $tid) {
        $sc = str_replace('class_id', 'ms.class_id', $ssql);
        $pub = (int) val("SELECT COUNT(*) FROM mark_sheets ms WHERE ms.term_id=? AND ms.status IN ('Published','Locked') AND $sc", [$tid]);
        $cards[] = $scope === null
            ? ['info', 'Mark sheets awaiting action', (int) val("SELECT COUNT(*) FROM mark_sheets WHERE term_id=? AND status IN ('Teacher Submitted','Reviewed','Approved')", [$tid]), $pub . ' published', url('app/assessments')]
            : ['info', 'My mark sheets in draft', (int) val("SELECT COUNT(*) FROM mark_sheets ms WHERE ms.term_id=? AND ms.status='Draft' AND $sc", [$tid]), $pub . ' published', url('app/assessments')];
    }
    if (can('staff.view')) {
        $act = (int) val("SELECT COUNT(*) FROM staff WHERE status='Active'");
        $off = (int) val("SELECT COUNT(DISTINCT l.staff_id) FROM staff_leave l JOIN staff s ON s.id=l.staff_id AND s.status='Active' WHERE l.status='Approved' AND CURDATE() BETWEEN l.from_date AND l.to_date");
        $cards[] = ['green', 'Staff present', ($act - $off) . '/' . $act, $off . ' absent / on leave', url('app/staff?tab=leave')];
        $strip[] = ['p2', '👩‍🏫', 'Staff at post <b>' . ($act - $off) . '/' . $act . '</b>'];
    }
    if (can_any(['wel.view', 'saf.manage'])) {
        [$w, $wpar] = Welfare::visibleSql($u);
        $wr = row("SELECT COUNT(*) n, COALESCE(SUM(w.risk='High'),0) h FROM welfare_cases w WHERE w.status<>'Closed' AND $w", $wpar);
        $cards[] = ['red', 'Welfare / safeguarding (open)', (int) $wr['n'], (int) $wr['h'] . ' high risk — restricted', url('app/welfare')];
    }
    if (can('hlt.view')) {
        $cv = row("SELECT COUNT(*) n, COALESCE(SUM(outcome='Referred to hospital'),0) r FROM clinic_visits WHERE " . dash_in('vdate', $pw));
        $cards[] = ['info', 'Clinic visits · ' . $win, (int) $cv['n'], (int) $cv['r'] . ' referred', url('app/health')];
    }
    if (can('inv.view')) { $low = 0; foreach (rows('SELECT * FROM stock_items') as $it) if (Inventory::status($it) !== 'In Stock') $low++; $cards[] = [$low ? 'gold' : 'green', 'Low / out-of-stock items', $low, 'reorder needed', url('app/inventory')]; }
    if (can('lib.view')) { $od = (int) val('SELECT COUNT(*) FROM loans WHERE returned_on IS NULL AND due_on < CURDATE()'); $cards[] = [$od ? 'red' : 'green', 'Overdue library loans', $od, (int) val('SELECT COUNT(*) FROM loans WHERE returned_on IS NULL') . ' items on loan', url('app/library')]; }
    if (can('trn.view')) { $vc = (int) val("SELECT COUNT(*) FROM vehicles WHERE LEAST(COALESCE(insurance_expiry,'9999-12-31'), COALESCE(roadworthy_expiry,'9999-12-31'), COALESCE(next_service,'9999-12-31')) <= CURDATE() + INTERVAL 30 DAY"); $cards[] = [$vc ? 'red' : 'green', 'Vehicle compliance due', $vc, 'within 30 days', url('app/transport')]; }
    if (can('doc.view') || can('staff.edit')) {
        $ex = (int) val('SELECT COUNT(*) FROM documents WHERE expiry IS NOT NULL AND expiry <= CURDATE() + INTERVAL 60 DAY')
            + (int) val("SELECT COUNT(*) FROM staff s WHERE s.status<>'Left' AND s.licence_expiry IS NOT NULL AND s.licence_expiry <= CURDATE() + INTERVAL 60 DAY AND NOT EXISTS (SELECT 1 FROM documents d WHERE d.owner_type='staff' AND d.owner_id=s.id AND d.expiry IS NOT NULL AND d.expiry <= CURDATE() + INTERVAL 60 DAY)");
        $cards[] = [$ex ? 'gold' : 'green', 'Expiring documents', $ex, 'within 60 days', url('app/documents')];
    }

    /* ---- approvals: one card and one cylinder. Each line counts only what was raised inside the card's window ---- */
    $wA = dash_win('approvals');
    $appr = [];
    $add = function (string $sql, array $p, string $text, string $go, string $sec) use (&$appr) { $n = (int) val($sql, $p); if ($n) $appr[] = [$n, $text, $go, $sec]; };
    if (can('adm.decide')) $add("SELECT COUNT(*) FROM applications WHERE status IN ('Submitted','Under Review','Interview Scheduled') AND " . dash_in('created_at', $wA), [], 'admission application(s) awaiting decision', 'app/admissions', 'admissions');
    if (can('ass.approve') && $tid) $add("SELECT COUNT(*) FROM mark_sheets WHERE term_id=? AND status IN ('Reviewed','Approved') AND " . dash_in('updated_at', $wA), [$tid], 'mark sheet(s) ready for approval / publication', 'app/assessments', 'marks');
    if (can('ass.review') && $tid) $add("SELECT COUNT(*) FROM mark_sheets WHERE term_id=? AND status='Teacher Submitted' AND " . dash_in('updated_at', $wA), [$tid], 'mark sheet(s) awaiting moderation', 'app/assessments', 'marks');
    if (can('com.approve')) $add("SELECT COUNT(*) FROM messages WHERE status='Awaiting Approval' AND " . dash_in('created_at', $wA), [], 'mass message(s) awaiting approval', 'app/communication', 'messages');
    if (can('att.correct')) $add("SELECT COUNT(*) FROM att_corrections WHERE status='Pending' AND " . dash_in('created_at', $wA), [], 'attendance correction(s)', 'app/attendance?tab=corrections', 'registers');
    if (can('fin.approve')) {
        $add("SELECT COUNT(*) FROM payments WHERE status='Pending' AND " . dash_in('pay_date', $wA), [], 'mobile money payment(s) to verify', 'app/finance?tab=verify', 'finance');
        $add("SELECT COUNT(*) FROM scholarships WHERE status='Pending' AND " . dash_in('created_at', $wA), [], 'scholarship / discount request(s)', 'app/finance?tab=discounts', 'finance');
        $add("SELECT COUNT(*) FROM closings WHERE status='Pending' AND cashier_id<>? AND " . dash_in('cdate', $wA), [(int) $u['id']], 'cashier closing(s)', 'app/finance?tab=closing', 'finance');
    }
    if (can('staff.edit')) $add("SELECT COUNT(*) FROM staff_leave WHERE status='Pending' AND " . dash_in('from_date', $wA), [], 'staff leave request(s)', 'app/staff?tab=leave', 'staff');
    if ($appr) array_unshift($cards, ['red', 'Waiting on you', array_sum(array_column($appr, 0)), count($appr) . ' kind(s) of approval', '#waiting']);
    $d['appr'] = $appr; $d['wA'] = $wA;

    /* ---- birthdays ---- */
    if (can('com.view')) {
        $bt = Birthdays::today(); $bw = Birthdays::range(today(), date('Y-m-d', strtotime('+7 days')));
        $bpend = array_filter($bt, fn($r) => !$r['greeted']);
        if ($bt || $bw) $cards[] = [$bpend ? 'gold' : 'green', 'Birthdays today', count($bt), $bpend ? count($bpend) . ' still to greet' : ($bt ? 'all greeted' : count($bw) . ' in the next 7 days'), url('app/birthdays')];
        $wB = dash_win('bdays');
        $d['bdays'] = $wB['own'] ? Birthdays::range($wB['from'], $wB['to']) : $bw;
        $d['wB'] = $wB;
        if ($bt) $strip[] = ['p6', '🎂', '<b>' . count($bt) . '</b> birthday' . (count($bt) === 1 ? '' : 's') . ' today'];
    }

    /* ---- a teacher's own day ---- */
    if ($u['staff_id'] && can('att.take')) {
        $wTT = dash_win('myTT'); $ttDay = $wTT['own'] ? $wTT['to'] : today();
        $dow = (int) date('N', strtotime($ttDay));
        $d['tt'] = ['day' => $ttDay, 'rows' => $dow <= 5 ? rows('SELECT t.period, s.name AS subject, c.name AS class_name FROM timetable t JOIN subjects s ON s.id=t.subject_id JOIN classes c ON c.id=t.class_id WHERE t.teacher_id=? AND t.day=? ORDER BY t.period', [$u['staff_id'], $dow]) : []];
        $wMC = dash_win('myCls'); $regDay = $wMC['own'] ? $wMC['to'] : today();
        $mc = [];
        foreach ($scope ?? [] as $cid) {
            $c = row('SELECT * FROM classes WHERE id=?', [$cid]); if (!$c) continue;
            $c['size'] = (int) val("SELECT COUNT(*) FROM pupils WHERE class_id=? AND status='Active'", [$cid]);
            $c['reg'] = Attendance::register((int) $cid, $regDay);
            $mc[] = $c;
        }
        $d['myCls'] = ['day' => $regDay, 'rows' => $mc];
        $wHW = dash_win('myHw');
        $d['hw'] = ['w' => $wHW, 'rows' => rows('SELECT h.title, h.due_on, c.name AS class_name FROM homework h JOIN classes c ON c.id=h.class_id WHERE h.staff_id=? AND ' . ($wHW['own'] ? 'h.due_on BETWEEN ? AND ?' : 'h.due_on >= ?') . ' ORDER BY h.due_on', $wHW['own'] ? [$u['staff_id'], $wHW['from'], $wHW['to']] : [$u['staff_id'], today()])];
    }

    /* ================= charts ================= */
    $th = (float) school('chronic_threshold_pct', 85);
    $d['th'] = $th;
    if (can('att.view')) {
        $rsc = str_replace('class_id', 'r.class_id', $ssql);
        $w1 = dash_win($scope === null ? 'attTrend' : 'myTrend');
        $tr = array_reverse(rows("SELECT r.rdate, ROUND(SUM(m.mark IN ('P','L'))/COUNT(*)*100,1) pct FROM registers r JOIN register_marks m ON m.register_id=r.id WHERE " . dash_in('r.rdate', $w1) . " AND $rsc GROUP BY r.rdate ORDER BY r.rdate DESC LIMIT 40"));
        $d['trend'] = ['w' => $w1, 'rows' => $tr];
        $w2 = dash_win($scope === null ? 'attClass' : 'myClass');
        $cr = rows("SELECT c.id, c.name, s.title, s.first_name, s.last_name, COUNT(*) n, ROUND(SUM(m.mark IN ('P','L'))/COUNT(*)*100,1) pct FROM registers r JOIN register_marks m ON m.register_id=r.id JOIN classes c ON c.id=r.class_id LEFT JOIN staff s ON s.id=c.teacher_id WHERE " . dash_in('r.rdate', $w2) . " AND $rsc GROUP BY c.id ORDER BY pct, c.name");
        foreach ($cr as &$x) $x['teacher'] = $x['first_name'] ? staff_name($x) : '—';
        unset($x);
        $d['classAtt'] = ['w' => $w2, 'rows' => $cr];
    }
    if ($scope === null && can('pup.view')) {
        $rollAt = fn(string $dt, string $sel, string $grp) => rows("SELECT $sel, COUNT(*) n FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE p.admitted_on <= ? AND (p.status='Active' OR (p.exit_date IS NOT NULL AND p.exit_date > ?)) GROUP BY $grp ORDER BY MIN(l.ord)", [$dt, $dt]);
        $wX = dash_win('enrolMix'); $wY = dash_win('enrolLevel'); $wZ = dash_win('enrolYears');
        $d['mix'] = ['w' => $wX, 'rows' => array_column($rollAt($wX['to'], 'l.stage', 'l.stage'), 'n', 'stage')];
        $lv = array_column($rollAt($wY['to'], 'l.code', 'l.id'), 'n', 'code');
        $d['levels'] = ['w' => $wY, 'rows' => array_map(fn($l) => [$l['code'], (int) ($lv[$l['code']] ?? 0), dash_stage_color($l['stage'])], rows('SELECT code, stage FROM levels ORDER BY ord'))];
        $d['years'] = ['w' => $wZ, 'rows' => rows('SELECT y.name, (SELECT COUNT(*) FROM enrolments e WHERE e.year_id=y.id) n FROM academic_years y' . ($wZ['own'] ? ' WHERE y.start_date <= ? AND y.end_date >= ?' : '') . ' ORDER BY y.start_date', $wZ['own'] ? [$wZ['to'], $wZ['from']] : [])];
    }
    if ($fin && $tid) {
        $wf = dash_win('feeColl');
        $st = rows("SELECT l.stage, SUM(COALESCE(it.tot,0) - i.discount_p) b, SUM(COALESCE(py.s,0)) c FROM invoices i
            LEFT JOIN (SELECT invoice_id, SUM(amount_p) tot FROM invoice_items GROUP BY invoice_id) it ON it.invoice_id=i.id
            LEFT JOIN (SELECT invoice_id, SUM(amount_p) s FROM payments WHERE kind='payment' AND $OK GROUP BY invoice_id) py ON py.invoice_id=i.id
            JOIN pupils p ON p.id=i.pupil_id JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id
            WHERE i.status<>'Cancelled' AND " . dash_in('i.issued_on', $wf) . ' GROUP BY l.stage ORDER BY MIN(l.ord)');
        $d['fee'] = ['w' => $wf, 'rows' => $st, 'due' => $t['fee_due'] ? dash_days(today(), $t['fee_due']) : null];
        $wmo = dash_win('cash');
        $months = []; for ($i = 11; $i >= 0; $i--) $months[] = date('Y-m', strtotime(substr($wmo['to'], 0, 7) . "-01 -$i month"));
        $inc = array_column(rows("SELECT DATE_FORMAT(pay_date,'%Y-%m') m, SUM(IF(kind='refund',-amount_p,amount_p)) s FROM payments WHERE $OK AND pay_date >= ? AND pay_date < ? GROUP BY m", [$months[0] . '-01', date('Y-m-d', strtotime(end($months) . '-01 +1 month'))]), 's', 'm');
        $exp = array_column(rows("SELECT DATE_FORMAT(edate,'%Y-%m') m, SUM(amount_p) s FROM expenses WHERE status<>'Rejected' AND edate >= ? AND edate < ? GROUP BY m", [$months[0] . '-01', date('Y-m-d', strtotime(end($months) . '-01 +1 month'))]), 's', 'm');
        $d['cash'] = ['w' => $wmo, 'months' => $months, 'inc' => array_map(fn($m) => (int) ($inc[$m] ?? 0) / 100, $months), 'exp' => array_map(fn($m) => (int) ($exp[$m] ?? 0) / 100, $months)];
        // how old the debt is: each owing pupil aged by their oldest unpaid invoice
        $wa = dash_win('arrears');
        $oldest = array_column(rows("SELECT i.pupil_id, MIN(COALESCE(i.due_on, i.issued_on)) d FROM invoices i
            LEFT JOIN (SELECT invoice_id, SUM(amount_p) tot FROM invoice_items GROUP BY invoice_id) it ON it.invoice_id=i.id
            LEFT JOIN (SELECT invoice_id, SUM(amount_p) s FROM payments WHERE kind='payment' AND $OK GROUP BY invoice_id) py ON py.invoice_id=i.id
            WHERE i.status<>'Cancelled' AND COALESCE(it.tot,0) - i.discount_p - COALESCE(py.s,0) > 0 GROUP BY i.pupil_id"), 'd', 'pupil_id');
        $bk = [['Not yet due', 0, 0, 'var(--c4)'], ['1–30 days', 0, 0, 'var(--c2)'], ['31–90 days', 0, 0, 'var(--c3)'], ['Over 90 days', 0, 0, 'var(--c5)']];
        $aged = 0;
        foreach ($d['debt'] as $x) {
            if (!isset($oldest[$x['id']])) continue;
            $age = dash_days($oldest[$x['id']], $wa['to']); $aged++;
            $k = $age <= 0 ? 0 : ($age <= 30 ? 1 : ($age <= 90 ? 2 : 3));
            $bk[$k][1] += $x['balance']; $bk[$k][2]++;
        }
        $d['arrears'] = ['w' => $wa, 'rows' => $aged ? $bk : []];
    }
    if (can('evt.view')) {
        $wE = dash_win('events');
        $d['events'] = ['w' => $wE, 'rows' => $wE['own']
            ? rows('SELECT * FROM events WHERE start_date BETWEEN ? AND ? ORDER BY start_date LIMIT 8', [$wE['from'], $wE['to']])
            : rows('SELECT * FROM events WHERE start_date >= CURDATE() ORDER BY start_date LIMIT 8')];
        $te = (int) val('SELECT COUNT(*) FROM events WHERE CURDATE() BETWEEN start_date AND COALESCE(end_date, start_date)');
        if ($te) $strip[] = ['p7', '🎉', '<b>' . $te . '</b> event' . ($te === 1 ? '' : 's') . ' today'];
    }
    if (can('pup.edit')) {
        $wQ = dash_win('dq');
        $pool = rows("SELECT p.id, p.pupil_no, p.first_name, p.last_name, p.sex, p.dob, p.gps, c.name AS class_name FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.status='Active'" . ($wQ['own'] ? ' AND ' . dash_in('p.admitted_on', $wQ) : '') . ' ORDER BY c.id, p.last_name');
        $noPhone = [];
        foreach ($pool as $p) { $g = primary_guardian((int) $p['id']); if (!$g || !phone_ok($g['phone'])) { $p['g'] = $g; $noPhone[] = $p; } }
        $noDob = count(array_filter($pool, fn($p) => !$p['dob'])) + ($wQ['own'] ? 0 : (int) val('SELECT COUNT(*) FROM guardians WHERE dob IS NULL'));
        $d['dq'] = ['w' => $wQ, 'n' => count($pool), 'phone' => $noPhone, 'gps' => count(array_filter($pool, fn($p) => !$p['gps'])), 'dob' => $noDob];
    }

    /* ---- tickers: new pupils this term, money received, who still owes ---- */
    $ticks = [];
    if (can('pup.view') && $t) $ticks['fresh'] = rows("SELECT p.id, p.pupil_no, p.first_name, p.last_name, p.sex, p.admitted_on, c.name AS class_name FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.status='Active' AND p.admitted_on BETWEEN ? AND ? AND " . scope_sql('p.class_id') . ' ORDER BY p.admitted_on DESC, p.id DESC', [$t['start_date'], $t['end_date']]);
    if (can_any(['dash.finance', 'fin.view']) && $t) {
        $pay = fn(string $a, string $b) => rows("SELECT py.receipt_no, py.method, py.amount_p, py.pay_date, p.id, p.first_name, p.last_name, p.sex FROM payments py JOIN pupils p ON p.id=py.pupil_id WHERE py.$OK AND py.pay_date BETWEEN ? AND ? AND " . scope_sql('p.class_id') . ' ORDER BY py.pay_date DESC, py.id DESC', [$a, $b]);
        $ticks['week'] = $pay(date('Y-m-d', strtotime('monday this week', strtotime(today()))), today());
        $ticks['month'] = $pay(date('Y-m-01'), today());
        $ticks['term'] = $pay($t['start_date'], $t['end_date']);
        if (!isset($d['debt'])) $d['debt'] = Finance::debtors();
        $ticks['owe'] = array_values(array_filter($d['debt'], fn($x) => $scope === null || in_array((int) $x['class_id'], $scope, true)));
    }
    $d['ticks'] = $ticks;
    $d['cards'] = $cards; $d['strip'] = $strip;
    render('app/dashboard', ['title' => 'Dashboard'] + $d, 'app');
}

function page_notifications(): void
{
    $u = require_staff();
    if (is_post()) { q('UPDATE notifications SET is_read=1 WHERE user_id=? OR role=?', [$u['id'], $u['role']]); flash('ok', 'All marked as read.'); redirect('app/notifications'); }
    render('app/notifications', ['title' => 'Notifications', 'list' => Messaging::forUser($u, 100)], 'app');
}

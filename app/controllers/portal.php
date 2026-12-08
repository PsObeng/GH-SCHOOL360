<?php
/** Parent & pupil portal: children overview, results, attendance, fees with MoMo payment, homework and consents. */

function portal_user(): array
{
    $u = require_login();
    if (is_staff_role($u['role'])) redirect('app');
    return $u;
}

function portal_home(): void
{
    $u = portal_user();
    $kids = portal_pupils($u);
    if ($u['role'] === 'pupil' && count($kids) === 1) redirect('portal/child/' . $kids[0]['id']);
    $tid = (int) (current_term()['id'] ?? 0);
    foreach ($kids as &$k) {
        $k['balance'] = Finance::balance((int) $k['id']);
        $k['att'] = Attendance::pupilStats((int) $k['id'], $tid);
        $k['card'] = row("SELECT rc.*, t.name term, y.name year FROM report_cards rc JOIN terms t ON t.id=rc.term_id JOIN academic_years y ON y.id=t.year_id WHERE rc.pupil_id=? AND rc.status='Published' ORDER BY t.start_date DESC LIMIT 1", [$k['id']]);
        $k['homework'] = (int) val("SELECT COUNT(*) FROM homework WHERE class_id=? AND status='Published' AND (due_on IS NULL OR due_on >= CURDATE())", [$k['class_id']]);
    }
    unset($k);
    render('portal/home', ['title' => 'My children', 'u' => $u, 'kids' => $kids, 'notes' => Messaging::forUser($u, 8),
        'events' => rows('SELECT * FROM events WHERE is_public=1 AND COALESCE(end_date,start_date) >= CURDATE() ORDER BY start_date LIMIT 5')], 'portal');
}

function portal_child(string $id): void
{
    $u = portal_user();
    $pid = (int) $id;
    if (!can_see_pupil($pid)) not_found();
    $p = row('SELECT p.*, c.name class_name, c.teacher_id, l.stage, l.name level_name FROM pupils p LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN levels l ON l.id=c.level_id WHERE p.id=?', [$pid]);
    $isParent = $u['role'] === 'parent';

    if (is_post()) {
        $do = input('do');
        if ($do === 'pay' && $isParent) {
            if (!rate_limit('portal-pay:' . $u['id'], 10, 3600)) { flash('error', 'Too many payment attempts. Please try again later.'); back('portal'); }
            $net = (string) input('network');
            if (!in_array($net, ['MTN Mobile Money', 'Telecel Cash', 'AirtelTigo Money'], true)) { flash('error', 'Choose your mobile money network.'); back('portal'); }
            if (!phone_ok((string) input('wallet'))) { flash('error', 'Enter the mobile money number to charge (e.g. 024 123 4567).'); back('portal'); }
            $payId = attempt(fn() => Finance::pay(['pupil_id' => $pid, 'amount' => input('amount'), 'method' => $net, 'reference' => 'PTL' . date('ymd') . make_code(8), 'payer' => $u['name'], 'payer_phone' => input('wallet'), 'invoice_id' => input_int('invoice_id') ?: null], 'Portal'), '', 'portal/child/' . $pid . '?tab=fees');
            redirect('pay/sandbox/' . val('SELECT provider_token FROM payments WHERE id=?', [$payId]));
        }
        if ($do === 'consent' && $isParent) {
            $eid = input_int('event_id'); $dec = input('decision') === 'Yes' ? 'Yes' : 'No';
            if (!val('SELECT 1 FROM events WHERE id=? AND needs_consent=1 AND start_date >= CURDATE()', [$eid])) { flash('error', 'This event is no longer taking responses.'); back('portal'); }
            q('INSERT INTO event_consents (event_id, pupil_id, decision, by_name) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE decision=VALUES(decision), by_name=VALUES(by_name), at=NOW()', [$eid, $pid, $dec, $u['name']]);
            audit('consent', 'events', $eid, null, ['pupil' => $pid, 'decision' => $dec]);
            flash('ok', 'Thank you — your response has been recorded.');
        }
        if ($do === 'absence' && $isParent) {
            if (!rate_limit('portal-abs:' . $u['id'], 10, 3600)) { flash('error', 'Too many requests. Please try again later.'); back('portal'); }
            attempt(fn() => Attendance::requestAbsence($pid, (string) input('from_date'), (string) input('to_date'), (string) input('reason')), 'Request sent to the class teacher.');
            redirect('portal/child/' . $pid . '?tab=attendance');
        }
        redirect('portal/child/' . $pid . '?tab=' . (input('do') === 'consent' ? 'events' : 'fees'));
    }

    $tab = (string) input('tab', 'overview');
    if ($tab === 'fees' && !$isParent) $tab = 'overview';
    $t = current_term(); $tid = (int) ($t['id'] ?? 0);
    $d = ['title' => $p['first_name'], 'p' => $p, 'tab' => $tab, 'isParent' => $isParent, 'kids' => portal_pupils($u), 't' => $t,
          'balance' => Finance::balance($pid), 'att' => Attendance::pupilStats($pid, $tid), 'absReq' => rows('SELECT * FROM absence_requests WHERE pupil_id=? ORDER BY created_at DESC LIMIT 10', [$pid]),
          'teacher' => staff_by_id($p['teacher_id'] ? (int) $p['teacher_id'] : null),
          'hwDue' => (int) val("SELECT COUNT(*) FROM homework WHERE class_id=? AND status='Published' AND (due_on IS NULL OR due_on >= CURDATE())", [$p['class_id']]),
          'slips' => (int) val('SELECT COUNT(*) FROM events e WHERE e.needs_consent=1 AND e.start_date >= CURDATE() AND NOT EXISTS (SELECT 1 FROM event_consents ec WHERE ec.event_id=e.id AND ec.pupil_id=?)', [$pid])];
    $d['cards'] = rows("SELECT rc.*, t.name term, y.name year, c.name class_name FROM report_cards rc JOIN terms t ON t.id=rc.term_id JOIN academic_years y ON y.id=t.year_id JOIN classes c ON c.id=rc.class_id WHERE rc.pupil_id=? AND rc.status='Published' ORDER BY t.start_date DESC", [$pid]);
    if (!$isParent) {
        // the pupil's own dashboard (the specification's Pages.mylearning): timetable, next lesson, books, house, what's coming
        $grid = [];
        foreach (rows("SELECT t.day, t.period, s.name subject, s.code, TRIM(CONCAT(COALESCE(st.title, ''), ' ', COALESCE(st.last_name, ''))) teacher FROM timetable t JOIN subjects s ON s.id=t.subject_id LEFT JOIN staff st ON st.id=t.teacher_id WHERE t.class_id=?", [$p['class_id']]) as $x) $grid[(int) $x['day']][$x['period']] = $x;
        $periods = periods(); $now = date('H:i'); $dow = (int) date('N'); $next = null;
        for ($i = 0; $i < 7 && !$next; $i++) {
            $day = (($dow - 1 + $i) % 7) + 1;
            if (!isset(DAYS[$day])) continue;
            foreach ($periods as $pr) {
                if ($pr['type'] !== 'lesson' || ($i === 0 && $pr['end'] <= $now) || !isset($grid[$day][$pr['code']])) continue;
                $next = $grid[$day][$pr['code']] + ['when' => ($i === 0 ? 'today ' : DAYS[$day] . ' ') . $pr['start']];
                break;
            }
        }
        $d += ['grid' => $grid, 'periods' => $periods, 'next' => $next,
            'loans' => rows("SELECT l.*, b.title FROM loans l JOIN books b ON b.id=l.book_id WHERE l.borrower_type='pupil' AND l.borrower_id=? AND l.returned_on IS NULL ORDER BY l.due_on", [$pid]),
            'coming' => rows('SELECT title, start_date, venue FROM events WHERE is_public=1 AND start_date >= CURDATE() ORDER BY start_date LIMIT 6'),
            'house' => $p['house_id'] ? row('SELECT name, colour FROM houses WHERE id=?', [$p['house_id']]) : null,
            'hwList' => rows("SELECT h.*, s.name subject FROM homework h JOIN subjects s ON s.id=h.subject_id WHERE h.class_id=? AND h.status='Published' AND (h.due_on IS NULL OR h.due_on >= CURDATE()) ORDER BY h.due_on IS NULL, h.due_on LIMIT 8", [$p['class_id']]),
            'notices' => rows("SELECT slug, title, summary, published_at FROM posts WHERE status='Published' ORDER BY published_at DESC LIMIT 4")];
    }
    if ($tab === 'overview') {
        $d['homework'] = rows("SELECT h.*, s.name subject FROM homework h JOIN subjects s ON s.id=h.subject_id WHERE h.class_id=? AND h.status='Published' ORDER BY h.set_on DESC LIMIT 4", [$p['class_id']]);
        $d['today'] = rows('SELECT t.period, s.name subject FROM timetable t JOIN subjects s ON s.id=t.subject_id WHERE t.class_id=? AND t.day=? ORDER BY t.period', [$p['class_id'], (int) date('N')]);
    } elseif ($tab === 'results' && $d['cards']) {
        $c = $d['cards'][0];
        $res = Results::classResults((int) $c['term_id'], (int) $c['class_id']);
        $d['res'] = $res;
        $d['mine'] = current(array_filter($res['rows'], fn($r) => (int) $r['pupil']['id'] === $pid)) ?: null;
        $d['ecd'] = array_column(rows('SELECT domain, rating FROM ecd_ratings WHERE term_id=? AND pupil_id=?', [$c['term_id'], $pid]), 'rating', 'domain');
    } elseif ($tab === 'attendance') {
        $d['recent'] = rows("SELECT r.rdate, m.mark, m.reason FROM register_marks m JOIN registers r ON r.id=m.register_id WHERE m.pupil_id=? ORDER BY r.rdate DESC LIMIT 40", [$pid]);
        $d['year'] = Attendance::pupilStats($pid);
    } elseif ($tab === 'fees') {
        $d['invoices'] = rows("SELECT * FROM invoices WHERE pupil_id=? AND status<>'Cancelled' ORDER BY issued_on DESC", [$pid]);
        $d['payments'] = rows('SELECT * FROM payments WHERE pupil_id=? ORDER BY id DESC LIMIT 30', [$pid]);
        $d['g'] = primary_guardian($pid);
    } elseif ($tab === 'homework') {
        $d['homework'] = rows("SELECT h.*, s.name subject FROM homework h JOIN subjects s ON s.id=h.subject_id WHERE h.class_id=? AND h.status='Published' ORDER BY h.set_on DESC LIMIT 60", [$p['class_id']]);
    } elseif ($tab === 'events') {
        $d['events'] = rows('SELECT e.*, ec.decision FROM events e LEFT JOIN event_consents ec ON ec.event_id=e.id AND ec.pupil_id=? WHERE (e.is_public=1 OR e.needs_consent=1) AND COALESCE(e.end_date,e.start_date) >= CURDATE() ORDER BY e.start_date', [$pid]);
    }
    render('portal/child', $d, 'portal');
}

/**
 * MoMo sandbox: stands in for the provider's payment prompt so the full flow can be demonstrated.
 * In production this is replaced by the provider's callback (Hubtel / MTN MoMo API) calling Finance::confirmed().
 */
function portal_sandbox(string $token): void
{
    $u = portal_user();
    $p = row("SELECT py.*, pu.first_name FROM payments py JOIN pupils pu ON pu.id=py.pupil_id WHERE py.provider_token=? AND py.channel='Portal'", [$token]);
    if (!$p || !can_see_pupil((int) $p['pupil_id'])) not_found();
    if (is_post() && $p['status'] === 'Pending') {
        if (!cfg('demo_mode')) not_found();
        $ok = input('decision') === 'approve';
        update('payments', ['status' => $ok ? 'Successful' : 'Failed', 'verified_at' => date('Y-m-d H:i:s')], 'id=?', [$p['id']]);
        audit($ok ? 'momo-success' : 'momo-failed', 'payments', $p['id'], ['status' => 'Pending'], ['status' => $ok ? 'Successful' : 'Failed'], 'sandbox');
        if ($ok) Messaging::notifyRole('bursar', 'Online ' . $p['method'] . ' payment of ' . ghs($p['amount_p']) . ' for ' . $p['first_name'] . ' received — receipt ' . $p['receipt_no'] . '.', 'app/finance?tab=payments');
        if ($ok) { Finance::confirmed((int) $p['id']); flash('ok', 'Payment of ' . ghs($p['amount_p']) . ' received. Receipt ' . $p['receipt_no'] . ' has been sent by SMS.'); }
        else flash('error', 'The payment was declined. No money was taken.');
        redirect('portal/child/' . $p['pupil_id'] . '?tab=fees');
    }
    render('portal/sandbox', ['title' => 'Confirm payment', 'p' => $p], 'portal');
}

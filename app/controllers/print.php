<?php
/** Printable documents: report cards, receipts, invoices, statements, ID cards and transfer certificates. */

function print_doc(string $type, ?string $id = null): void
{
    $u = require_login();
    $staff = is_staff_role($u['role']);
    $id = $id === null ? null : (int) $id;
    $deny = function () { http_response_code(403); render('public/message', ['title' => 'Not allowed', 'msg' => 'You do not have access to this document.']); exit; };

    switch ($type) {
        case 'report':
            $tid = input_int('term', (int) (current_term()['id'] ?? 0));
            $pid = input_int('pupil'); $cid = input_int('class');
            if ($pid) {
                if (!can_see_pupil($pid)) $deny();
                $cid = (int) (val('SELECT class_id FROM report_cards WHERE term_id=? AND pupil_id=?', [$tid, $pid]) ?: val('SELECT e.class_id FROM enrolments e JOIN terms t ON t.year_id=e.year_id WHERE t.id=? AND e.pupil_id=?', [$tid, $pid]));
                $ids = [$pid];
            } else {
                if (!$staff || !can('rc.view') || !$cid || !can_see_class($cid)) $deny();
                $ids = array_map('intval', array_column(Results::roster($tid, $cid), 'id'));
            }
            if (!$cid) not_found();
            if ($staff && !can('rc.view')) $deny();
            $res = Results::classResults($tid, $cid);
            $byPupil = []; foreach ($res['rows'] as $r) $byPupil[(int) $r['pupil']['id']] = $r;
            $cards = [];
            foreach ($ids as $p) {
                $card = row('SELECT * FROM report_cards WHERE term_id=? AND pupil_id=?', [$tid, $p]);
                if (!$staff && (!$card || $card['status'] !== 'Published')) continue;
                $cards[] = ['row' => $byPupil[$p] ?? null, 'card' => $card, 'pupil' => row('SELECT * FROM pupils WHERE id=?', [$p]), 'att' => Attendance::pupilStats($p, $tid),
                    'ecd' => array_column(rows('SELECT domain, rating FROM ecd_ratings WHERE term_id=? AND pupil_id=?', [$tid, $p]), 'rating', 'domain')];
            }
            if (!$cards) { render('public/message', ['title' => 'Not available', 'msg' => 'This report card has not been published yet. You will receive an SMS when it is ready.']); return; }
            $term = row('SELECT t.*, y.name year_name FROM terms t JOIN academic_years y ON y.id=t.year_id WHERE t.id=?', [$tid]);
            $next = row('SELECT * FROM terms WHERE start_date > ? ORDER BY start_date LIMIT 1', [$term['end_date']]);
            if (!$staff) audit('view', 'report_cards', $cards[0]['card']['id'] ?? null);
            render('print/report', ['title' => 'Report card', 'cards' => $cards, 'res' => $res, 'term' => $term, 'next' => $next, 'back' => $staff ? url('app/reportcards?class=' . $cid . '&term=' . $tid) : url('portal/child/' . $ids[0] . '?tab=results')], 'print');
            return;

        case 'receipt':
            $p = row('SELECT py.*, pu.first_name, pu.other_names, pu.last_name, pu.pupil_no, c.name class_name, u.name cashier, i.invoice_no FROM payments py JOIN pupils pu ON pu.id=py.pupil_id LEFT JOIN classes c ON c.id=pu.class_id LEFT JOIN users u ON u.id=py.recorded_by LEFT JOIN invoices i ON i.id=py.invoice_id WHERE py.id=?', [$id]);
            if (!$p) not_found();
            if ($staff ? !can('fin.view') : !can_see_pupil((int) $p['pupil_id'])) $deny();
            render('print/receipt', ['title' => 'Receipt ' . $p['receipt_no'], 'p' => $p, 'balance' => Finance::balance((int) $p['pupil_id']), 'back' => $staff ? url('app/finance?tab=payments') : url('portal/child/' . $p['pupil_id'] . '?tab=fees')], 'print');
            return;

        case 'invoice':
            $i = row('SELECT i.*, pu.first_name, pu.other_names, pu.last_name, pu.pupil_no, c.name class_name FROM invoices i JOIN pupils pu ON pu.id=i.pupil_id LEFT JOIN classes c ON c.id=pu.class_id WHERE i.id=?', [$id]);
            if (!$i) not_found();
            if ($staff ? !can('fin.view') : !can_see_pupil((int) $i['pupil_id'])) $deny();
            render('print/invoice', ['title' => 'Invoice ' . $i['invoice_no'], 'i' => $i, 'items' => rows('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY id', [$id]),
                'total' => Finance::invoiceTotal($id), 'paid' => Finance::paidOn($id), 'g' => primary_guardian((int) $i['pupil_id']), 'term' => term_name((int) $i['term_id']),
                'back' => $staff ? url('app/finance/' . $id . '?tab=invoices') : url('portal/child/' . $i['pupil_id'] . '?tab=fees')], 'print');
            return;

        case 'statement':
            $p = row('SELECT p.*, c.name class_name FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.id=?', [$id]);
            if (!$p) not_found();
            if ($staff ? !can('fin.view') : !can_see_pupil($id)) $deny();
            $lines = [];
            foreach (rows("SELECT i.* FROM invoices i WHERE i.pupil_id=? AND i.status<>'Cancelled'", [$id]) as $i) $lines[] = ['date' => $i['issued_on'], 'ref' => $i['invoice_no'], 'desc' => 'Invoice — ' . term_name((int) $i['term_id']) . ($i['type'] === 'Other' ? ' (other charge)' : ''), 'dr' => Finance::invoiceTotal((int) $i['id']), 'cr' => 0];
            foreach (rows("SELECT * FROM payments WHERE pupil_id=? AND status IN ('Successful','Manually Verified')", [$id]) as $py) $lines[] = $py['kind'] === 'refund'
                ? ['date' => $py['pay_date'], 'ref' => $py['receipt_no'], 'desc' => 'Refund — ' . $py['method'], 'dr' => (int) $py['amount_p'], 'cr' => 0]
                : ['date' => $py['pay_date'], 'ref' => $py['receipt_no'], 'desc' => 'Payment — ' . $py['method'] . ($py['reference'] ? ' (' . $py['reference'] . ')' : ''), 'dr' => 0, 'cr' => (int) $py['amount_p']];
            usort($lines, fn($a, $b) => [$a['date'], $a['cr']] <=> [$b['date'], $b['cr']]);
            render('print/statement', ['title' => 'Statement — ' . $p['first_name'], 'p' => $p, 'lines' => $lines, 'g' => primary_guardian($id), 'back' => $staff ? url('app/pupils/' . $id . '?tab=fees') : url('portal/child/' . $id . '?tab=fees')], 'print');
            return;

        case 'idcards':
            if (!$staff || !can('pup.all')) $deny();
            $cid = input_int('class');
            $list = rows("SELECT p.*, c.name class_name, h.name house, hp.blood_group, hp.allergies, hp.conditions, r.name route FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id LEFT JOIN houses h ON h.id=p.house_id LEFT JOIN health_profiles hp ON hp.pupil_id=p.id LEFT JOIN routes r ON r.id=p.route_id WHERE p.status='Active'" . ($cid ? ' AND p.class_id=' . $cid : '') . (($one = input_int('pupil')) ? ' AND p.id=' . $one : '') . (($ids = card_ids()) ? ' AND p.id IN (' . implode(',', $ids) . ')' : '') . ' ORDER BY l.ord, c.stream, p.last_name LIMIT 400');
            if ($list && !input('preview')) q('UPDATE pupils SET card_printed_at=NOW() WHERE id IN (' . implode(',', array_map('intval', array_column($list, 'id'))) . ')');
            foreach ($list as &$x) $x['guardians'] = rows('SELECT g.title, g.first_name, g.last_name, g.phone, pg.relation, pg.is_primary FROM pupil_guardians pg JOIN guardians g ON g.id=pg.guardian_id WHERE pg.pupil_id=? AND pg.restricted=0 ORDER BY pg.is_primary DESC, pg.emergency DESC LIMIT 2', [$x['id']]);
            unset($x);
            render('print/idcards', ['title' => 'Pupil ID cards', 'list' => $list, 'kind' => 'pupil', 'year' => val('SELECT name FROM academic_years WHERE id=?', [current_year_id()]), 'back' => url('app/idcards')], 'print');
            return;

        case 'staffcards':
            if (!$staff || !can('staff.view')) $deny();
            if (input('preview')) {}
            elseif ($ids = card_ids() ?: (input_int('staff') ? [input_int('staff')] : [])) q('UPDATE staff SET card_printed_at=NOW() WHERE id IN (' . implode(',', $ids) . ')');
            elseif (!input_int('staff')) q("UPDATE staff SET card_printed_at=NOW() WHERE status<>'Left'");
            render('print/idcards', ['title' => 'Staff ID cards', 'list' => rows("SELECT s.*, (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') FROM classes c WHERE c.teacher_id=s.id AND c.active=1) classes FROM staff s WHERE s.status<>'Left'" . (($one = input_int('staff')) ? ' AND s.id=' . $one : '') . (($ids = card_ids()) ? ' AND s.id IN (' . implode(',', $ids) . ')' : '') . " ORDER BY s.last_name"), 'kind' => 'staff', 'year' => val('SELECT name FROM academic_years WHERE id=?', [current_year_id()]), 'back' => url('app/staffcards')], 'print');
            return;

        case 'transfer':
            if (!$staff || !can('exit.manage')) $deny();
            $e = row("SELECT x.*, p.first_name, p.other_names, p.last_name, p.pupil_no, p.dob, p.sex, p.admitted_on, c.name class_name FROM exits x JOIN pupils p ON p.id=x.pupil_id LEFT JOIN classes c ON c.id=p.class_id WHERE x.id=? AND x.status='Completed'", [$id]);
            if (!$e) not_found();
            $last = row("SELECT rc.*, t.name term, y.name year FROM report_cards rc JOIN terms t ON t.id=rc.term_id JOIN academic_years y ON y.id=t.year_id WHERE rc.pupil_id=? AND rc.status='Published' ORDER BY t.start_date DESC LIMIT 1", [$e['pupil_id']]);
            audit('print', 'exits', $id, null, ['cert' => $e['cert_no']]);
            render('print/transfer', ['title' => 'Transfer certificate', 'e' => $e, 'last' => $last, 'att' => Attendance::pupilStats((int) $e['pupil_id']), 'back' => url('app/exits')], 'print');
            return;
    }
    not_found();
}

/** Ticked records from an ID-card register: ?ids=1,2,3 (integers only). */
function card_ids(): array
{
    return array_values(array_filter(array_map('intval', explode(',', (string) input('ids', '')))));
}

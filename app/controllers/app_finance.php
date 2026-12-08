<?php
/** Fees & finance (spec Module 11): invoicing, collection, verification, controls and reporting. */

function page_finance(?int $id): void
{
    need('fin.view');
    $t = current_term();
    $tid = input_int('term', (int) ($t['id'] ?? 0));
    if (is_post()) {
        $do = input('do');
        switch ($do) {
            case 'invoice':
                $pid = input_int('pupil_id');
                attempt(fn() => Finance::generateInvoice($pid, (int) ($t['id'] ?? 0)), 'Invoice generated.');
                redirect('app/pupils/' . $pid . '?tab=fees');
            case 'bulk':
                must('fin.invoice');
                $cls = array_filter(array_map('intval', (array) ($_POST['class_ids'] ?? [])));
                $res = attempt(function () use ($tid, $cls) { $ok = $skip = 0; foreach ($cls ?: [null] as $c) { [$a, $b] = Finance::bulkInvoice($tid, $c); $ok += $a; $skip += $b; } audit('bulk-invoice', 'invoices', $tid, null, ['ok' => $ok, 'skip' => $skip]); return [$ok, $skip]; });
                [$ok, $skip] = $res ?: [0, 0];
                flash('ok', "$ok invoice(s) created, $skip skipped (already invoiced or no fee structure).");
                redirect('app/finance?tab=invoices&term=' . $tid);
            case 'pay':
                $pay = attempt(fn() => Finance::pay($_POST, 'Office'), '', 'app/finance?tab=payments');
                $st = val('SELECT status FROM payments WHERE id=?', [$pay]);
                flash('ok', $st === 'Pending' ? 'Payment recorded as Pending — an accountant must verify the MoMo/bank reference before it counts.' : 'Payment received. Receipt SMS queued to the parent.');
                redirect('app/finance?tab=payments&receipt=' . $pay);
            case 'verify':
                attempt(fn() => Finance::verify((int) $id, input('ok') === '1', (string) input('note', '')), input('ok') === '1' ? 'Payment verified.' : 'Payment marked Failed.');
                break;
            case 'reverse':
                attempt(fn() => Finance::reverse((int) $id, (string) input('reason', '')), 'Payment reversed.');
                break;
            case 'refund':
                attempt(fn() => Finance::refund(input_int('pupil_id'), input('amount'), (string) input('method', 'Cash'), (string) input('reason', '')), 'Refund recorded.');
                break;
            case 'cancel':
                attempt(fn() => Finance::cancelInvoice((int) $id, (string) input('reason', '')), 'Invoice cancelled.');
                break;
            case 'credit':
                attempt(fn() => Finance::creditNote((int) $id, input('amount'), (string) input('reason', '')), 'Credit note applied.');
                break;
            case 'charge':
                attempt(fn() => Finance::addCharge(input_int('pupil_id'), $tid, (string) input('category', 'Other'), (string) input('description', ''), input('amount')), 'Charge invoiced.');
                break;
            case 'close':
                attempt(fn() => Finance::close((string) input('cdate', today()), input('counted'), (string) input('note', '')), 'Closing submitted for approval.');
                break;
            case 'approve_closing':
                attempt(fn() => Finance::approveClosing((int) $id), 'Closing approved.');
                break;
            case 'expense':
                attempt(function () {
                    $ref = trim((string) input('reference'));
                    if ($ref === '') throw new DomainError('Enter the payment voucher number.');
                    if (val('SELECT 1 FROM expenses WHERE LOWER(reference)=LOWER(?)', [$ref])) throw new DomainError('Voucher number ' . $ref . ' is already used.');
                    Finance::recordExpense($_POST);
                }, 'Expense recorded.');
                break;
            case 'decide_expense':
                attempt(fn() => Finance::decideExpense((int) $id, input('ok') === '1'), 'Expense decided.');
                break;
            case 'fee_item':
                must('fin.approve');
                attempt(function () use ($tid) {
                    $amt = to_p(input('amount'));
                    if (trim((string) input('name')) === '' || $amt === null || $amt < 0) throw new DomainError('Name and amount are required.');
                    $levels = array_map('intval', (array) ($_POST['levels'] ?? []));
                    if (!$levels) throw new DomainError('Choose at least one level.');
                    tx(function () use ($tid, $amt, $levels) {
                        $fid = insert('fee_items', ['term_id' => $tid, 'category' => input('category'), 'name' => input('name'), 'amount_p' => $amt, 'optional' => input('optional') ? 1 : 0]);
                        foreach ($levels as $l) insert('fee_item_levels', ['fee_item_id' => $fid, 'level_id' => $l]);
                        audit('create', 'fee_items', $fid, null, ['name' => input('name'), 'amount' => ghs($amt)]);
                    });
                }, 'Fee item added.');
                break;
            case 'fee_delete':
                must('fin.approve');
                attempt(function () use ($id) {
                    $f = row('SELECT * FROM fee_items WHERE id=?', [$id]);
                    if (val("SELECT 1 FROM invoices i JOIN invoice_items ii ON ii.invoice_id=i.id WHERE i.term_id=? AND ii.description LIKE ? AND i.status<>'Cancelled'", [$f['term_id'], $f['name'] . '%']))
                        throw new DomainError('Invoices already use this item. Adjust with credit notes instead.');
                    q('DELETE FROM fee_item_levels WHERE fee_item_id=?', [$id]); q('DELETE FROM fee_items WHERE id=?', [$id]);
                    audit('delete', 'fee_items', $id, $f);
                }, 'Fee item removed.');
                break;
            case 'scholarship':
                must('fin.invoice');
                attempt(function () {
                    $v = $_POST;
                    if (empty($v['pupil_id']) || trim($v['name'] ?? '') === '' || (float) ($v['value'] ?? 0) <= 0) throw new DomainError('Pupil, name and value are required.');
                    if (mb_strlen(trim((string) ($v['reason'] ?? ''))) < 5) throw new DomainError('Give a justification for the award.');
                    if (($v['kind'] ?? '') === 'Percent' && (float) $v['value'] > 100) throw new DomainError('Percent cannot exceed 100.');
                    $sid = insert('scholarships', ['pupil_id' => (int) $v['pupil_id'], 'name' => $v['name'], 'kind' => $v['kind'] === 'Fixed' ? 'Fixed' : 'Percent', 'value' => (float) $v['value'], 'applies_to' => implode(',', (array) ($v['applies_to'] ?? ['Tuition'])), 'term_id' => !empty($v['term_id']) ? (int) $v['term_id'] : null, 'reason' => mb_substr(trim((string) ($v['reason'] ?? '')), 0, 255) ?: null, 'requested_by' => current_user()['id']]);
                    Messaging::notifyRole('head', 'Scholarship/discount request awaiting approval.', 'app/finance?tab=scholarships');
                    audit('create', 'scholarships', $sid, null, ['name' => $v['name'], 'value' => $v['value']]);
                }, 'Scholarship requested — it applies to invoices once approved.');
                break;
            case 'decide_scholarship':
                must('fin.approve');
                attempt(function () use ($id) {
                    $s = row('SELECT * FROM scholarships WHERE id=?', [$id]);
                    if ($s['status'] !== 'Pending') throw new DomainError('Already decided.');
                    if ((int) $s['requested_by'] === (int) current_user()['id']) throw new DomainError('You cannot approve a discount you requested.');
                    $ok = input('ok') === '1';
                    update('scholarships', ['status' => $ok ? 'Approved' : 'Rejected', 'approved_by' => current_user()['id']], 'id=?', [$id]);
                    audit($ok ? 'approve' : 'reject', 'scholarships', $id);
                    if (!empty($s['requested_by'])) Messaging::notifyUser((int) $s['requested_by'], 'Scholarship/discount "' . $s['name'] . '" was ' . ($ok ? 'approved' : 'rejected') . ' by ' . current_user()['name'] . '.', 'app/finance?tab=scholarships');
                }, 'Decision recorded.');
                break;
            case 'invoice_one':
                $iid = attempt(fn() => Finance::generateInvoice(input_int('pupil_id'), $tid, input('adm') === '1'));
                if ($iid) { flash('ok', 'Invoice ' . val('SELECT invoice_no FROM invoices WHERE id=?', [$iid]) . ' created.'); redirect('app/finance?tab=invoices&term=' . $tid . '&inv=' . $iid); }
                redirect('app/finance?tab=invoices&term=' . $tid);
            case 'fee_edit':
                must('fin.approve');
                attempt(function () use ($id) {
                    $f = row('SELECT * FROM fee_items WHERE id=?', [$id]);
                    if (!$f) throw new DomainError('Fee item not found.');
                    $amt = to_p(input('amount'));
                    if (trim((string) input('name')) === '' || $amt === null || $amt < 0) throw new DomainError('Name and amount are required.');
                    if (!in_array(input('category'), Finance::CATEGORIES, true)) throw new DomainError('Choose a category.');
                    $levels = array_map('intval', (array) ($_POST['levels'] ?? []));
                    if (!$levels) throw new DomainError('Choose at least one class level.');
                    $v = ['name' => trim((string) input('name')), 'category' => input('category'), 'amount_p' => $amt, 'optional' => input('optional') ? 1 : 0];
                    tx(function () use ($id, $v, $levels) {
                        update('fee_items', $v, 'id=?', [$id]);
                        q('DELETE FROM fee_item_levels WHERE fee_item_id=?', [$id]);
                        foreach ($levels as $l) insert('fee_item_levels', ['fee_item_id' => $id, 'level_id' => $l]);
                    });
                    audit('update', 'fee_items', $id, ['name' => $f['name'], 'amount' => ghs($f['amount_p'])], ['name' => $v['name'], 'amount' => ghs($amt)], 'Fee structure change');
                }, 'Fee item saved. Invoices already issued are not changed.');
                break;
            case 'fee_copy':
                must('fin.approve');
                attempt(function () use ($tid) {
                    $from = input_int('from'); $up = (float) input('uplift', 0);
                    if ($from === $tid) throw new DomainError('Choose a different term.');
                    if ($up < -50 || $up > 100) throw new DomainError('The adjustment must be between −50% and 100%.');
                    $src = rows('SELECT * FROM fee_items WHERE term_id=?', [$from]);
                    if (!$src) throw new DomainError('That term has no fee items to copy.');
                    tx(function () use ($src, $tid, $up) {
                        foreach ($src as $f) {
                            $nid = insert('fee_items', ['term_id' => $tid, 'category' => $f['category'], 'name' => $f['name'], 'amount_p' => (int) (round($f['amount_p'] / 100 * (1 + $up / 100) / 5) * 5 * 100), 'optional' => $f['optional']]);
                            foreach (rows('SELECT level_id FROM fee_item_levels WHERE fee_item_id=?', [$f['id']]) as $l) insert('fee_item_levels', ['fee_item_id' => $nid, 'level_id' => $l['level_id']]);
                        }
                    });
                    audit('copy', 'fee_items', $tid, null, ['from' => $from, 'uplift' => $up, 'items' => count($src)]);
                    flash('ok', count($src) . ' fee item(s) copied from ' . term_name($from) . '.');
                });
                redirect('app/finance?tab=structure&term=' . $tid);
            case 'match':
                need('fin.view');
                $text = (string) input('stmt', ''); $out = [];
                foreach (preg_split('/\r?\n/', trim($text)) as $l) {
                    if (trim($l) === '') continue;
                    $parts = array_map('trim', preg_split('/[,\t]/', $l)); $ref = $parts[0] ?? ''; $amt = to_p($parts[1] ?? '') ?? 0;
                    $p = $ref !== '' ? row('SELECT * FROM payments WHERE LOWER(reference)=LOWER(?) ORDER BY id DESC LIMIT 1', [$ref]) : null;
                    $st = !$p ? 'Not in system' : (abs((int) $p['amount_p'] - $amt) > 0 ? 'Amount mismatch' : ($p['status'] === 'Pending' ? 'Matched — pending (verify)' : (in_array($p['status'], Finance::OK, true) ? 'Matched' : 'Matched — ' . $p['status'])));
                    $out[] = ['ref' => $ref, 'amt' => $amt, 'sys' => $p ? (int) $p['amount_p'] : null, 'st' => $st];
                    if (count($out) >= 500) break;
                }
                $_SESSION['recon_match'] = ['text' => mb_substr($text, 0, 20000), 'rows' => $out];
                audit('reconcile', 'payments', null, null, ['lines' => count($out), 'matched' => count(array_filter($out, fn($r) => $r['st'] === 'Matched'))]);
                redirect('app/finance?tab=recon&rf=' . urlencode((string) input('rf', '')) . '&rt=' . urlencode((string) input('rt', '')));
            case 'remind_all':
                must('com.send');
                attempt(function () {
                    $n = 0; $due = fdate(current_term()['fee_due'] ?? today());
                    foreach (Finance::debtors() as $r) {
                        Messaging::toGuardian((int) $r['id'], 'fees', ['name' => $r['first_name'], 'balance' => ghs($r['balance']), 'due' => $due], 'rem:' . $r['id'] . ':' . today());
                        $n++;
                    }
                    if (!$n) throw new DomainError('Nobody owes anything — no reminder sent.');
                    audit('remind', 'payments', null, null, ['count' => $n]);
                    flash('ok', "Fee reminder queued to the guardians of $n debtor(s) (at most one per family a day).");
                });
                redirect('app/finance?tab=debtors');
            case 'remind':
                must('com.send');
                attempt(function () {
                    $n = 0;
                    foreach ((array) ($_POST['pupils'] ?? []) as $pid) {
                        $pid = (int) $pid; $b = Finance::balance($pid); if ($b <= 0) continue;
                        $p = row('SELECT first_name FROM pupils WHERE id=?', [$pid]);
                        Messaging::toGuardian($pid, 'fees', ['name' => $p['first_name'], 'balance' => ghs($b), 'due' => fdate(current_term()['fee_due'] ?? today())], 'rem:' . $pid . ':' . today());
                        $n++;
                    }
                    if (!$n) throw new DomainError('Select at least one debtor.');
                    audit('remind', 'payments', null, null, ['count' => $n]);
                    flash('ok', "$n reminder(s) queued (one per pupil per day).");
                });
                break;
        }
        back('app/finance');
    }

    $tabs = ['overview' => 'Overview', 'payments' => 'Payments & receipts', 'invoices' => 'Invoices', 'structure' => 'Fee structure', 'debtors' => 'Debtors & reminders',
             'discounts' => 'Scholarships & discounts', 'closing' => 'Cashier closing', 'recon' => 'Reconciliation', 'expenses' => 'Expenses'];
    $tab = (string) input('tab', 'overview');
    $legacy = ['collect' => 'payments', 'verify' => 'payments', 'scholarships' => 'discounts'];
    if (isset($legacy[$tab])) { if ($tab === 'collect' && can('fin.collect')) $_GET['pay'] = (string) input_int('pupil'); $tab = $legacy[$tab]; }
    if (!isset($tabs[$tab])) $tab = 'overview';
    $term = row('SELECT t.*, y.name year_name FROM terms t JOIN academic_years y ON y.id=t.year_id WHERE t.id=?', [$tid]) ?: current_term();
    $tEnd = $term['end_date'] ?: '9999-12-31';
    $OK = "'Successful','Manually Verified'";
    $d = ['title' => 'Fees & finance', 'tab' => $tab, 'tabs' => $tabs, 'tid' => $tid, 'term' => $term, 'terms' => all_terms(), 'classes' => all_classes()];
    // invoices with their billed / paid totals in one query (no per-row lookups)
    $invSql = "SELECT i.*, pu.first_name, pu.last_name, pu.sex, pu.pupil_no, pu.class_id, c.name class_name, CONCAT(y.name, ' ', t.name) term_name,
          COALESCE((SELECT SUM(x.amount_p) FROM invoice_items x WHERE x.invoice_id=i.id),0) - i.discount_p total,
          COALESCE((SELECT SUM(x.amount_p) FROM payments x WHERE x.invoice_id=i.id AND x.kind='payment' AND x.status IN ($OK)),0) paid
        FROM invoices i JOIN pupils pu ON pu.id=i.pupil_id LEFT JOIN classes c ON c.id=pu.class_id JOIN terms t ON t.id=i.term_id JOIN academic_years y ON y.id=t.year_id WHERE ";
    $ist = fn(array $i) => $i['status'] === 'Cancelled' ? 'Cancelled' : ((int) $i['paid'] >= (int) $i['total'] ? 'Paid' : ((int) $i['paid'] > 0 ? 'Part Paid' : ($i['due_on'] && $i['due_on'] < today() ? 'Overdue' : 'Unpaid')));
    $paySql = "SELECT py.*, pu.first_name, pu.last_name, pu.sex, pu.pupil_no, u.name cashier, iv.term_id, pc.name class_name FROM payments py JOIN pupils pu ON pu.id=py.pupil_id LEFT JOIN classes pc ON pc.id=pu.class_id LEFT JOIN users u ON u.id=py.recorded_by LEFT JOIN invoices iv ON iv.id=py.invoice_id WHERE ";
    // what every active pupil owes, in one query (billed − discounts − net payments)
    $balSql = "SELECT p.id, p.first_name, p.last_name, p.sex, p.pupil_no, p.class_id, c.name class_name,
          COALESCE((SELECT SUM(ii.amount_p) FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id WHERE i.pupil_id=p.id AND i.status<>'Cancelled'),0)
        - COALESCE((SELECT SUM(i.discount_p) FROM invoices i WHERE i.pupil_id=p.id AND i.status<>'Cancelled'),0)
        - COALESCE((SELECT SUM(IF(x.kind='refund', -x.amount_p, x.amount_p)) FROM payments x WHERE x.pupil_id=p.id AND x.status IN ($OK)),0) bal
        FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.status='Active'";
    $d += ['ist' => $ist];

    if ($tab === 'overview') {
        $d['methods'] = array_column(rows("SELECT method, SUM(amount_p) s FROM payments WHERE kind='payment' AND status IN ($OK) AND pay_date BETWEEN ? AND ? GROUP BY method ORDER BY s DESC", [$term['start_date'], $tEnd]), 's', 'method');
        $d['cats'] = array_column(rows("SELECT ii.category, SUM(ii.amount_p) s FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id WHERE i.term_id=? AND i.status<>'Cancelled' AND ii.amount_p > 0 GROUP BY ii.category ORDER BY s DESC", [$tid]), 's', 'category');
        $d['daily'] = array_column(rows("SELECT pay_date, SUM(amount_p) s FROM payments WHERE kind='payment' AND status IN ($OK) AND pay_date > CURDATE() - INTERVAL 14 DAY GROUP BY pay_date"), 's', 'pay_date');
    } elseif ($tab === 'payments') {
        $all = rows("SELECT py.status, py.kind, py.method, py.amount_p, py.pay_date FROM payments py");
        $d['all'] = $all;
        $total = (int) val('SELECT COUNT(*) FROM payments py WHERE ' . rng_sql('py.pay_date'));
        $pg = paginate($total, 500);
        $d += ['pg' => $pg, 'list' => rows($paySql . rng_sql('py.pay_date') . " ORDER BY py.created_at DESC, py.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}")];
        if (($rid = input_int('receipt')) && ($r = row($paySql . 'py.id=?', [$rid]))) {
            $r['balance'] = Finance::balance((int) $r['pupil_id']);
            $r['inv'] = $r['invoice_id'] ? row('SELECT invoice_no, term_id FROM invoices WHERE id=?', [$r['invoice_id']]) : null;
            $r['guardian'] = primary_guardian((int) $r['pupil_id']);
            $d['receipt'] = $r;
        }
        foreach (['verify', 'reverse'] as $k) if (($x = input_int($k)) && ($r = row($paySql . 'py.id=?', [$x]))) $d[$k] = $r;
    } elseif ($tab === 'invoices') {
        $total = (int) val('SELECT COUNT(*) FROM invoices i WHERE ' . rng_sql('i.issued_on'));
        $pg = paginate($total, 500);
        $d += ['pg' => $pg, 'list' => rows($invSql . rng_sql('i.issued_on') . " ORDER BY i.issued_on DESC, i.invoice_no DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"),
               'termInv' => rows($invSql . 'i.term_id=?', [$tid]), 'overdue' => array_values(array_filter(rows($invSql . "i.status<>'Cancelled' AND i.due_on < CURDATE()"), fn($i) => $ist($i) === 'Overdue')),
               'allCount' => (int) val('SELECT COUNT(*) FROM invoices'),
               'notInvoiced' => (int) val("SELECT COUNT(*) FROM pupils p WHERE p.status='Active' AND NOT EXISTS (SELECT 1 FROM invoices i WHERE i.pupil_id=p.id AND i.term_id=? AND i.status<>'Cancelled')", [$tid]),
               'openTerms' => array_values(array_filter(all_terms(), fn($t) => ($t['status'] ?? '') !== 'Closed')),
               'pupils' => rows("SELECT p.id, p.first_name, p.last_name, c.name class_name FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.status='Active' ORDER BY p.last_name, p.first_name")];
        if (($iid = input_int('inv') ?: (int) $id) && ($r = row($invSql . 'i.id=?', [$iid]))) {
            $r['items'] = rows('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY id', [$iid]);
            $r['pays'] = rows('SELECT * FROM payments WHERE invoice_id=? ORDER BY pay_date, id', [$iid]);
            $r['guardian'] = primary_guardian((int) $r['pupil_id']);
            $d['inv'] = $r;
        }
    } elseif ($tab === 'structure') {
        $d['items'] = rows("SELECT f.*, GROUP_CONCAT(fl.level_id) level_ids FROM fee_items f LEFT JOIN fee_item_levels fl ON fl.fee_item_id=f.id WHERE f.term_id=? GROUP BY f.id ORDER BY f.optional, f.category, f.name", [$tid]);
        $d['levels'] = rows('SELECT * FROM levels ORDER BY ord');
        $d['hasInv'] = (bool) val('SELECT 1 FROM invoices WHERE term_id=? LIMIT 1', [$tid]);
    } elseif ($tab === 'debtors') {
        $rows = array_values(array_filter(rows($balSql . ' ORDER BY p.last_name'), fn($r) => (int) $r['bal'] > 0));
        $open = rows("SELECT i.pupil_id, MIN(i.due_on) oldest FROM invoices i WHERE i.status<>'Cancelled' AND (SELECT COALESCE(SUM(x.amount_p),0) FROM invoice_items x WHERE x.invoice_id=i.id) - i.discount_p > (SELECT COALESCE(SUM(x.amount_p),0) FROM payments x WHERE x.invoice_id=i.id AND x.kind='payment' AND x.status IN ($OK)) GROUP BY i.pupil_id");
        $oldest = array_column($open, 'oldest', 'pupil_id');
        $last = array_column(rows("SELECT pupil_id, MAX(pay_date) d FROM payments WHERE kind='payment' AND status IN ($OK) GROUP BY pupil_id"), 'd', 'pupil_id');
        foreach ($rows as &$r) { $o = $oldest[$r['id']] ?? null; $r['age'] = $o ? (int) ((strtotime(today()) - strtotime($o)) / 86400) : 0; $r['last'] = $last[$r['id']] ?? null; $r['g'] = primary_guardian((int) $r['id']); }
        unset($r);
        usort($rows, fn($a, $b) => $b['bal'] <=> $a['bal']);
        $d += ['list' => $rows, 'tsum' => Finance::termSummary($tid), 'roll' => (int) val("SELECT COUNT(*) FROM pupils WHERE status='Active'"),
               'overdue' => array_values(array_filter(rows($invSql . "i.status<>'Cancelled' AND i.due_on < CURDATE()"), fn($i) => $ist($i) === 'Overdue')),
               'reminders' => (int) val("SELECT COUNT(*) FROM outbox WHERE dedupe_key LIKE 'rem:%' AND created_at >= ?", [$term['start_date']])];
    } elseif ($tab === 'discounts') {
        $d['list'] = rows('SELECT s.*, p.first_name, p.last_name, p.sex, c.name class_name, u.name requester, a.name approver FROM scholarships s JOIN pupils p ON p.id=s.pupil_id LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN users u ON u.id=s.requested_by LEFT JOIN users a ON a.id=s.approved_by ORDER BY s.created_at DESC, s.id DESC');
        $d['roll'] = (int) val("SELECT COUNT(*) FROM pupils WHERE status='Active'");
        $d['siblings'] = (int) val("SELECT COUNT(*) FROM pupils p JOIN pupil_guardians pg ON pg.pupil_id=p.id AND pg.is_primary=1 WHERE p.status='Active' AND EXISTS (SELECT 1 FROM pupils q JOIN pupil_guardians qg ON qg.pupil_id=q.id AND qg.is_primary=1 WHERE q.status='Active' AND qg.guardian_id=pg.guardian_id AND (q.dob < p.dob OR (q.dob = p.dob AND q.id < p.id)))");
        $d['pupils'] = rows("SELECT p.id, p.first_name, p.last_name, c.name class_name FROM pupils p LEFT JOIN classes c ON c.id=p.class_id WHERE p.status='Active' ORDER BY p.last_name, p.first_name");
    } elseif ($tab === 'closing') {
        $d['mine'] = row("SELECT COUNT(*) n, COALESCE(SUM(IF(method='Cash',amount_p,0)),0) cash, COALESCE(SUM(IF(method<>'Cash',amount_p,0)),0) other FROM payments WHERE pay_date=CURDATE() AND recorded_by=? AND kind='payment' AND status IN ('Successful','Manually Verified','Pending')", [current_user()['id']]);
        $d['closedToday'] = (bool) val('SELECT 1 FROM closings WHERE cdate=CURDATE() AND cashier_id=?', [current_user()['id']]);
        $d['list'] = rows('SELECT c.*, u.name cashier, a.name approver FROM closings c JOIN users u ON u.id=c.cashier_id LEFT JOIN users a ON a.id=c.approved_by ORDER BY c.cdate DESC, c.id DESC');
        $d['today'] = rows("SELECT py.recorded_by, u.name, py.method, py.amount_p FROM payments py LEFT JOIN users u ON u.id=py.recorded_by WHERE py.pay_date=CURDATE() AND py.kind='payment' AND py.status IN ($OK)");
    } elseif ($tab === 'recon') {
        $f = (string) input('rf', date('Y-m-d', strtotime('-13 days'))); $to = (string) input('rt', today());
        if (!rng_date_ok($f)) $f = date('Y-m-d', strtotime('-13 days'));
        if (!rng_date_ok($to) || $to < $f) $to = today();
        $d += ['rf' => $f, 'rt' => $to, 'ps' => rows("SELECT py.*, pu.first_name, pu.last_name FROM payments py JOIN pupils pu ON pu.id=py.pupil_id WHERE py.kind='payment' AND py.pay_date BETWEEN ? AND ? ORDER BY py.pay_date", [$f, $to]),
               'match' => $_SESSION['recon_match'] ?? null];
        unset($_SESSION['recon_match']);
    } elseif ($tab === 'expenses') {
        $d['list'] = rows('SELECT x.*, u.name recorder FROM expenses x LEFT JOIN users u ON u.id=x.recorded_by WHERE ' . rng_sql('x.edate') . ' ORDER BY x.edate DESC, x.id DESC');
        $d['all'] = rows('SELECT * FROM expenses');
        $d['got'] = (int) val("SELECT COALESCE(SUM(amount_p),0) FROM payments WHERE kind='payment' AND status IN ($OK) AND pay_date BETWEEN ? AND ?", [$term['start_date'], $tEnd]);
    }
    // the "＋ Record payment" dialog lives on every tab: each pupil's balance shows when chosen
    if (can('fin.collect')) $d['payPupils'] = rows($balSql . ' ORDER BY p.last_name, p.first_name');
    render('app/finance', $d, 'app');
}

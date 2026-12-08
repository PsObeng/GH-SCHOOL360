<?php
/** Exits, welfare & safeguarding, health, library and inventory (spec Modules 10, 15–20). */
final class Exits
{
    public static function create(array $v): int
    {
        must('exit.manage');
        $p = row('SELECT * FROM pupils WHERE id=?', [(int) $v['pupil_id']]);
        if (!$p || $p['status'] !== 'Active') throw new DomainError('Pupil is not active.');
        if (val("SELECT 1 FROM exits WHERE pupil_id=? AND status='Clearance'", [$p['id']])) throw new DomainError('An exit request is already open for this pupil.');
        if (mb_strlen(trim($v['reason'] ?? '')) < 4) throw new DomainError('Give the reason for leaving.');
        $id = insert('exits', ['pupil_id' => $p['id'], 'type' => $v['type'] === 'Transfer' ? 'Transfer' : 'Withdrawal', 'reason' => $v['reason'], 'exit_date' => $v['exit_date'] ?: today(), 'destination' => $v['destination'] ?? null, 'created_by' => current_user()['id']]);
        audit('create', 'exits', $id, null, ['pupil' => $p['pupil_no'], 'type' => $v['type']]);
        return $id;
    }

    public static function checks(array $e): array
    {
        return ['balance' => Finance::balance((int) $e['pupil_id']), 'loans' => (int) val("SELECT COUNT(*) FROM loans WHERE borrower_type='pupil' AND borrower_id=? AND returned_on IS NULL", [$e['pupil_id']])];
    }

    public static function clear(int $id, string $key, bool $waive = false): void
    {
        $e = row('SELECT * FROM exits WHERE id=?', [$id]);
        if (!$e || $e['status'] !== 'Clearance') throw new DomainError('This exit is not in clearance.');
        if (!in_array($key, ['academic', 'finance', 'library', 'assets'], true)) throw new DomainError('Unknown clearance.');
        $ck = self::checks($e);
        if ($key === 'finance') {
            must('fin.view');
            if ($waive) { must('fin.approve'); update('exits', ['balance_waived' => 1], 'id=?', [$id]); $e['balance_waived'] = 1; }
            if ($ck['balance'] > 0 && !$e['balance_waived']) throw new DomainError('Outstanding balance of ' . ghs($ck['balance']) . ' must be settled or waived first.');
        } else must('exit.manage');
        if ($key === 'library' && $ck['loans']) throw new DomainError($ck['loans'] . ' library item(s) still on loan.');
        update('exits', ['clr_' . $key => 1], 'id=?', [$id]);
        audit('clear', 'exits', $id, null, [$key => true, 'waived' => $waive]);
    }

    public static function approve(int $id): void
    {
        must('pro.decide');
        $e = row('SELECT * FROM exits WHERE id=?', [$id]);
        if (!($e['clr_academic'] && $e['clr_finance'] && $e['clr_library'] && $e['clr_assets'])) throw new DomainError('All clearances must be completed first.');
        tx(function () use ($e) {
            $status = $e['type'] === 'Transfer' ? 'Transferred' : 'Withdrawn';
            q('UPDATE pupils SET status=?, exit_date=? WHERE id=?', [$status, $e['exit_date'], $e['pupil_id']]);
            q('UPDATE enrolments SET status=? WHERE pupil_id=? AND year_id=?', [$status, $e['pupil_id'], current_year_id()]);
            q('UPDATE users SET active=0 WHERE pupil_id=?', [$e['pupil_id']]);
            update('exits', ['status' => 'Completed', 'cert_no' => next_no('tc' . date('Y'), 'TC/' . date('Y') . '/', 4)], 'id=?', [$e['id']]);
            audit('approve', 'exits', $e['id'], null, ['status' => $status]);
        });
    }
}

final class Welfare
{
    const STEPS = ['Reported', 'Under Review', 'Action Taken', 'Follow-up', 'Closed'];
    const CATEGORIES = ['Attendance concern', 'Behaviour', 'Bullying', 'Emotional wellbeing', 'Neglect concern', 'Physical harm concern', 'Learning difficulty', 'Family circumstances', 'Health / nutrition', 'Other'];

    /** Safeguarding cases are visible only to the lead (saf.manage), the reporter and the assignee. */
    public static function visibleSql(array $u): array
    {
        if (can('saf.manage', $u)) return ['1=1', []];
        if (can('wel.view', $u)) return ["(w.type<>'Safeguarding' OR w.reported_by=? OR w.assigned_to=?)", [$u['id'], $u['id']]];
        return ['(w.reported_by=? OR w.assigned_to=?)', [$u['id'], $u['id']]];
    }

    public static function report(array $v): int
    {
        if (!can_any(['wel.edit', 'saf.manage', 'att.take', 'hlt.edit'])) throw new DomainError('You cannot file a concern.');
        if (empty($v['pupil_id']) || trim($v['concern'] ?? '') === '' || empty($v['occurred_on']) || empty($v['category'])) throw new DomainError('Pupil, date, category and description are mandatory.');
        $type = in_array($v['type'] ?? '', ['Welfare', 'Safeguarding', 'Discipline'], true) ? $v['type'] : 'Welfare';
        $ref = next_no('case' . $type . date('Y'), ($type === 'Safeguarding' ? 'SG' : ($type === 'Discipline' ? 'DS' : 'WF')) . '/' . date('Y') . '/', 4);
        $id = insert('welfare_cases', ['ref' => $ref, 'type' => $type, 'pupil_id' => (int) $v['pupil_id'], 'category' => $v['category'], 'concern' => $v['concern'], 'occurred_on' => $v['occurred_on'], 'risk' => $v['risk'] ?? 'Low', 'reported_by' => current_user()['id']]);
        Messaging::notifyRole('welfare', 'New ' . strtolower($type) . ' concern ' . $ref . ' requires review.', 'app/welfare/' . $id);
        audit('create', 'welfare_cases', $id, null, ['ref' => $ref, 'type' => $type]);
        return $id;
    }

    public static function act(int $id, array $v): void
    {
        $c = row('SELECT * FROM welfare_cases WHERE id=?', [$id]);
        must($c['type'] === 'Safeguarding' ? 'saf.manage' : 'wel.edit');
        if ($c['status'] === 'Closed') throw new DomainError('Case is closed.');
        if (trim($v['action_text'] ?? '') === '') throw new DomainError('Describe the action taken.');
        $status = in_array($v['status'] ?? '', self::STEPS, true) ? $v['status'] : $c['status'];
        $set = ['status' => $status];
        if (!empty($v['risk'])) $set['risk'] = $v['risk'];
        if (!empty($v['assigned_to'])) $set['assigned_to'] = (int) $v['assigned_to'];
        update('welfare_cases', $set, 'id=?', [$id]);
        insert('case_actions', ['case_id' => $id, 'action_text' => $v['action_text'], 'referral' => $v['referral'] ?? null, 'guardian_notified' => !empty($v['guardian_notified']) ? 1 : 0, 'status_after' => $status, 'by_name' => current_user()['name']]);
        audit('action', 'welfare_cases', $id, ['status' => $c['status'], 'risk' => $c['risk']], $set);
    }
}

final class Health
{
    public static function visit(array $v): int
    {
        must('hlt.edit');
        if (empty($v['pupil_id']) || trim($v['complaint'] ?? '') === '' || trim($v['action_taken'] ?? '') === '') throw new DomainError('Pupil, complaint and action are required.');
        $id = insert('clinic_visits', ['pupil_id' => (int) $v['pupil_id'], 'vdate' => date('Y-m-d H:i:s'), 'complaint' => $v['complaint'], 'action_taken' => $v['action_taken'], 'medicine' => ($v['medicine'] ?? '') ?: null, 'outcome' => $v['outcome'] ?? 'Returned to class', 'guardian_notified' => !empty($v['notify']) ? 1 : 0, 'recorded_by' => current_user()['id']]);
        if (!empty($v['notify'])) {
            $p = row('SELECT first_name FROM pupils WHERE id=?', [$v['pupil_id']]);
            Messaging::toGuardian((int) $v['pupil_id'], 'clinic', ['name' => $p['first_name'], 'complaint' => $v['complaint'], 'action' => $v['action_taken'] . '.', 'phone' => school('phone')]);
        }
        audit('create', 'clinic_visits', $id);
        return $id;
    }

    public static function saveProfile(int $pupilId, array $v): void
    {
        must('hlt.edit');
        q('INSERT INTO health_profiles (pupil_id, blood_group, allergies, conditions, nhis_no, nhis_expiry, emergency_notes) VALUES (?,?,?,?,?,?,?)
           ON DUPLICATE KEY UPDATE blood_group=VALUES(blood_group), allergies=VALUES(allergies), conditions=VALUES(conditions), nhis_no=VALUES(nhis_no), nhis_expiry=VALUES(nhis_expiry), emergency_notes=VALUES(emergency_notes)',
            [$pupilId, $v['blood_group'] ?: null, $v['allergies'] ?: null, $v['conditions'] ?: null, $v['nhis_no'] ?: null, $v['nhis_expiry'] ?: null, $v['emergency_notes'] ?: null]);
        audit('update', 'health_profiles', $pupilId);
    }

    public static function nhisDue(int $days = 60): array
    {
        return rows("SELECT h.*, p.first_name, p.last_name, p.pupil_no, c.name AS class_name FROM health_profiles h JOIN pupils p ON p.id=h.pupil_id AND p.status='Active' LEFT JOIN classes c ON c.id=p.class_id WHERE h.nhis_expiry IS NOT NULL AND h.nhis_expiry <= CURDATE() + INTERVAL ? DAY ORDER BY h.nhis_expiry", [$days]);
    }
}

final class Library
{
    public static function available(int $bookId): int
    {
        $b = row('SELECT copies, lost_damaged FROM books WHERE id=?', [$bookId]);
        return (int) $b['copies'] - (int) $b['lost_damaged'] - (int) val('SELECT COUNT(*) FROM loans WHERE book_id=? AND returned_on IS NULL', [$bookId]);
    }

    public static function lend(int $bookId, string $type, int $borrowerId): void
    {
        must('lib.edit');
        if (self::available($bookId) <= 0) throw new DomainError('No copies available.');
        $open = (int) val('SELECT COUNT(*) FROM loans WHERE borrower_type=? AND borrower_id=? AND returned_on IS NULL', [$type, $borrowerId]);
        $lim = (int) school('library_max_loans', 2);
        if ($open >= $lim) throw new DomainError("Borrower already has $open item(s) — limit is $lim.");
        $id = insert('loans', ['book_id' => $bookId, 'borrower_type' => $type, 'borrower_id' => $borrowerId, 'out_on' => today(), 'due_on' => date('Y-m-d', strtotime('+' . (int) school('library_loan_days', 14) . ' days'))]);
        audit('lend', 'loans', $id);
    }

    public static function giveBack(int $loanId, string $condition): void
    {
        must('lib.edit');
        $l = row('SELECT * FROM loans WHERE id=?', [$loanId]);
        if ($l['returned_on']) throw new DomainError('Already returned.');
        update('loans', ['returned_on' => today(), 'return_condition' => $condition], 'id=?', [$loanId]);
        if (in_array($condition, ['Lost', 'Damaged'], true)) q('UPDATE books SET lost_damaged=lost_damaged+1 WHERE id=?', [$l['book_id']]);
        audit('return', 'loans', $loanId, null, ['condition' => $condition]);
    }

    public static function status(array $l): string
    {
        if ($l['returned_on']) return $l['return_condition'] === 'Lost' ? 'Lost' : 'Returned';
        return $l['due_on'] < today() ? 'Overdue' : 'Borrowed';
    }
}

final class Inventory
{
    public static function qty(int $itemId): int
    {
        return (int) val("SELECT COALESCE(SUM(IF(direction='IN', qty, -qty)),0) FROM stock_moves WHERE item_id=?", [$itemId]);
    }
    public static function status(array $it): string
    {
        $q = self::qty((int) $it['id']);
        return $q <= 0 ? 'Out of Stock' : ($q <= (int) $it['min_qty'] ? 'Low' : 'In Stock');
    }
    public static function move(int $itemId, string $dir, int $qty, string $note): void
    {
        must('inv.edit');
        if ($qty <= 0) throw new DomainError('Quantity must be positive.');
        if ($dir === 'OUT' && $qty > self::qty($itemId)) throw new DomainError('Only ' . self::qty($itemId) . ' in stock.');
        insert('stock_moves', ['item_id' => $itemId, 'direction' => $dir === 'OUT' ? 'OUT' : 'IN', 'qty' => $qty, 'mdate' => today(), 'note' => $note ?: null, 'by_name' => current_user()['name']]);
        $it = row('SELECT * FROM stock_items WHERE id=?', [$itemId]);
        if (self::status($it) !== 'In Stock') Messaging::notifyRole('bursar', $it['name'] . ' is ' . strtolower(self::status($it)) . ' (' . self::qty($itemId) . ' ' . $it['unit'] . ').', 'app/inventory');
        audit('move', 'stock_items', $itemId, null, ['dir' => $dir, 'qty' => $qty]);
    }
}

/** Activate a new academic year: pupils move to the classes set by applied promotions. */
function activate_year(int $yearId): int
{
    must('set.edit');
    $t = row('SELECT * FROM terms WHERE year_id=? ORDER BY start_date LIMIT 1', [$yearId]);
    if (!$t) throw new DomainError('Create terms for this year first.');
    return tx(function () use ($yearId, $t) {
        $moved = 0;
        foreach (rows("SELECT e.pupil_id, e.class_id FROM enrolments e JOIN pupils p ON p.id=e.pupil_id AND p.status='Active' WHERE e.year_id=? AND e.status='Active'", [$yearId]) as $e) {
            q('UPDATE pupils SET class_id=?, next_class_id=NULL WHERE id=?', [$e['class_id'], $e['pupil_id']]); $moved++;
        }
        $before = current_year_id();
        q("UPDATE academic_years SET status='Closed' WHERE id=?", [$before]);
        q("UPDATE academic_years SET status='Active' WHERE id=?", [$yearId]);
        q("UPDATE terms SET status='Active' WHERE id=?", [$t['id']]);
        set_setting('current_year_id', $yearId); set_setting('current_term_id', $t['id']); set_setting('admission_year_id', $yearId);
        audit('activate-year', 'settings', $yearId, ['current_year_id' => $before], ['current_year_id' => $yearId, 'moved' => $moved]);
        return $moved;
    });
}

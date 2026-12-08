<?php
/**
 * Fees & finance (spec Module 11). All amounts in pesewas.
 * Controls: reference-number idempotency, MoMo verification, separation of duties on reversals
 * and cashier closings, credit notes instead of edits, invoices cancelled only when unpaid.
 */
final class Finance
{
    const METHODS = ['Cash', 'MTN Mobile Money', 'Telecel Cash', 'AirtelTigo Money', 'Bank Deposit', 'Cheque', 'Card / Online'];
    const OK = ['Successful', 'Manually Verified'];
    const CATEGORIES = ['Tuition', 'Feeding', 'Books & Stationery', 'Care Supplies', 'PTA Levy', 'ICT', 'Sports & Culture', 'Examination', 'Transport', 'Admission', 'Other'];
    const EXPENSE_CATS = ['Salaries & Wages', 'Utilities (ECG/Water)', 'Feeding Supplies', 'Teaching Materials', 'Repairs & Maintenance', 'Fuel & Transport', 'Stationery & Printing', 'Internet & Telephone', 'Taxes & SSNIT', 'Events', 'Other'];

    public static function structure(int $termId, int $levelId): array
    {
        return rows('SELECT f.* FROM fee_items f JOIN fee_item_levels fl ON fl.fee_item_id=f.id WHERE f.term_id=? AND fl.level_id=? ORDER BY f.optional, f.category', [$termId, $levelId]);
    }

    public static function invoiceTotal(int $invoiceId): int
    {
        $i = row('SELECT discount_p FROM invoices WHERE id=?', [$invoiceId]);
        return (int) val('SELECT COALESCE(SUM(amount_p),0) FROM invoice_items WHERE invoice_id=?', [$invoiceId]) - (int) ($i['discount_p'] ?? 0);
    }
    public static function paidOn(int $invoiceId): int
    {
        return (int) val("SELECT COALESCE(SUM(amount_p),0) FROM payments WHERE invoice_id=? AND kind='payment' AND status IN ('Successful','Manually Verified')", [$invoiceId]);
    }
    public static function invStatus(array $inv): string
    {
        if ($inv['status'] === 'Cancelled') return 'Cancelled';
        $t = self::invoiceTotal((int) $inv['id']); $p = self::paidOn((int) $inv['id']);
        if ($p >= $t) return 'Paid';
        if ($p > 0) return 'Part Paid';
        return $inv['due_on'] && $inv['due_on'] < today() ? 'Overdue' : 'Unpaid';
    }
    public static function billed(int $pupilId): int
    {
        return (int) val("SELECT COALESCE(SUM(ii.amount_p),0) FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id WHERE i.pupil_id=? AND i.status<>'Cancelled'", [$pupilId])
            - (int) val("SELECT COALESCE(SUM(discount_p),0) FROM invoices WHERE pupil_id=? AND status<>'Cancelled'", [$pupilId]);
    }
    public static function paid(int $pupilId): int
    {
        return (int) val("SELECT COALESCE(SUM(IF(kind='refund', -amount_p, amount_p)),0) FROM payments WHERE pupil_id=? AND status IN ('Successful','Manually Verified')", [$pupilId]);
    }
    public static function balance(int $pupilId): int { return self::billed($pupilId) - self::paid($pupilId); }

    /** Position among active siblings (0 = eldest by pupil number) — younger siblings get the sibling discount. */
    public static function siblingRank(int $pupilId): int
    {
        $g = primary_guardian($pupilId); if (!$g) return 0;
        $ids = array_map('intval', array_column(rows("SELECT p.id FROM pupils p JOIN pupil_guardians pg ON pg.pupil_id=p.id WHERE pg.guardian_id=? AND p.status='Active' ORDER BY p.pupil_no", [$g['id']]), 'id'));
        $i = array_search($pupilId, $ids, true);
        return $i === false ? 0 : $i;
    }

    public static function generateInvoice(int $pupilId, int $termId, bool $includeAdmission = false, bool $silent = false): int
    {
        if (!$silent) must('fin.invoice');
        $p = row('SELECT p.*, c.level_id, c.name AS class_name FROM pupils p JOIN classes c ON c.id=p.class_id WHERE p.id=?', [$pupilId]);
        if (!$p || $p['status'] !== 'Active') throw new DomainError('Pupil is not active.');
        if (val("SELECT 1 FROM invoices WHERE pupil_id=? AND term_id=? AND type='Term' AND status<>'Cancelled'", [$pupilId, $termId])) throw new DomainError('A term invoice already exists for ' . $p['first_name'] . ' this term.');
        $route = $p['route_id'] ? row('SELECT * FROM routes WHERE id=?', [$p['route_id']]) : null;
        $items = [];
        foreach (self::structure($termId, (int) $p['level_id']) as $f) {
            if ($f['category'] === 'Admission' && !$includeAdmission) continue;
            if ($f['category'] === 'Transport') { if (!$route) continue; $f['amount_p'] = $route['fee_p'] ?: $f['amount_p']; $f['name'] .= ' — ' . $route['name']; }
            elseif ($f['category'] === 'Feeding') { if (!$p['feeding']) continue; }
            elseif ($f['optional'] && $f['category'] !== 'Admission') continue;
            $items[] = ['category' => $f['category'], 'description' => $f['name'], 'amount_p' => (int) $f['amount_p']];
        }
        if (!$items) throw new DomainError('No fee structure is configured for ' . $p['class_name'] . ' this term.');
        $discount = 0;
        foreach (rows("SELECT * FROM scholarships WHERE pupil_id=? AND status='Approved' AND (term_id IS NULL OR term_id=?)", [$pupilId, $termId]) as $s) {
            $cats = array_map('trim', explode(',', $s['applies_to']));
            $base = array_sum(array_map(fn($i) => in_array($i['category'], $cats, true) ? $i['amount_p'] : 0, $items));
            $discount += $s['kind'] === 'Percent' ? (int) round($base * (float) $s['value'] / 100) : min((int) round((float) $s['value'] * 100), $base);
        }
        $sib = (float) school('sibling_discount_pct', 5);
        if ($sib > 0 && self::siblingRank($pupilId) > 0) {
            $tuition = array_sum(array_map(fn($i) => $i['category'] === 'Tuition' ? $i['amount_p'] : 0, $items));
            $discount += (int) round($tuition * $sib / 100);
        }
        return tx(function () use ($pupilId, $termId, $items, $discount) {
            $no = next_no('invoice' . date('Y'), 'INV/' . date('Y') . '/', 5);
            $due = val('SELECT fee_due FROM terms WHERE id=?', [$termId]);
            $id = insert('invoices', ['invoice_no' => $no, 'pupil_id' => $pupilId, 'term_id' => $termId, 'type' => 'Term', 'discount_p' => $discount, 'issued_on' => today(), 'due_on' => $due ?: null, 'created_by' => current_user()['id'] ?? null]);
            foreach ($items as $it) insert('invoice_items', $it + ['invoice_id' => $id]);
            audit('create', 'invoices', $id, null, ['no' => $no, 'total' => ghs(self::invoiceTotal($id))]);
            return $id;
        });
    }

    public static function bulkInvoice(int $termId, ?int $classId): array
    {
        must('fin.invoice');
        $ok = 0; $skip = 0;
        foreach (rows("SELECT id FROM pupils WHERE status='Active'" . ($classId ? ' AND class_id=' . $classId : '')) as $p) {
            try { self::generateInvoice((int) $p['id'], $termId, false, true); $ok++; } catch (DomainError $e) { $skip++; }
        }
        audit('bulk-invoice', 'invoices', $termId, null, ['created' => $ok, 'skipped' => $skip]);
        return [$ok, $skip];
    }

    public static function oldestOpen(int $pupilId): ?int
    {
        foreach (rows("SELECT * FROM invoices WHERE pupil_id=? AND status<>'Cancelled' ORDER BY issued_on, id", [$pupilId]) as $i)
            if (self::invStatus($i) !== 'Paid') return (int) $i['id'];
        return null;
    }

    /**
     * Record a payment. Office MoMo/bank entries stay Pending until an accountant verifies them
     * (when the setting is on); portal MoMo payments are confirmed by the provider callback.
     */
    public static function pay(array $v, string $channel = 'Office'): int
    {
        if ($channel === 'Office') must('fin.collect');
        $amount = to_p($v['amount'] ?? null);
        if (!$amount || $amount <= 0) throw new DomainError('Amount must be greater than zero.');
        $method = $v['method'] ?? '';
        if (!in_array($method, self::METHODS, true)) throw new DomainError('Choose a payment method.');
        $ref = trim($v['reference'] ?? '');
        if ($method !== 'Cash' && $ref === '') throw new DomainError('A transaction/reference number is required for ' . $method . '.');
        if ($ref !== '' && val("SELECT 1 FROM payments WHERE LOWER(reference)=LOWER(?) AND status<>'Failed'", [$ref])) throw new DomainError('Reference ' . $ref . ' was already used — possible duplicate payment.');
        $date = $v['pay_date'] ?? today();
        if ($date > today()) throw new DomainError('Payment date cannot be in the future.');
        $pupil = row('SELECT * FROM pupils WHERE id=?', [(int) $v['pupil_id']]);
        if (!$pupil) throw new DomainError('Choose a pupil.');
        $verifyNeeded = $method !== 'Cash' && $channel === 'Office' && school('momo_needs_verification', '1') === '1';
        $status = $channel === 'Portal' ? 'Pending' : ($verifyNeeded ? 'Pending' : 'Successful');
        return tx(function () use ($v, $amount, $method, $ref, $date, $pupil, $status, $channel) {
            $no = next_no('receipt' . date('Y'), school('receipt_prefix', 'RCT/') . date('Y') . '/', 6);
            $inv = !empty($v['invoice_id']) ? (int) $v['invoice_id'] : self::oldestOpen((int) $pupil['id']);
            $id = insert('payments', [
                'receipt_no' => $no, 'pupil_id' => $pupil['id'], 'invoice_id' => $inv, 'amount_p' => $amount, 'method' => $method, 'reference' => $ref ?: null,
                'payer' => $v['payer'] ?? null, 'payer_phone' => !empty($v['payer_phone']) ? norm_phone($v['payer_phone']) : null, 'pay_date' => $date, 'status' => $status,
                'channel' => $channel, 'recorded_by' => current_user()['id'] ?? null, 'provider_token' => $channel === 'Portal' ? bin2hex(random_bytes(16)) : null,
            ]);
            audit('create', 'payments', $id, null, ['no' => $no, 'amount' => ghs($amount), 'method' => $method, 'status' => $status]);
            if ($status === 'Successful') self::confirmed($id);
            elseif ($channel === 'Office') Messaging::notifyRole('accountant', 'Receipt ' . $no . ' (' . ghs($amount) . ' by ' . $method . ') for ' . $pupil['first_name'] . ' ' . $pupil['last_name'] . ' is awaiting verification.', 'app/finance?tab=payments');
            return $id;
        });
    }

    /** After a payment is confirmed: SMS receipt, and a thank-you when the term is cleared. */
    public static function confirmed(int $paymentId): void
    {
        $p = row('SELECT py.*, pu.first_name FROM payments py JOIN pupils pu ON pu.id=py.pupil_id WHERE py.id=?', [$paymentId]);
        if (school('sms_receipts', '1') === '1')
            Messaging::toGuardian((int) $p['pupil_id'], 'receipt', ['amount' => ghs($p['amount_p']), 'name' => $p['first_name'], 'no' => $p['receipt_no'], 'balance' => ghs(max(0, self::balance((int) $p['pupil_id'])))], 'rcpt:' . $paymentId);
    }

    public static function verify(int $id, bool $ok, string $note = ''): void
    {
        must('fin.approve');
        $p = row('SELECT * FROM payments WHERE id=?', [$id]);
        if (!$p || $p['status'] !== 'Pending') throw new DomainError('Only pending payments can be verified.');
        if ((int) $p['recorded_by'] === (int) current_user()['id']) throw new DomainError('Separation of duties: you recorded this payment, so another officer must verify it.');
        update('payments', ['status' => $ok ? 'Manually Verified' : 'Failed', 'verified_by' => current_user()['id'], 'verified_at' => date('Y-m-d H:i:s')], 'id=?', [$id]);
        audit('verify', 'payments', $id, ['status' => 'Pending'], ['status' => $ok ? 'Manually Verified' : 'Failed'], $note ?: null);
        if ($ok) self::confirmed($id);
        if ($p['recorded_by']) Messaging::notifyUser((int) $p['recorded_by'], 'Receipt ' . $p['receipt_no'] . ' (' . ghs($p['amount_p']) . ') was ' . ($ok ? 'verified' : 'marked failed') . ' by ' . current_user()['name'] . '.' . ($note !== '' ? ' Note: ' . $note : ''), 'app/finance?tab=payments');
    }

    public static function reverse(int $id, string $reason): void
    {
        must('fin.reverse');
        $p = row('SELECT * FROM payments WHERE id=?', [$id]);
        if (!$p || !in_array($p['status'], self::OK, true)) throw new DomainError('Only successful payments can be reversed.');
        $u = current_user();
        if ((int) $p['recorded_by'] === (int) $u['id'] && $u['role'] !== 'super') throw new DomainError('Separation of duties: the cashier who recorded a payment cannot reverse it.');
        if (mb_strlen(trim($reason)) < 5) throw new DomainError('A reason is required.');
        update('payments', ['status' => 'Reversed', 'reversal_reason' => $reason], 'id=?', [$id]);
        audit('reverse', 'payments', $id, ['status' => $p['status']], ['status' => 'Reversed'], $reason);
        if ($p['recorded_by'] && (int) $p['recorded_by'] !== (int) $u['id']) Messaging::notifyUser((int) $p['recorded_by'], 'Receipt ' . $p['receipt_no'] . ' (' . ghs($p['amount_p']) . ') was reversed by ' . $u['name'] . ': ' . $reason, 'app/finance?tab=payments');
    }

    public static function refund(int $pupilId, $amount, string $method, string $reason): int
    {
        must('fin.reverse');
        $amt = to_p($amount); $credit = -self::balance($pupilId);
        if (!$amt || $amt <= 0) throw new DomainError('Enter a valid amount.');
        if ($amt > $credit) throw new DomainError('Refund cannot exceed the credit balance (' . ghs(max(0, $credit)) . ').');
        if (mb_strlen(trim($reason)) < 5) throw new DomainError('A reason is required.');
        $no = next_no('refund' . date('Y'), 'RFD/' . date('Y') . '/', 5);
        $id = insert('payments', ['receipt_no' => $no, 'pupil_id' => $pupilId, 'amount_p' => $amt, 'method' => $method, 'pay_date' => today(), 'status' => 'Successful', 'kind' => 'refund', 'recorded_by' => current_user()['id']]);
        audit('refund', 'payments', $id, null, ['amount' => ghs($amt)], $reason);
        return $id;
    }

    public static function cancelInvoice(int $id, string $reason): void
    {
        must('fin.approve');
        if (self::paidOn($id) > 0) throw new DomainError('Invoice has payments. Reverse them first or issue a credit note.');
        if (mb_strlen(trim($reason)) < 5) throw new DomainError('A reason is required.');
        update('invoices', ['status' => 'Cancelled', 'cancel_reason' => $reason], 'id=?', [$id]);
        audit('cancel', 'invoices', $id, null, null, $reason);
    }

    public static function creditNote(int $id, $amount, string $reason): void
    {
        must('fin.approve');
        $amt = to_p($amount);
        if (!$amt || $amt <= 0 || $amt > self::invoiceTotal($id)) throw new DomainError('Invalid credit amount.');
        if (mb_strlen(trim($reason)) < 5) throw new DomainError('A reason is required.');
        insert('invoice_items', ['invoice_id' => $id, 'category' => 'Credit Note', 'description' => 'Credit note: ' . $reason, 'amount_p' => -$amt]);
        audit('credit-note', 'invoices', $id, null, ['amount' => ghs($amt)], $reason);
    }

    public static function addCharge(int $pupilId, int $termId, string $category, string $desc, $amount): int
    {
        must('fin.invoice');
        $amt = to_p($amount);
        if (!$amt || $amt <= 0 || trim($desc) === '') throw new DomainError('Enter a description and amount.');
        $no = next_no('invoice' . date('Y'), 'INV/' . date('Y') . '/', 5);
        $id = insert('invoices', ['invoice_no' => $no, 'pupil_id' => $pupilId, 'term_id' => $termId, 'type' => 'Other', 'issued_on' => today(), 'due_on' => date('Y-m-d', strtotime('+14 days')), 'created_by' => current_user()['id']]);
        insert('invoice_items', ['invoice_id' => $id, 'category' => $category, 'description' => $desc, 'amount_p' => $amt]);
        audit('create', 'invoices', $id, null, ['no' => $no, 'total' => ghs($amt)]);
        return $id;
    }

    public static function close(string $date, $counted, string $note): void
    {
        must('fin.collect');
        $u = current_user();
        if (val('SELECT 1 FROM closings WHERE cdate=? AND cashier_id=?', [$date, $u['id']])) throw new DomainError('You have already closed ' . fdate($date) . '.');
        $c = to_p($counted); if ($c === null) throw new DomainError('Enter the cash you counted.');
        $r = row("SELECT COUNT(*) n, COALESCE(SUM(IF(method='Cash',amount_p,0)),0) cash, COALESCE(SUM(IF(method<>'Cash',amount_p,0)),0) other FROM payments WHERE pay_date=? AND recorded_by=? AND kind='payment' AND status IN ('Successful','Manually Verified','Pending')", [$date, $u['id']]);
        $id = insert('closings', ['cdate' => $date, 'cashier_id' => $u['id'], 'tx_count' => $r['n'], 'expected_cash_p' => $r['cash'], 'non_cash_p' => $r['other'], 'counted_p' => $c, 'variance_p' => $c - (int) $r['cash'], 'note' => $note ?: null]);
        Messaging::notifyRole('accountant', 'Cashier closing for ' . fdate($date) . ' submitted by ' . $u['name'] . '.', 'app/finance?tab=closing');
        audit('create', 'closings', $id, null, ['expected' => ghs($r['cash']), 'counted' => ghs($c)]);
    }

    public static function approveClosing(int $id): void
    {
        must('fin.approve');
        $c = row('SELECT * FROM closings WHERE id=?', [$id]);
        if ((int) $c['cashier_id'] === (int) current_user()['id']) throw new DomainError('You cannot approve your own closing.');
        update('closings', ['status' => 'Approved', 'approved_by' => current_user()['id'], 'approved_at' => date('Y-m-d H:i:s')], 'id=?', [$id]);
        audit('approve', 'closings', $id);
        Messaging::notifyUser((int) $c['cashier_id'], 'Your till closing for ' . fdate($c['cdate']) . ' was approved by ' . current_user()['name'] . ((int) $c['variance_p'] !== 0 ? ' (variance ' . ghs($c['variance_p']) . ').' : '.'), 'app/finance?tab=closing');
    }

    public static function termSummary(int $termId): array
    {
        $billed = (int) val("SELECT COALESCE(SUM(ii.amount_p),0) FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id WHERE i.term_id=? AND i.status<>'Cancelled'", [$termId])
            - (int) val("SELECT COALESCE(SUM(discount_p),0) FROM invoices WHERE term_id=? AND status<>'Cancelled'", [$termId]);
        $collected = (int) val("SELECT COALESCE(SUM(p.amount_p),0) FROM payments p JOIN invoices i ON i.id=p.invoice_id WHERE i.term_id=? AND i.status<>'Cancelled' AND p.kind='payment' AND p.status IN ('Successful','Manually Verified')", [$termId]);
        return ['billed' => $billed, 'collected' => $collected, 'outstanding' => $billed - $collected, 'rate' => pct($collected, $billed)];
    }

    /** Aged arrears per pupil with a positive balance. */
    public static function debtors(?int $classId = null): array
    {
        $out = [];
        foreach (rows("SELECT p.id, p.pupil_no, p.first_name, p.last_name, p.sex, p.class_id FROM pupils p WHERE p.status='Active'" . ($classId ? ' AND p.class_id=' . $classId : '') . ' ORDER BY p.class_id, p.last_name') as $p) {
            $b = self::balance((int) $p['id']);
            if ($b > 0) { $p['balance'] = $b; $out[] = $p; }
        }
        usort($out, fn($a, $b) => $b['balance'] <=> $a['balance']);
        return $out;
    }

    public static function recordExpense(array $v): void
    {
        must('fin.expense');
        $amt = to_p($v['amount'] ?? null);
        if (!$amt || $amt <= 0 || trim($v['description'] ?? '') === '') throw new DomainError('Enter a description and amount.');
        $id = insert('expenses', ['edate' => $v['edate'] ?: today(), 'category' => $v['category'], 'description' => $v['description'], 'payee' => $v['payee'] ?? null, 'amount_p' => $amt, 'method' => $v['method'] ?? 'Cash', 'reference' => $v['reference'] ?? null, 'recorded_by' => current_user()['id'], 'status' => can('fin.approve') ? 'Approved' : 'Pending', 'approved_by' => can('fin.approve') ? current_user()['id'] : null]);
        audit('create', 'expenses', $id, null, ['amount' => ghs($amt), 'category' => $v['category']]);
        if (!can('fin.approve')) Messaging::notifyRole('accountant', 'Expense voucher of ' . ghs($amt) . ' (' . $v['category'] . ') from ' . current_user()['name'] . ' is awaiting approval.', 'app/finance?tab=expenses');
    }

    public static function decideExpense(int $id, bool $ok): void
    {
        must('fin.approve');
        $x = row('SELECT * FROM expenses WHERE id=?', [$id]);
        if ($x['status'] !== 'Pending') throw new DomainError('Already decided.');
        if ((int) $x['recorded_by'] === (int) current_user()['id']) throw new DomainError('You cannot approve an expense you recorded.');
        update('expenses', ['status' => $ok ? 'Approved' : 'Rejected', 'approved_by' => current_user()['id']], 'id=?', [$id]);
        audit($ok ? 'approve' : 'reject', 'expenses', $id);
        Messaging::notifyUser((int) $x['recorded_by'], 'Expense voucher ' . ($x['reference'] ? $x['reference'] . ' ' : '') . '(' . ghs($x['amount_p']) . ', ' . $x['description'] . ') was ' . ($ok ? 'approved' : 'rejected') . ' by ' . current_user()['name'] . '.', 'app/finance?tab=expenses');
    }
}

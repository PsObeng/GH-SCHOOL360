<?php
/* School fees & financial management — the specification's Pages.finance: page head with "＋ Record payment",
   stat cylinders (layout), then Overview | Payments & receipts | Invoices | Fee structure | Debtors & reminders |
   Scholarships & discounts | Cashier closing | Reconciliation | Expenses. Each working tab leads with its own
   row of eight stat cards. Receipts, invoices and payment actions open as dialogs from the row (?receipt=, ?inv=). */
$OKS = Finance::OK;
$pc = fn($p, $sub = null, $pid = null) => '<a class="who" href="' . url('app/pupils/' . ($pid ?? $p['pupil_id'] ?? $p['id']) . '?tab=fees') . '">' . pav($p['first_name'] . ' ' . $p['last_name'], $p['sex'] ?? null, 'p' . ($pid ?? $p['pupil_id'] ?? $p['id'])) . '<span><b>' . e($p['first_name'] . ' ' . $p['last_name']) . '</b>' . ($sub ? '<small>' . e($sub) . '</small>' : '') . '</span></a>';
$guard = fn($g) => $g ? '<span class="vstack"><b>' . e(trim($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name'])) . '</b><small>' . e(phone_fmt($g['phone'])) . '</small></span>' : '<span class="badge b-bad">No contact</span>';
$sum = fn(array $rs, string $k = 'amount_p') => array_sum(array_map(fn($r) => (int) $r[$k], $rs));
$hbar = function (array $data) {
    if (!$data) return '<div class="empty">No data</div>';
    $m = max(1, ...array_values($data)); $pal = ['#006B3F', '#CE1126', '#d4a90a', '#1b4f8a', '#7a1631', '#0a7d46', '#a8367f', '#2f6fb0'];
    $o = '<div>'; $i = 0; foreach ($data as $l => $v) $o .= '<div style="display:grid;grid-template-columns:minmax(80px,120px) 1fr minmax(70px,max-content);gap:8px;align-items:center;margin:5px 0;font-size:12.5px"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' . e($l) . '">' . e($l) . '</span><div style="background:var(--neu-bg);border-radius:6px;height:14px;overflow:hidden"><div style="height:100%;width:' . round($v / $m * 100, 1) . '%;background:' . $pal[$i++ % 8] . ';border-radius:6px"></div></div><b style="text-align:right">' . ghs($v) . '</b></div>';
    return $o . '</div>';
};
$tq = fn(array $extra = []) => '?' . e(http_build_query($extra + ['tab' => $tab, 'term' => $tid]));
$termName = trim(($term['year_name'] ?? '') . ' ' . ($term['name'] ?? ''));
$tEnd = $term['end_date'] ?: '9999-12-31';
?>
<div class="page-h"><div><h1>School fees &amp; financial management</h1><p>Ghana cedi (GH₵) · invoices → payment → receipt → ledger → reconciliation · posted transactions are never deleted</p></div>
<div class="row"><?php if (can('fin.collect')): ?><button type="button" class="btn gold" data-dlg="dlg-pay">＋ Record payment</button><?php endif; ?></div></div>
<?php $K = ''; ob_start(); ?>

<?php if ($tab === 'overview'): $days = []; for ($i = 13; $i >= 0; $i--) $days[] = date('Y-m-d', strtotime("-$i days")); ?>
<div class="grid g2">
  <div class="card"><h3>Collections by payment method (this term)</h3><?= $methods ? svg_donut(array_map(fn($v) => (int) round($v / 100), $methods), ['title' => 'Collections by payment method', 'money' => true, 'center' => 'GH₵']) : '<div class="empty">No payments yet this term.</div>' ?></div>
  <div class="card"><h3>Billing by fee category (this term)</h3><?= $hbar(array_map('intval', $cats)) ?></div>
  <div class="card" style="grid-column:1/-1"><h3>Daily collections — last 14 days</h3><div class="chart"><?= svg_bars(array_map(fn($x) => substr($x, 8), $days), [['name' => 'Collected', 'data' => array_map(fn($x) => ($daily[$x] ?? 0) / 100, $days), 'color' => '#006B3F']], ['money' => true, 'title' => 'Daily collections']) ?></div></div>
</div>

<?php elseif ($tab === 'payments'):
  $inTerm = array_filter($all, fn($p) => $p['pay_date'] >= $term['start_date'] && $p['pay_date'] <= $tEnd);
  $good = array_filter($inTerm, fn($p) => in_array($p['status'], $OKS, true) && $p['kind'] === 'payment');
  $tod = array_filter($all, fn($p) => $p['pay_date'] === today() && in_array($p['status'], $OKS, true) && $p['kind'] === 'payment');
  $pend = array_filter($all, fn($p) => $p['status'] === 'Pending'); $fail = array_filter($all, fn($p) => $p['status'] === 'Failed');
  $rev = array_filter($all, fn($p) => $p['status'] === 'Reversed'); $ref = array_filter($all, fn($p) => $p['kind'] === 'refund');
  $by = []; foreach ($good as $p) $by[$p['method']] = ($by[$p['method']] ?? 0) + (int) $p['amount_p']; arsort($by); $topM = array_key_first($by); $gs = $sum($good);
  $sm = Finance::termSummary($tid); ?>
<?php $K .= kpi_row([
  ['wine', 'Receipts this term', count($good), ghs($gs) . ' received'],
  ['green', 'Collected this term', ghs($gs), $sm['rate'] . '% of what was billed'],
  ['info', 'Collected today', ghs($sum($tod)), count($tod) . ' receipt(s)'],
  [$pend ? 'gold' : 'green', 'Awaiting verification', count($pend), ghs($sum($pend)) . ' in mobile money'],
  [$fail ? 'red' : 'muted', 'Failed', count($fail), 'not found on the statement'],
  [$rev ? 'red' : 'muted', 'Reversed', count($rev), ghs($sum($rev)) . ' backed out'],
  ['wine', 'Refunds', count($ref), ghs($sum($ref)) . ' returned'],
  ['info', 'Top method', $topM ? ghs($by[$topM]) : ghs(0), $topM ? $topM . ' · ' . pct($by[$topM], $gs, 0) . '%' : '—'],
]) ?>
<div class="card">
  <div class="tablewrap"><table class="t" data-filters="Status:status,Method:method,Term:term" data-export="Payments"><thead><tr><th>Receipt</th><th>Date</th><th>Pupil</th><th>Method</th><th class="n">Amount</th><th>Cashier</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $p): $pid = (int) $p['id']; ?><tr data-href="<?= $tq(['receipt' => $pid]) ?>" style="cursor:pointer" data-f-status="<?= e($p['status']) ?>" data-f-method="<?= e($p['method']) ?>" data-f-term="<?= e(term_name($p['term_id'] ? (int) $p['term_id'] : null)) ?>">
    <td class="nowrap"><b><?= e($p['receipt_no']) ?></b><?= $p['kind'] === 'refund' ? ' <span class="badge b-bad">refund</span>' : '' ?></td><td class="nowrap"><?= fdate($p['pay_date']) ?></td>
    <td class="nowrap"><?= $pc($p, $p['pupil_no'] . ' · ' . $p['class_name']) ?></td><td><?= e($p['method']) ?><?= $p['reference'] ? '<br><small>' . e($p['reference']) . '</small>' : '' ?></td>
    <td class="n nowrap"><b><?= ghs($p['amount_p']) ?></b></td><td class="nowrap"><?= e($p['cashier'] ?? ($p['channel'] === 'Portal' ? 'Parent portal' : '—')) ?></td><td><?= pill($p['status']) ?></td>
    <td class="nowrap"><span class="acts"><a class="btn sm" href="<?= $tq(['receipt' => $pid]) ?>">Receipt</a><?php if ($p['status'] === 'Pending' && can('fin.approve')): ?><a class="btn sm pri" href="<?= $tq(['verify' => $pid]) ?>">Verify</a><?php endif; ?><?php if (in_array($p['status'], $OKS, true) && $p['kind'] === 'payment' && can('fin.reverse')): ?><a class="btn sm dan" href="<?= $tq(['reverse' => $pid]) ?>">Reverse</a><?php endif; ?></span></td></tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8" class="empty">No payments recorded in this period.</td></tr><?php endif; ?>
  </tbody></table></div><?= pager($pg) ?></div>
<?php if (isset($receipt)): $r = $receipt; $g = $r['guardian']; ?>
<div class="dlg" id="dlg-rcpt" hidden data-open role="dialog" aria-modal="true" aria-labelledby="dlg-rcpt-t"><div class="box rcpt"><div class="mh"><b id="dlg-rcpt-t">Receipt <?= e($r['receipt_no']) ?></b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb">
  <div class="receipt"><div class="rcpt-h"><img src="<?= asset('img/crest.svg') ?>" alt=""><div class="rcpt-ht"><b><?= e(mb_strtoupper((string) school('school_name'))) ?></b><span><?= e((string) school('address')) ?></span><span><?= e((string) school('phone')) ?></span></div>
    <div class="rcpt-no"><b><?= $r['kind'] === 'refund' ? 'REFUND VOUCHER' : 'OFFICIAL RECEIPT' ?></b><span><?= e($r['receipt_no']) ?></span><span><?= fdate($r['pay_date']) ?></span></div></div><div class="kente" style="margin:8px 0"></div>
  <table style="width:100%;font-size:12.5px"><tr><td>Received from</td><td><?= e($r['payer'] ?: ($g ? trim($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name']) : '')) ?></td></tr><tr><td>Pupil</td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?> (<?= e($r['pupil_no']) ?>)</td></tr>
    <tr><td>Class</td><td><?= e(class_name((int) val('SELECT class_id FROM pupils WHERE id=?', [$r['pupil_id']]))) ?></td></tr><tr><td>Being</td><td><?= $r['inv'] ? 'Fees — ' . e(term_name((int) $r['inv']['term_id'])) . ' (' . e($r['inv']['invoice_no']) . ')' : 'School fees' ?></td></tr>
    <tr><td>Method</td><td><?= e($r['method']) ?><?= $r['reference'] ? ' · ' . e($r['reference']) : '' ?></td></tr><tr><td style="font-size:15px">Amount</td><td style="font-size:18px"><b><?= ghs($r['amount_p']) ?></b></td></tr>
    <tr><td>Balance after</td><td><?= ghs($r['balance']) ?></td></tr><tr><td>Status</td><td><?= pill($r['status']) ?></td></tr><tr><td>Cashier</td><td><?= e($r['cashier'] ?? 'Parent portal') ?></td></tr></table>
  <?php if ($r['status'] === 'Reversed'): ?><p style="color:#b3121f;font-weight:800;text-align:center;border:2px solid #b3121f;padding:4px">REVERSED — <?= e((string) $r['reversal_reason']) ?></p><?php endif; ?>
  <?php if ($r['status'] === 'Pending'): ?><p style="color:#8a5a00;font-weight:700;text-align:center">PENDING CONFIRMATION — NOT YET A VALID RECEIPT</p><?php endif; ?>
  <p style="font-size:10.5px;text-align:center;margin-top:10px">Computer-generated receipt · <?= e(fdt($r['created_at'])) ?> · Keep for your records</p></div>
</div><div class="mf"><button type="button" class="btn" data-dlg-close>Close</button><a class="btn pri" href="<?= url('print/receipt/' . $r['id']) ?>">🖨 Print</a></div></div></div>
<?php endif; ?>
<?php if (isset($verify)): $r = $verify; ?>
<div class="dlg" id="dlg-ver" hidden data-open role="dialog" aria-modal="true" aria-labelledby="dlg-ver-t"><form class="box slim" method="post" action="<?= url('app/finance/' . $r['id']) ?>"><?= csrf_field() ?><input type="hidden" name="do" value="verify"><div class="mh"><b id="dlg-ver-t">Verify mobile money payment</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb">
  <dl class="kv"><dt>Receipt</dt><dd><?= e($r['receipt_no']) ?></dd><dt>Pupil</dt><dd><?= e($r['first_name'] . ' ' . $r['last_name']) ?></dd><dt>Amount</dt><dd><?= ghs($r['amount_p']) ?></dd><dt>Network</dt><dd><?= e($r['method']) ?></dd><dt>Transaction ID</dt><dd><b><?= e((string) $r['reference']) ?></b></dd><dt>Wallet</dt><dd><?= e(phone_fmt((string) $r['payer_phone']) ?: '—') ?></dd><dt>Submitted by</dt><dd><?= e($r['cashier'] ?? 'Parent portal') ?></dd></dl>
  <p>Confirm this transaction appears on the school’s merchant statement before verifying.</p><textarea name="note" placeholder="Note (optional)" aria-label="Note"></textarea></div>
  <div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn dan" name="ok" value="0">Not on statement</button><button class="btn pri" name="ok" value="1">✓ Verify</button></div></form></div>
<?php endif; ?>
<?php if (isset($reverse)): $r = $reverse; ?>
<div class="dlg" id="dlg-rev" hidden data-open role="dialog" aria-modal="true" aria-labelledby="dlg-rev-t"><form class="box slim" method="post" action="<?= url('app/finance/' . $r['id']) ?>" data-confirm="Reverse receipt <?= e($r['receipt_no']) ?>? The original record is kept and marked Reversed. This cannot be undone."><?= csrf_field() ?><input type="hidden" name="do" value="reverse"><div class="mh"><b id="dlg-rev-t">Reverse <?= e($r['receipt_no']) ?></b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb">
  <p class="sub"><?= e($r['first_name'] . ' ' . $r['last_name']) ?> · <?= ghs($r['amount_p']) ?> · <?= e($r['method']) ?> · <?= fdate($r['pay_date']) ?></p><p class="small muted">The receipt stays on record, marked Reversed, and the pupil’s balance goes back up.</p>
  <div class="field"><label class="req" for="rvR">Reason</label><input id="rvR" name="reason" required minlength="5" placeholder="at least 5 characters"></div></div>
  <div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn dan">Reverse payment</button></div></form></div>
<?php endif; ?>

<?php elseif ($tab === 'invoices'):
  $by = fn($s) => array_filter($termInv, fn($i) => $ist($i) === $s);
  $billed = $sum(array_filter($termInv, fn($i) => $i['status'] !== 'Cancelled'), 'total'); $tc = count($termInv);
  $pp = $by('Part Paid'); $od = $overdue; ?>
<?php $K .= kpi_row([
  ['wine', 'Invoices this term', $tc, $allCount . ' on record in all'],
  ['info', 'Billed', ghs($billed), $termName],
  ['green', 'Paid in full', count($by('Paid')), $tc ? pct(count($by('Paid')), $tc, 0) . '% of invoices' : ''],
  ['gold', 'Part paid', count($pp), ghs($sum($pp, 'total') - $sum($pp, 'paid')) . ' still due'],
  ['info', 'Unpaid', count($by('Unpaid')), 'not yet past the due date'],
  [$od ? 'red' : 'green', 'Overdue', count($od), ghs($sum($od, 'total') - $sum($od, 'paid')) . ' past due, all terms'],
  ['wine', 'Cancelled', count($by('Cancelled')), 'kept for the audit trail'],
  [$notInvoiced ? 'red' : 'green', 'Not yet invoiced', $notInvoiced, 'active pupils with no invoice'],
]) ?>
<div class="card">
  <?php if (can('fin.invoice')): ?><template class="tbx-lead"><button type="button" class="btn sm pri" data-dlg="dlg-bulk" title="Bulk generation skips pupils who already have an invoice for the term">Generate term invoices (bulk)</button><button type="button" class="btn sm" data-dlg="dlg-inv1">＋ Single invoice</button></template><?php endif; ?>
  <div class="tablewrap"><table class="t" data-filters="Term:term,Status:status,Class:class" data-export="Invoices"><thead><tr><th>Invoice</th><th>Pupil</th><th>Term</th><th class="n">Billed</th><th class="n">Paid</th><th class="n">Balance</th><th>Due</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($list as $i): $s = $ist($i); ?><tr data-href="<?= $tq(['inv' => (int) $i['id']]) ?>" style="cursor:pointer" data-f-term="<?= e($i['term_name']) ?>" data-f-status="<?= $s ?>" data-f-class="<?= e((string) $i['class_name']) ?>">
    <td class="nowrap"><?= e($i['invoice_no']) ?></td><td class="nowrap"><?= $pc($i, $i['pupil_no'] . ' · ' . $i['class_name']) ?></td><td class="nowrap"><?= e($i['term_name']) ?></td><td class="n nowrap"><?= ghs($i['total']) ?></td><td class="n nowrap"><?= ghs($i['paid']) ?></td>
    <td class="n nowrap"><b><?= ghs($i['total'] - $i['paid']) ?></b></td><td class="nowrap"><?= fdate($i['due_on']) ?></td><td><?= pill($s) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8" class="empty">No invoices in this period.</td></tr><?php endif; ?>
  </tbody></table></div><?= pager($pg) ?></div>
<?php if (can('fin.invoice')) {
  $to = ''; foreach ($openTerms as $t) $to .= '<option value="' . (int) $t['id'] . '"' . ((int) $t['id'] === $tid ? ' selected' : '') . '>' . e($t['year_name'] . ' ' . $t['name']) . '</option>';
  $cl = ''; foreach ($classes as $c) $cl .= '<label class="check"><input type="checkbox" name="class_ids[]" value="' . (int) $c['id'] . '"> ' . e($c['name']) . '</label>';
  echo edit_dialog('dlg-bulk', 'Generate term invoices', '<input type="hidden" name="do" value="bulk"><div class="field"><label class="req" for="bkT">Term</label><select id="bkT" name="term" required>' . $to . '</select></div>'
    . '<fieldset class="field"><legend>Classes</legend><div class="row" style="flex-wrap:wrap">' . $cl . '</div><small>Leave all unticked for the whole school.</small></fieldset>', url('app/finance?tab=invoices'), 'Generate', '', 'data-confirm="Generate term invoices now? Pupils who already have one for the term are skipped."');
  $po = ''; foreach ($pupils as $p) $po .= '<option value="' . (int) $p['id'] . '">' . e($p['last_name'] . ', ' . $p['first_name'] . ' — ' . $p['class_name']) . '</option>';
  echo edit_dialog('dlg-inv1', 'Invoice a pupil', '<input type="hidden" name="do" value="invoice_one"><div class="field"><label class="req" for="i1P">Pupil</label><select id="i1P" name="pupil_id" required><option value="">— choose —</option>' . $po . '</select></div>'
    . '<div class="field"><label class="req" for="i1T">Term</label><select id="i1T" name="term" required>' . $to . '</select></div><label class="check"><input type="checkbox" name="adm" value="1"> Include admission fee &amp; uniform</label>', url('app/finance?tab=invoices'), 'Save', 'slim');
} ?>
<?php if (isset($inv)): $i = $inv; $g = $i['guardian']; $bal = $i['total'] - $i['paid']; ?>
<div class="dlg" id="dlg-inv" hidden data-open role="dialog" aria-modal="true" aria-labelledby="dlg-inv-t"><div class="box wide"><div class="mh"><b id="dlg-inv-t">Invoice <?= e($i['invoice_no']) ?></b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb">
  <div class="rc"><div class="rch"><img src="<?= asset('img/crest.svg') ?>" width="60" alt=""><div style="flex:1"><h2><?= e((string) school('school_name')) ?></h2><div><?= e((string) school('address')) ?> · <?= e((string) school('phone')) ?></div></div><div style="text-align:right"><b style="font-size:18px">INVOICE</b><br><?= e($i['invoice_no']) ?><br><?= fdate($i['issued_on']) ?></div></div>
  <p><b>Bill to:</b> <?= $g ? e(trim($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name'])) : '' ?> · <b>Pupil:</b> <?= e($i['first_name'] . ' ' . $i['last_name']) ?> (<?= e($i['pupil_no']) ?>) · <?= e((string) $i['class_name']) ?> · <b>Term:</b> <?= e($i['term_name']) ?></p>
  <table><tr><th class="l">Item</th><th class="l">Category</th><th>GH₵</th></tr><?php foreach ($i['items'] as $it): ?><tr><td class="l"><?= e($it['description']) ?></td><td class="l"><?= e($it['category']) ?></td><td><?= ghs($it['amount_p'], false) ?></td></tr><?php endforeach; ?>
  <?php if ($i['discount_p']): ?><tr><td class="l" colspan="2">Less: scholarships / discounts</td><td>(<?= ghs($i['discount_p'], false) ?>)</td></tr><?php endif; ?>
  <tr><th class="l" colspan="2">TOTAL</th><th><?= ghs($i['total'], false) ?></th></tr><tr><td class="l" colspan="2">Paid</td><td><?= ghs($i['paid'], false) ?></td></tr><tr><th class="l" colspan="2">BALANCE DUE by <?= fdate($i['due_on']) ?></th><th><?= ghs($bal, false) ?></th></tr></table>
  <p style="font-size:11px">Pay by MTN MoMo / Telecel Cash / AirtelTigo Money to the school merchant number, bank deposit, or cash at the bursary. Quote pupil ID <b><?= e($i['pupil_no']) ?></b> as reference.</p>
  <?php if ($i['status'] === 'Cancelled'): ?><p style="color:#b3121f;font-weight:800">CANCELLED — <?= e((string) $i['cancel_reason']) ?></p><?php endif; ?>
  <h4>Payments</h4><table><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Amount</th><th>Status</th></tr><?php foreach ($i['pays'] as $x): ?><tr><td><?= e($x['receipt_no']) ?></td><td><?= fdate($x['pay_date']) ?></td><td><?= e($x['method']) ?></td><td><?= ghs($x['amount_p'], false) ?></td><td><?= e($x['status']) ?></td></tr><?php endforeach; ?><?php if (!$i['pays']): ?><tr><td colspan="5">None</td></tr><?php endif; ?></table></div>
</div><div class="mf"><button type="button" class="btn" data-dlg-close>Close</button><?php if (can('fin.approve') && $i['status'] !== 'Cancelled'): ?><button type="button" class="btn" data-dlg="dlg-cn">Credit note</button><?php if (!$i['paid']): ?><button type="button" class="btn dan" data-dlg="dlg-ic">Cancel invoice</button><?php endif; ?><?php endif; ?><a class="btn pri" href="<?= url('print/invoice/' . $i['id']) ?>">🖨 Print</a></div></div></div>
<?php if (can('fin.approve') && $i['status'] !== 'Cancelled') {
  echo edit_dialog('dlg-cn', 'Issue credit note on ' . $i['invoice_no'], '<input type="hidden" name="do" value="credit"><div class="field"><label class="req" for="cnA">Amount (GH₵)</label><input id="cnA" name="amount" type="number" min="0.01" step="0.01" required></div><div class="field"><label class="req" for="cnR">Reason</label><input id="cnR" name="reason" required minlength="5"></div>', url('app/finance/' . $i['id']), 'Save', 'slim');
  echo edit_dialog('dlg-ic', 'Cancel ' . $i['invoice_no'], '<input type="hidden" name="do" value="cancel"><p class="small muted">The invoice is kept, marked Cancelled, for the audit trail.</p><div class="field"><label class="req" for="icR">Reason</label><input id="icR" name="reason" required minlength="5"></div>', url('app/finance/' . $i['id']), 'Cancel invoice', 'slim', 'data-confirm="Cancel this invoice?"');
} endif; ?>

<?php elseif ($tab === 'structure'):
  $edit = can('fin.approve');
  $lv = []; foreach ($levels as $l) $lv[$l['id']] = $l;
  foreach ($items as &$f) $f['lids'] = array_map('intval', array_filter(explode(',', (string) $f['level_ids']))); unset($f);
  $comp = array_filter($items, fn($f) => !$f['optional']); $opt = array_filter($items, fn($f) => $f['optional']);
  $catTot = []; foreach ($items as $f) $catTot[$f['category']] = ($catTot[$f['category']] ?? 0) + (int) $f['amount_p']; arsort($catTot);
  $compCats = array_values(array_unique(array_map(fn($f) => $f['category'], $comp)));
  $perLv = []; foreach ($levels as $l) { $s = 0; foreach ($comp as $f) if (in_array((int) $l['id'], $f['lids'], true)) $s += (int) $f['amount_p']; $perLv[$l['id']] = $s; }
  $set = array_filter($perLv); $lo = $set ? array_keys($set, min($set))[0] : null; $hi = $set ? array_keys($set, max($set))[0] : null; ?>
<?php $K .= kpi_row([
  ['wine', 'Fee items', count($items), $termName],
  ['info', 'Compulsory', count($comp), ghs($sum($comp)) . ' across all levels'],
  ['gold', 'Optional', count($opt), 'parents opt in'],
  ['info', 'Categories', count($catTot), $catTot ? 'largest: ' . array_key_first($catTot) : '—'],
  ['green', 'Lowest class fee', $lo ? ghs($set[$lo]) : ghs(0), $lo ? $lv[$lo]['name'] : '—'],
  ['wine', 'Highest class fee', $hi ? ghs($set[$hi]) : ghs(0), $hi ? $lv[$hi]['name'] : '—'],
  ['muted', 'Average per level', ghs($set ? (int) round(array_sum($set) / count($set)) : 0), count($set) . ' of ' . count($levels) . ' levels priced'],
  [count($set) < count($levels) ? 'red' : 'green', 'Levels with no fees', count($levels) - count($set), count($set) < count($levels) ? 'nothing to bill' : 'every level priced'],
]) ?>
<div class="card">
  <div class="row fsrow" style="margin-bottom:10px"><b class="rowttl">Compulsory fees per pupil by class (GH₵)</b>
    <form method="get" class="fld"><input type="hidden" name="tab" value="structure"><label for="fsT">Term</label><select class="inp" id="fsT" name="term" data-autosubmit><?php foreach ($terms as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) $t['id'] === $tid ? ' selected' : '' ?>><?= e($t['year_name'] . ' ' . $t['name']) ?></option><?php endforeach; ?></select></form>
    <span class="sp"></span><?php if ($edit): ?><button type="button" class="btn sm" data-dlg="dlg-fcopy">Copy from another term</button><button type="button" class="btn pri sm" data-dlg="dlg-fee">＋ Fee item</button><?php endif; ?></div>
  <div class="tw"><table class="t nonum notools"><thead><tr><th>Class</th><?php foreach ($compCats as $c): ?><th class="n"><?= e($c) ?></th><?php endforeach; ?><th class="n">Total</th></tr></thead><tbody>
  <?php foreach ($levels as $l): ?><tr><td class="nowrap"><b><?= e($l['name']) ?></b></td><?php foreach ($compCats as $c): $s = 0; foreach ($comp as $f) if ($f['category'] === $c && in_array((int) $l['id'], $f['lids'], true)) $s += (int) $f['amount_p']; ?><td class="n"><?= ghs($s, false) ?></td><?php endforeach; ?><td class="n"><b><?= ghs($perLv[$l['id']]) ?></b></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <p><small>Feeding is billed only for pupils enrolled in school feeding; transport uses each route’s fee. Optional items (admission, uniform, transport) are applied when relevant. Younger siblings get <?= (float) school('sibling_discount_pct', 5) ?>% off tuition.</small></p>
  <div style="margin-top:14px"><div data-tbar-here></div><div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Item</th><th>Category</th><th>Applies to</th><th class="n">Amount</th></tr></thead><tbody>
  <?php foreach ($items as $f): ?><tr<?= $edit ? ' data-dlg="dlg-fee-' . (int) $f['id'] . '" style="cursor:pointer"' : '' ?>><td><b><?= e($f['name']) ?></b><?= $f['optional'] ? ' <span class="badge">optional</span>' : '' ?></td><td><?= e($f['category']) ?></td>
    <td><?= count($f['lids']) === count($levels) ? 'All classes' : e(implode(', ', array_map(fn($x) => $lv[$x]['code'] ?? '?', $f['lids']))) ?></td><td class="n"><?= ghs($f['amount_p']) ?></td></tr><?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="4" class="empty">No fee items for this term yet.</td></tr><?php endif; ?>
  </tbody></table></div></div></div>
<?php if ($edit) {
  $form = function ($f) use ($levels) {
    $lids = $f['lids'] ?? []; $k = $f ? (int) $f['id'] : 'n';
    $lc = ''; foreach ($levels as $l) $lc .= '<label class="check"><input type="checkbox" name="levels[]" value="' . (int) $l['id'] . '"' . (in_array((int) $l['id'], $lids, true) ? ' checked' : '') . '> ' . e($l['name']) . '</label>';
    return '<input type="hidden" name="do" value="' . ($f ? 'fee_edit' : 'fee_item') . '"><div class="field"><label class="req" for="fN' . $k . '">Description</label><input id="fN' . $k . '" name="name" required value="' . e($f['name'] ?? '') . '"></div>'
      . '<div class="grid g2"><div class="field"><label class="req" for="fC' . $k . '">Category</label><select id="fC' . $k . '" name="category">' . opt(Finance::CATEGORIES, $f['category'] ?? 'Tuition') . '</select></div><div class="field"><label class="req" for="fA' . $k . '">Amount (GH₵)</label><input id="fA' . $k . '" name="amount" type="number" min="0" step="0.01" required value="' . ($f ? cedis($f['amount_p']) : '') . '"></div></div>'
      . '<label class="check"><input type="checkbox" name="optional" value="1"' . (!empty($f['optional']) ? ' checked' : '') . '> Optional (not billed automatically)</label>'
      . '<fieldset class="field"><legend>Applies to classes</legend><div class="row" style="flex-wrap:wrap">' . $lc . '</div></fieldset>';
  };
  $warn = $hasInv ? '<div class="alert warn">Invoices already exist for this term. Changes affect only invoices generated from now on.</div>' : '';
  echo edit_dialog('dlg-fee', 'New fee item', $form(null), url('app/finance?tab=structure&term=' . $tid), 'Save');
  foreach ($items as $f) echo edit_dialog('dlg-fee-' . (int) $f['id'], 'Edit fee item', $warn . $form($f) . '<p style="margin:10px 0 0"><button class="btn sm dan" form="fdel' . (int) $f['id'] . '">Remove this fee item</button></p>', url('app/finance/' . (int) $f['id'] . '?tab=structure&term=' . $tid), 'Save') . '<form id="fdel' . (int) $f['id'] . '" method="post" action="' . url('app/finance/' . (int) $f['id'] . '?tab=structure&term=' . $tid) . '" data-confirm="Remove this fee item?" hidden>' . csrf_field() . '<input type="hidden" name="do" value="fee_delete"></form>';
  $to = ''; foreach ($terms as $t) if ((int) $t['id'] !== $tid) $to .= '<option value="' . (int) $t['id'] . '">' . e($t['year_name'] . ' ' . $t['name']) . '</option>';
  echo edit_dialog('dlg-fcopy', 'Copy fee structure into ' . $termName, '<input type="hidden" name="do" value="fee_copy"><div class="field"><label class="req" for="fcF">Copy from</label><select id="fcF" name="from" required>' . $to . '</select></div><div class="field"><label for="fcU">Adjust amounts by (%)</label><input id="fcU" name="uplift" type="number" min="-50" max="100" value="0"><small>Rounded to the nearest GH₵5.</small></div>' . ($items ? '<div class="alert warn">This term already has ' . count($items) . ' fee item(s). Copies are added alongside them.</div>' : ''),
      url('app/finance?tab=structure&term=' . $tid), 'Copy', 'slim');
} ?>

<?php elseif ($tab === 'debtors'):
  $owed = $sum($list, 'bal'); $n = count($list);
  $never = array_filter($list, fn($x) => !$x['last']); $noPh = array_filter($list, fn($x) => !$x['g'] || !$x['g']['phone']);
  $bc = []; foreach ($list as $x) { $k = (string) $x['class_name']; $bc[$k] = ['n' => ($bc[$k]['n'] ?? 0) + 1, 'bal' => ($bc[$k]['bal'] ?? 0) + (int) $x['bal']]; }
  uasort($bc, fn($a, $b) => $b['bal'] <=> $a['bal']); $worst = array_key_first($bc);
  $ages = [['Not yet due', fn($x) => $x['age'] <= 0, 'info'], ['1 – 30 days', fn($x) => $x['age'] >= 1 && $x['age'] <= 30, 'gold'], ['31 – 90 days', fn($x) => $x['age'] > 30 && $x['age'] <= 90, 'wine'], ['Over 90 days', fn($x) => $x['age'] > 90, 'red']];
  $bands = [['Under GH₵500', fn($x) => $x['bal'] < 50000, 'green'], ['GH₵500 – 1,500', fn($x) => $x['bal'] >= 50000 && $x['bal'] < 150000, 'gold'], ['GH₵1,500 – 3,000', fn($x) => $x['bal'] >= 150000 && $x['bal'] < 300000, 'wine'], ['Over GH₵3,000', fn($x) => $x['bal'] >= 300000, 'red']];
  $odv = $sum($overdue, 'total') - $sum($overdue, 'paid'); ?>
<?php $K .= kpi_row([
  ['red', 'Total outstanding', ghs($owed), $n ? ghs((int) round($owed / $n)) . ' each on average' : 'nothing owed'],
  ['gold', 'Debtors', $n, $roll ? pct($n, $roll, 0) . '% of the roll' : ''],
  ['green', 'Collection rate', $tsum['rate'] . '%', ghs($tsum['collected']) . ' of ' . ghs($tsum['billed'])],
  ['info', 'Overdue invoices', count($overdue), ghs($odv) . ' past due'],
  ['red', 'Never paid', count($never), 'no payment on record'],
  [$noPh ? 'red' : 'green', 'No phone on file', count($noPh), $noPh ? 'cannot be reminded' : 'all reachable'],
  ['info', 'Reminders sent', $reminders, 'this term'],
  ['wine', 'Highest-debt class', $worst !== null ? ghs($bc[$worst]['bal']) : ghs(0), $worst !== null ? $worst . ' · ' . $bc[$worst]['n'] . ' pupil(s)' : '—'],
]) ?>
<?php $K .= kpi_row(array_merge(array_map(fn($a) => [$a[2], $a[0], count(array_filter($list, $a[1])), ghs($sum(array_filter($list, $a[1]), 'bal'))], $ages), array_map(fn($a) => [$a[2], $a[0], count(array_filter($list, $a[1])), ghs($sum(array_filter($list, $a[1]), 'bal'))], $bands)), 'kgrid krow k8', 8, 'margin-top:8px') ?>
<div class="card">
  <?php if (can('com.send') && $list): ?><template class="tbx-lead"><form method="post" class="inline-form" data-confirm="Send a courteous fee reminder SMS to the guardians of all <?= $n ?> debtor(s)? Each family gets at most one reminder a day."><?= csrf_field() ?><input type="hidden" name="do" value="remind_all"><button class="btn sm pri">✉ Send fee reminders (SMS)</button></form></template><?php endif; ?>
  <div class="tablewrap"><table class="t" data-filters="Class:class" data-export="Debtors list"><thead><tr><th>Pupil</th><th>Guardian</th><th>Last payment</th><th class="n">Balance</th></tr></thead><tbody>
  <?php foreach ($list as $x): ?><tr data-href="<?= url('app/pupils/' . $x['id'] . '?tab=fees') ?>" style="cursor:pointer" data-f-class="<?= e((string) $x['class_name']) ?>"><td class="nowrap"><?= $pc($x, $x['class_name'], $x['id']) ?></td><td class="nowrap"><?= $guard($x['g']) ?></td><td class="nowrap"><?= $x['last'] ? fdate($x['last']) : 'Never' ?></td><td class="n nowrap"><b style="color:var(--bad)"><?= ghs($x['bal']) ?></b></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="4" class="empty">No pupil owes anything. Excellent!</td></tr><?php endif; ?>
  </tbody></table></div>
  <small style="color:var(--muted)">Reminders are courteous and never shared with other parents. Pupils must not be publicly named or excluded from lessons over fees.</small></div>

<?php elseif ($tab === 'discounts'):
  $ap = array_filter($list, fn($s) => $s['status'] === 'Approved'); $pn = array_filter($list, fn($s) => $s['status'] === 'Pending'); $rj = array_filter($list, fn($s) => $s['status'] === 'Rejected');
  $ben = count(array_unique(array_map(fn($s) => $s['pupil_id'], $ap)));
  $pcts = array_filter($ap, fn($s) => $s['kind'] === 'Percent'); $fix = array_filter($ap, fn($s) => $s['kind'] !== 'Percent'); ?>
<?php $K .= kpi_row([
  ['wine', 'Awards', count($list), 'on record'],
  ['green', 'Approved', count($ap), 'applied at invoicing'],
  [$pn ? 'gold' : 'green', 'Pending approval', count($pn), 'awaiting a decision'],
  [$rj ? 'red' : 'muted', 'Rejected', count($rj), 'kept for the record'],
  ['info', 'Pupils benefiting', $ben, $roll ? pct($ben, $roll, 0) . '% of the roll' : ''],
  ['muted', 'Percentage awards', count($pcts), $pcts ? round(array_sum(array_column($pcts, 'value')) / count($pcts)) . '% on average' : '—'],
  ['wine', 'Fixed-amount awards', ghs((int) round(array_sum(array_column($fix, 'value')) * 100)), count($fix) . ' award(s)'],
  ['gold', 'Sibling discounts', $siblings, (float) school('sibling_discount_pct', 5) . '% of tuition, applied automatically'],
]) ?>
<div class="card">
  <?php if (can('fin.invoice')): ?><template class="tbx-lead"><button type="button" class="btn sm pri" data-dlg="dlg-sch">＋ Request scholarship / discount</button></template><?php endif; ?>
  <div class="tablewrap"><table class="t" data-export="Scholarships"><thead><tr><th>Pupil</th><th>Award</th><th>Value</th><th>Applies to</th><th>Term</th><th>Reason</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $s): ?><tr><td class="nowrap"><?= $pc($s, $s['class_name'], $s['pupil_id']) ?></td><td><?= e($s['name']) ?></td><td class="nowrap"><?= $s['kind'] === 'Percent' ? (float) $s['value'] . '%' : ghs((int) round($s['value'] * 100)) ?></td><td><?= e(str_replace(',', ', ', $s['applies_to'])) ?></td>
    <td class="nowrap"><?= $s['term_id'] ? e(term_name((int) $s['term_id'])) : 'All terms' ?></td><td><?= e((string) ($s['reason'] ?? '')) ?></td><td class="nowrap"><?= pill($s['status']) ?><?= $s['approver'] ? '<br><small>' . e($s['approver']) . '</small>' : '' ?></td>
    <td class="nowrap"><?php if ($s['status'] === 'Pending' && can('fin.approve')): ?><span class="acts"><form method="post" action="<?= url('app/finance/' . $s['id'] . '?tab=discounts') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="decide_scholarship"><input type="hidden" name="ok" value="1"><button class="btn sm pri">Approve</button></form><form method="post" action="<?= url('app/finance/' . $s['id'] . '?tab=discounts') ?>" class="inline-form" data-confirm="Reject this request?"><?= csrf_field() ?><input type="hidden" name="do" value="decide_scholarship"><input type="hidden" name="ok" value="0"><button class="btn sm">Reject</button></form></span><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8" class="empty">No scholarships or discounts yet.</td></tr><?php endif; ?>
  </tbody></table></div>
  <small style="color:var(--muted)">Sibling discount (<?= (float) school('sibling_discount_pct', 5) ?>% tuition from the 2nd child) is applied automatically at invoicing.</small></div>
<?php if (can('fin.invoice')) {
  $po = ''; foreach ($pupils as $p) $po .= '<option value="' . (int) $p['id'] . '">' . e($p['last_name'] . ', ' . $p['first_name'] . ' — ' . $p['class_name']) . '</option>';
  $ac = ''; foreach (['Tuition', 'Feeding', 'Books & Stationery', 'Transport', 'ICT'] as $c) $ac .= '<label class="check"><input type="checkbox" name="applies_to[]" value="' . e($c) . '"' . ($c === 'Tuition' ? ' checked' : '') . '> ' . e($c) . '</label>';
  $to = '<option value="">All terms</option>'; foreach ($terms as $t) $to .= '<option value="' . (int) $t['id'] . '">' . e($t['year_name'] . ' ' . $t['name']) . '</option>';
  echo edit_dialog('dlg-sch', 'Scholarship / discount request', '<input type="hidden" name="do" value="scholarship"><div class="field"><label class="req" for="scP">Pupil</label><select id="scP" name="pupil_id" required><option value="">— choose —</option>' . $po . '</select></div>'
    . '<div class="grid g2"><div class="field"><label class="req" for="scN">Award name</label><select id="scN" name="name" required>' . opt(['Needs-based Bursary', "Proprietor's Merit Award", 'Staff Child Discount', 'Waiver', 'Other'], '') . '</select></div><div class="field"><label class="req" for="scK">Type</label><select id="scK" name="kind">' . opt(['Percent' => 'Percent', 'Fixed' => 'Fixed amount'], 'Percent') . '</select></div>'
    . '<div class="field"><label class="req" for="scV">Value</label><input id="scV" name="value" type="number" min="0.01" step="0.01" required><small>Percent: at most 100.</small></div><div class="field"><label for="scT">Term (blank = all)</label><select id="scT" name="term_id">' . $to . '</select></div></div>'
    . '<fieldset class="field"><legend>Applies to</legend><div class="row" style="flex-wrap:wrap">' . $ac . '</div></fieldset><div class="field"><label class="req" for="scR">Justification</label><textarea id="scR" name="reason" required minlength="5"></textarea></div>', url('app/finance?tab=discounts'), 'Submit for approval');
} ?>

<?php elseif ($tab === 'closing'):
  $pc2 = array_filter($list, fn($c) => $c['status'] === 'Pending'); $apr = array_filter($list, fn($c) => $c['status'] === 'Approved'); $vr = array_filter($list, fn($c) => (int) $c['variance_p'] !== 0);
  $cashT = array_filter($today, fn($p) => $p['method'] === 'Cash'); $tills = []; foreach ($today as $p) $tills[(int) $p['recorded_by']] = true;
  $closedIds = []; foreach ($list as $c) if ($c['cdate'] === today()) $closedIds[(int) $c['cashier_id']] = true; $openT = count(array_diff_key($tills, $closedIds)); ?>
<?php $K .= kpi_row([
  ['wine', 'Closings recorded', count($list), $list ? 'last ' . fdate($list[0]['cdate']) : 'none yet'],
  [$pc2 ? 'gold' : 'green', 'Awaiting approval', count($pc2), 'accountant to sign off'],
  ['green', 'Approved', count($apr), $list ? pct(count($apr), count($list), 0) . '% of closings' : ''],
  [$vr ? 'red' : 'green', 'With a variance', count($vr), 'counted ≠ expected'],
  [$vr ? 'red' : 'muted', 'Total variance', ghs(array_sum(array_map(fn($c) => abs((int) $c['variance_p']), $vr))), 'across every closing'],
  ['info', 'Cash taken today', ghs($sum($cashT)), count($cashT) . ' cash receipt(s)'],
  ['muted', 'Receipts today', count($today), ghs($sum($today)) . ' all methods'],
  [$openT ? 'gold' : 'green', 'Tills still open', $openT, 'of ' . count($tills) . ' collecting today'],
]) ?>
<?php if (can('fin.collect')): ?><div class="card tillcard"><h3>Close my till — <?= fdate(today()) ?></h3>
  <div class="tillrow">
    <?= kpi_row([
      ['info', 'Receipts issued', (int) $mine['n'], 'today, by you'],
      ['wine', 'Expected cash', ghs($mine['cash']), 'should be in the till'],
      ['green', 'MoMo / bank', ghs($mine['other']), 'not counted as cash'],
    ], 'kgrid tillk', 3) ?>
    <?php if ($closedToday): ?><div class="tillform"><div class="alert ok">✔ You have closed today’s till. It is with the accountant for sign-off.</div></div>
    <?php else: ?><form method="post" class="tillform" data-confirm="Submit today’s closing? It cannot be edited afterwards."><?= csrf_field() ?><input type="hidden" name="do" value="close"><input type="hidden" name="cdate" value="<?= today() ?>">
      <div class="fld"><label for="ccCount">Cash counted (GH₵)</label><input class="inp" type="number" id="ccCount" name="counted" step="0.01" min="0" required value="<?= cedis($mine['cash']) ?>"></div>
      <div class="fld"><label for="ccNote">Note</label><input class="inp" id="ccNote" name="note" placeholder="Explain any variance"></div>
      <button class="btn pri">✔ Submit closing</button></form>
    <aside class="tillnote" data-till-preview data-expected="<?= cedis($mine['cash']) ?>" aria-live="polite" aria-label="Preview of your closing">
      <div class="tn-h"><b>📝 Closing note — preview</b><small><?= e(current_user()['name']) ?> · <?= fdate(today()) ?></small></div>
      <div class="tn-figs"><span>Expected <b><?= ghs($mine['cash']) ?></b></span><span>Counted <b data-tp="counted"><?= ghs($mine['cash']) ?></b></span><span>Variance <b data-tp="variance" class="ok">GH₵ 0.00</b></span></div>
      <p class="tn-body" data-tp="note" data-empty="Start typing in Note — your words appear here as you type."></p>
    </aside><?php endif; ?>
  </div></div><?php endif; ?>
<div class="card tillhist">
  <template class="tbx-lead"><b class="rowttl">Closing history</b></template>
  <div class="tablewrap"><table class="t" data-nosearch data-export="Closing history"><thead><tr><th>Date</th><th>Cashier</th><th class="n">Receipts</th><th class="n">Expected cash</th><th class="n">Counted</th><th class="n">Variance</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $c): ?><tr><td class="nowrap"><?= fdate($c['cdate']) ?></td><td class="nowrap"><?= e($c['cashier']) ?></td><td class="n"><?= (int) $c['tx_count'] ?></td><td class="n nowrap"><?= ghs($c['expected_cash_p']) ?></td><td class="n nowrap"><?= ghs($c['counted_p']) ?></td>
    <td class="n nowrap"><b style="color:<?= (int) $c['variance_p'] ? 'var(--bad)' : 'var(--ok)' ?>"><?= ghs($c['variance_p']) ?></b></td><td class="nowrap"><?= pill($c['status']) ?><?= $c['approver'] ? '<br><small>' . e($c['approver']) . '</small>' : '' ?><?= $c['note'] ? '<br><small class="dim">' . e($c['note']) . '</small>' : '' ?></td>
    <td><?php if ($c['status'] === 'Pending' && can('fin.approve') && (int) $c['cashier_id'] !== (int) current_user()['id']): ?><form method="post" action="<?= url('app/finance/' . $c['id'] . '?tab=closing') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="approve_closing"><button class="btn sm pri">Approve</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8" class="empty">No closings yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php elseif ($tab === 'recon'):
  $okp = array_filter($ps, fn($p) => in_array($p['status'], $OKS, true)); $pend = array_filter($ps, fn($p) => $p['status'] === 'Pending'); $bad = array_filter($ps, fn($p) => in_array($p['status'], ['Failed', 'Reversed'], true));
  $cash = array_filter($okp, fn($p) => $p['method'] === 'Cash'); $bank = array_filter($okp, fn($p) => $p['method'] !== 'Cash'); $noRef = array_filter($bank, fn($p) => !$p['reference']);
  $seen = []; $dup = 0; foreach ($okp as $p) { if (!$p['reference']) continue; $k = strtolower($p['reference']); if (isset($seen[$k])) $dup++; else $seen[$k] = 1; } ?>
<?php $K .= kpi_row([
  ['wine', 'Receipts in range', count($ps), fdate($rf) . ' → ' . fdate($rt)],
  ['green', 'Value received', ghs($sum($okp)), count($okp) . ' successful'],
  ['muted', 'Cash', ghs($sum($cash)), count($cash) . ' receipt(s)'],
  ['info', 'To bank / wallet', ghs($sum($bank)), count($bank) . ' electronic'],
  [$pend ? 'gold' : 'green', 'Pending', count($pend), ghs($sum($pend)) . ' unverified'],
  [$bad ? 'red' : 'muted', 'Failed / reversed', count($bad), ghs($sum($bad)) . ' backed out'],
  [$noRef ? 'red' : 'green', 'Missing reference', count($noRef), 'cannot be matched'],
  [$dup ? 'red' : 'green', 'Duplicate references', $dup, $dup ? 'same ID used twice' : 'all unique'],
]) ?>
<div class="card"><form method="get" class="row"><input type="hidden" name="tab" value="recon"><div class="fld"><label for="rcF">From</label><input type="date" class="inp" id="rcF" name="rf" value="<?= e($rf) ?>" max="<?= today() ?>" data-autosubmit></div><div class="fld"><label for="rcTo">To</label><input type="date" class="inp" id="rcTo" name="rt" value="<?= e($rt) ?>" max="<?= today() ?>" data-autosubmit></div></form>
  <div style="margin-top:12px"><div class="tw"><table class="t nonum notools"><thead><tr><th>Method</th><th class="n">Receipts</th><th class="n">Successful</th><th class="n">Pending</th><th class="n">Reversed / failed</th><th class="n">Net to bank</th></tr></thead><tbody>
  <?php foreach (Finance::METHODS as $m): $x = array_filter($ps, fn($p) => $p['method'] === $m); if (!$x) continue; $ok = $sum(array_filter($x, fn($p) => in_array($p['status'], $OKS, true))); ?><tr><td><?= e($m) ?></td><td class="n"><?= count($x) ?></td><td class="n"><?= ghs($ok) ?></td><td class="n"><?= ghs($sum(array_filter($x, fn($p) => $p['status'] === 'Pending'))) ?></td><td class="n"><?= ghs($sum(array_filter($x, fn($p) => in_array($p['status'], ['Reversed', 'Failed'], true)))) ?></td><td class="n"><b><?= ghs($ok) ?></b></td></tr><?php endforeach; ?>
  <tr><th>Total</th><th class="n"><?= count($ps) ?></th><th class="n"><?= ghs($sum($okp)) ?></th><th></th><th></th><th></th></tr></tbody></table></div></div></div>
<div class="card" style="margin-top:14px"><h3>Match a mobile money / bank statement</h3><p><small>Paste statement lines as <code>TransactionID,Amount</code>. The system matches them to recorded references and flags differences.</small></p>
  <form method="post" action="<?= url('app/finance?tab=recon&rf=' . $rf . '&rt=' . $rt) ?>"><?= csrf_field() ?><input type="hidden" name="do" value="match"><textarea class="inp" name="stmt" required style="font-family:monospace;min-height:100px" placeholder="MP260917.0123.555,500" aria-label="Statement lines"><?= e((string) ($match['text'] ?? '')) ?></textarea><button class="btn pri" style="margin-top:8px">Match</button></form>
  <?php if ($match): ?><div style="margin-top:10px"><table class="t nonum notools"><thead><tr><th>Reference</th><th class="n">Statement</th><th class="n">System</th><th>Result</th></tr></thead><tbody>
  <?php foreach ($match['rows'] as $r): ?><tr><td><?= e($r['ref']) ?></td><td class="n"><?= ghs($r['amt']) ?></td><td class="n"><?= $r['sys'] !== null ? ghs($r['sys']) : '—' ?></td><td><?= $r['st'] === 'Matched' ? '<span class="badge b-ok">Matched</span>' : '<span class="badge ' . (str_starts_with($r['st'], 'Matched') ? 'b-warn' : 'b-bad') . '">' . e($r['st']) . '</span>' ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?></div>

<?php elseif ($tab === 'expenses'):
  $tx = array_filter($all, fn($x) => $x['edate'] >= $term['start_date'] && $x['edate'] <= $tEnd && $x['status'] !== 'Rejected');
  $mth = array_filter($all, fn($x) => substr($x['edate'], 0, 7) === date('Y-m') && $x['status'] !== 'Rejected');
  $base = $tx ?: array_filter($all, fn($x) => $x['status'] !== 'Rejected');
  $cats = []; foreach ($base as $x) $cats[$x['category']] = ($cats[$x['category']] ?? 0) + (int) $x['amount_p']; arsort($cats); $topC = array_key_first($cats);
  $big = null; foreach ($base as $x) if (!$big || $x['amount_p'] > $big['amount_p']) $big = $x; $spent = $sum($tx); ?>
<?php $K .= kpi_row([
  ['wine', 'Vouchers this term', count($tx), count($all) . ' on record in all'],
  ['red', 'Spent this term', ghs($spent), $termName],
  ['gold', 'This month', ghs($sum($mth)), count($mth) . ' voucher(s)'],
  ['wine', 'Largest category', $topC ? ghs($cats[$topC]) : ghs(0), $topC ?: '—'],
  ['red', 'Largest voucher', $big ? ghs($big['amount_p']) : ghs(0), $big ? $big['category'] : '—'],
  ['muted', 'Average voucher', ghs($base ? (int) round($sum($base) / count($base)) : 0), 'per payment voucher'],
  [$spent > $got ? 'red' : 'green', 'Spend vs collections', $got ? pct($spent, $got, 0) . '%' : '—', ghs($got) . ' collected'],
  ['info', 'Categories', count($cats), 'in use'],
]) ?>
<div class="card">
  <?php if (can('fin.expense')): ?><template class="tbx-lead"><button type="button" class="btn sm pri" data-dlg="dlg-exp">＋ Record expense</button></template><?php endif; ?>
  <div class="tablewrap"><table class="t" data-filters="Category:cat,Status:status" data-export="Expenses"><thead><tr><th>Date</th><th>Voucher</th><th>Category</th><th>Description</th><th class="n">Amount</th><th>Recorded by</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $x): ?><tr data-f-cat="<?= e($x['category']) ?>" data-f-status="<?= e($x['status']) ?>"><td class="nowrap"><?= fdate($x['edate']) ?></td><td class="nowrap"><?= e((string) $x['reference']) ?></td><td><?= e($x['category']) ?></td><td><?= e($x['description']) ?><?= $x['payee'] ? '<br><small class="dim">' . e($x['payee']) . '</small>' : '' ?></td><td class="n nowrap"><?= ghs($x['amount_p']) ?></td><td class="nowrap"><?= e((string) $x['recorder']) ?></td><td><?= pill($x['status']) ?></td>
    <td class="nowrap"><?php if ($x['status'] === 'Pending' && can('fin.approve') && (int) $x['recorded_by'] !== (int) current_user()['id']): ?><span class="acts"><form method="post" action="<?= url('app/finance/' . $x['id'] . '?tab=expenses') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="decide_expense"><input type="hidden" name="ok" value="1"><button class="btn sm pri">Approve</button></form><form method="post" action="<?= url('app/finance/' . $x['id'] . '?tab=expenses') ?>" class="inline-form" data-confirm="Reject this expense?"><?= csrf_field() ?><input type="hidden" name="do" value="decide_expense"><input type="hidden" name="ok" value="0"><button class="btn sm">Reject</button></form></span><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8" class="empty">No expenses in this period.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php if (can('fin.expense')) echo edit_dialog('dlg-exp', 'Record expense (payment voucher)', '<input type="hidden" name="do" value="expense"><div class="grid g2"><div class="field"><label class="req" for="exD">Date</label><input id="exD" type="date" name="edate" required max="' . today() . '" value="' . today() . '"></div><div class="field"><label class="req" for="exV">Voucher no.</label><input id="exV" name="reference" required maxlength="60"></div>'
  . '<div class="field"><label class="req" for="exC">Category</label><select id="exC" name="category" required>' . opt(Finance::EXPENSE_CATS, '') . '</select></div><div class="field"><label class="req" for="exA">Amount (GH₵)</label><input id="exA" name="amount" type="number" min="0.01" step="0.01" required></div></div>'
  . '<div class="field"><label class="req" for="exS">Description</label><input id="exS" name="description" required></div><div class="grid g2"><div class="field"><label for="exP">Payee</label><input id="exP" name="payee"></div><div class="field"><label for="exM">Paid by</label><select id="exM" name="method">' . opt(Finance::METHODS, 'Cash') . '</select></div></div>'
  . (can('fin.approve') ? '' : '<p class="small muted">An accountant approves the voucher before it counts as spent.</p>'), url('app/finance?tab=expenses'), 'Save'); ?>
<?php endif; ?>

<?php if (!empty($payPupils)):
  $pick = input_int('pay'); $po = '';
  foreach ($payPupils as $p) { $b = (int) $p['bal']; $po .= '<option value="' . (int) $p['id'] . '" data-alert="Balance for ' . e($p['first_name'] . ' ' . $p['last_name']) . ': ' . e(ghs(abs($b))) . ($b < 0 ? ' (credit)' : '') . '"' . ($pick === (int) $p['id'] ? ' selected' : '') . '>' . e($p['last_name'] . ', ' . $p['first_name'] . ' — ' . $p['class_name'] . ' (' . $p['pupil_no'] . ')') . '</option>'; }
  $pre = $pick ? current(array_filter($payPupils, fn($p) => (int) $p['id'] === $pick)) : null;
  $dlg = edit_dialog('dlg-pay', 'Record fee payment', '<input type="hidden" name="do" value="pay"><div class="alert info" data-pay-alert>' . ($pre ? e('Balance for ' . $pre['first_name'] . ' ' . $pre['last_name'] . ': ' . ghs(abs((int) $pre['bal']))) : 'Select a pupil to see the balance.') . '</div>'
    . '<div class="field"><label class="req" for="pfP">Pupil</label><select id="pfP" name="pupil_id" required data-alert-target="[data-pay-alert]"><option value="">— choose —</option>' . $po . '</select></div>'
    . '<div class="grid g2"><div class="field"><label class="req" for="pfA">Amount (GH₵)</label><input id="pfA" name="amount" type="number" min="0.01" step="0.01" required' . ($pre && $pre['bal'] > 0 ? ' value="' . cedis($pre['bal']) . '"' : '') . '></div><div class="field"><label class="req" for="pfM">Payment method</label><select id="pfM" name="method">' . opt(Finance::METHODS, 'Cash') . '</select></div>'
    . '<div class="field"><label for="pfR">Transaction / reference no.</label><input id="pfR" name="reference" autocomplete="off"><small>Required for MoMo, bank and cheque. Duplicate references are rejected.</small></div><div class="field"><label class="req" for="pfD">Payment date</label><input id="pfD" type="date" name="pay_date" required max="' . today() . '" value="' . today() . '"></div>'
    . '<div class="field"><label for="pfB">Paid by</label><input id="pfB" name="payer"></div><div class="field"><label for="pfT">Payer phone</label><input id="pfT" name="payer_phone" type="tel"></div></div>'
    . '<p class="small muted">MoMo and bank payments stay <b>Pending</b> until another officer finds the reference on the merchant or bank statement. The payment goes to the oldest unpaid invoice.</p>',
    url('app/finance?tab=payments'), 'Post payment & issue receipt');
  echo $pick ? str_replace('<div class="dlg" id="dlg-pay" hidden', '<div class="dlg" id="dlg-pay" hidden data-open', $dlg) : $dlg;
endif; ?>
<?php $body = ob_get_clean(); $GLOBALS['skip_page_kpis'] = $K !== ''; ?>
<div class="stickgrp stickrow"><?= $K ?><nav class="tabs"><?php foreach ($tabs as $k => $l): ?><a href="?tab=<?= $k ?>&amp;term=<?= $tid ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav></div>
<?= $body ?>

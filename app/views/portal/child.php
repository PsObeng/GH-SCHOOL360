<?php $tabs = ['overview' => 'Overview', 'results' => 'Results', 'attendance' => 'Attendance', 'homework' => 'Homework', 'events' => 'Events & consent']; if ($isParent) $tabs = array_slice($tabs, 0, 3, true) + ['fees' => 'Fees & payment'] + array_slice($tabs, 3, null, true); $isEcd = is_ecd($p['stage'] ?? ''); ?>
<div class="phead"><h1><?= $isParent ? 'Parent portal' : 'Hello, ' . e($p['first_name']) . '! 👋' ?></h1><p class="sub"><?= $isParent ? 'Welcome, ' . e(current_user()['name']) . '. You can only see children linked to your account.' : e($p['class_name'] ?? '') . ' · ' . e(term_name((int) ($t['id'] ?? 0))) ?></p></div>
<?php if ($isParent): ?><div class="kidchips"><?php foreach ($kids as $k): ?><a class="card kidchip<?= (int) $k['id'] === (int) $p['id'] ? ' on' : '' ?>" href="<?= url('portal/child/' . $k['id']) ?>"<?= (int) $k['id'] === (int) $p['id'] ? ' aria-current="page"' : '' ?>><?= pav($k['first_name'] . ' ' . $k['last_name'], $k['sex'], 'p' . $k['id']) ?><span><b><?= e($k['first_name']) ?></b><small><?= e($k['class_name']) ?></small></span></a><?php endforeach; ?></div><?php endif; ?>
<?php if (!$isParent):
    $over = count(array_filter($loans, fn($l) => $l['due_on'] < today()));
    $lr = $cards[0] ?? null; ?>
<?= kpi_row([
    [$att['pct'] !== null && $att['pct'] < 85 ? 'red' : 'green', 'My attendance', $att['pct'] !== null ? $att['pct'] . '%' : '—', $att['attended'] . ' of ' . $att['days'] . ' days', '?tab=attendance'],
    [$hwDue ? 'gold' : 'green', 'Homework due', $hwDue, $hwList && $hwList[0]['due_on'] ? 'next due ' . fdate($hwList[0]['due_on'], 'j M') : 'all caught up', '?tab=homework'],
    [$next ? 'green' : 'muted', 'Next lesson', $next ? ($next['code'] ?: '—') : '—', $next ? $next['subject'] . ' · ' . $next['when'] : 'no lesson scheduled'],
    [$lr ? 'info' : 'muted', 'Last result', $lr && $lr['average'] !== null ? $lr['average'] . '%' : '—', $lr ? ($lr['position'] ? ordinal((int) $lr['position']) . ' of ' . (int) $lr['class_size'] . ' · ' : '') . $lr['term'] : 'no results yet', '?tab=results'],
    ['gold', 'Report cards', count($cards), 'published', '?tab=results'],
    [$over ? 'red' : 'info', 'Library books', count($loans), $over ? $over . ' overdue' : ($loans ? 'all on time' : 'none borrowed')],
    ['wine', 'Coming up', count($coming), $coming ? fdate($coming[0]['start_date'], 'j M') . ' · ' . $coming[0]['title'] : 'nothing scheduled', '?tab=events'],
    ['green', 'House', $house ? str_replace(' House', '', $house['name']) : '—', 'Go, team!'],
]) ?>
<?php else: ?>
<?= kpi_row([
    ['green', 'Attendance this term', $att['pct'] !== null ? $att['pct'] . '%' : '—', $att['absent'] . ' absent · ' . $att['late'] . ' late', '?tab=attendance'],
    $isParent ? [$balance > 0 ? 'red' : 'green', 'Fee balance', $balance > 0 ? ghs($balance) : 'GH₵ 0.00', $balance > 0 ? 'pay with MoMo' : 'fully paid', '?tab=fees'] : null,
    ['info', 'Homework due', $hwDue, 'still to hand in', '?tab=homework'],
    ['gold', 'Slips to sign', $slips, 'event consent', '?tab=events'],
    ['wine', 'Latest report', $cards ? ($cards[0]['average'] !== null ? $cards[0]['average'] . '%' : 'Ready') : '—', $cards ? $cards[0]['year'] . ' ' . $cards[0]['term'] . ($cards[0]['position'] ? ' · ' . ordinal((int) $cards[0]['position']) . ' of ' . (int) $cards[0]['class_size'] : '') : 'not yet published', '?tab=results'],
    ['green', 'Class', $p['class_name'] ?? '—', $teacher ? 'teacher: ' . staff_name($teacher) : $p['pupil_no']],
]) ?>
<?php endif; ?>
<nav class="tabs"><?php foreach ($tabs as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'overview' && !$isParent): ?>
<div class="grid g2" style="margin-top:16px">
  <div class="card"><h3>📝 Homework</h3><?php if ($hwList): ?><ul class="list pills"><?php foreach ($hwList as $h): ?><li><span><b><?= e($h['subject']) ?></b> — <?= e($h['title']) ?><?= $h['details'] ? '<br><small class="muted">' . e($h['details']) . '</small>' : '' ?></span><span class="sp"></span><?= $h['due_on'] ? '<span class="whenpill ' . ($h['due_on'] <= date('Y-m-d', strtotime('+1 day')) ? 'soon' : 'near') . '">due ' . fdate($h['due_on'], 'D j M') . '</span>' : '' ?></li><?php endforeach; ?></ul><?php else: ?><p class="empty">All caught up — no homework due.</p><?php endif; ?></div>
  <div class="card"><h3>📊 My results</h3><?php if ($cards): ?><div class="mtiles"><?php foreach ($cards as $c): ?><a class="mtile" href="<?= url('print/report?term=' . $c['term_id'] . '&pupil=' . $p['id']) ?>" title="Open <?= e($c['year'] . ' ' . $c['term']) ?> report card"><span class="mchip b-info"><?= e($c['class_name']) ?></span><?php if ($c['average'] !== null): ?><b class="mbig"><?= e($c['average']) ?>%</b><?php endif; ?><b class="mttl"><?= e($c['year'] . ' ' . $c['term']) ?></b><small class="mmeta">published <?= fdate($c['published_at'] ?? null) ?></small></a><?php endforeach; ?></div><?php else: ?><p class="empty">No results published yet.</p><?php endif; ?></div>
  <div class="card" style="grid-column:1/-1"><h3>📅 My timetable</h3>
    <div class="tablewrap"><table class="t tt nonum"><thead><tr><th style="width:110px">Period</th><?php foreach (DAYS as $di => $dn): ?><th<?= $di === (int) date('N') ? ' style="color:var(--wine)"' : '' ?>><?= $dn ?></th><?php endforeach; ?></tr></thead><tbody>
    <?php foreach ($periods as $pr): ?><tr><th><?= e($pr['label']) ?><br><span class="small muted"><?= e($pr['start'] . '–' . $pr['end']) ?></span></th>
      <?php if ($pr['type'] !== 'lesson'): ?><td colspan="<?= count(DAYS) ?>" class="brk"><?= e($pr['label']) ?></td><?php else: foreach (DAYS as $di => $dn): $c = $grid[$di][$pr['code']] ?? null; ?><td><?php if ($c): ?><b><?= e($c['subject']) ?></b><br><span class="small muted"><?= e($c['teacher']) ?></span><?php endif; ?></td><?php endforeach; endif; ?></tr><?php endforeach; ?>
    <?php if (!$periods): ?><tr><td colspan="6" class="empty">No timetable yet.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card"><h3>📚 My library books</h3><?php if ($loans): ?><div class="mtiles"><?php foreach ($loans as $l): $od = $l['due_on'] < today(); ?><div class="mtile"><span class="mchip <?= $od ? 'b-bad' : 'b-ok' ?>"><?= $od ? 'Overdue' : 'On loan' ?></span><b class="mttl"><?= e($l['title']) ?></b><small class="mmeta">due <?= fdate($l['due_on']) ?></small></div><?php endforeach; ?></div><?php else: ?><p class="empty">No books borrowed.</p><?php endif; ?></div>
  <div class="card"><h3>📣 Announcements</h3><?php if ($notices): ?><ul class="list"><?php foreach ($notices as $n): ?><li style="display:block"><b><a href="<?= url('news/' . $n['slug']) ?>"><?= e($n['title']) ?></a></b><br><span class="small"><?= e($n['summary'] ?? '') ?></span></li><?php endforeach; ?></ul><?php else: ?><p class="empty">None</p><?php endif; ?>
    <p class="small muted" style="margin:8px 0 0">Messaging is not available to pupils — talk to your class teacher.</p></div>
</div>

<?php elseif ($tab === 'overview'): ?>
<div class="grid g2" style="margin-top:16px">
  <div class="card"><h2>Today’s lessons</h2><?php if ($today): ?><ul class="plain"><?php foreach ($today as $l): ?><li><span class="mono small"><?= e($l['period']) ?></span> <?= e($l['subject']) ?></li><?php endforeach; ?></ul><?php else: ?><p class="muted">No lessons today.</p><?php endif; ?></div>
  <div class="card"><h2>Latest homework</h2><?php if ($homework): ?><ul class="plain"><?php foreach ($homework as $h): ?><li><b><?= e($h['subject']) ?>:</b> <?= e($h['title']) ?><?= $h['due_on'] ? ' <span class="small muted">due ' . fdate($h['due_on'], 'D j M') . '</span>' : '' ?></li><?php endforeach; ?></ul><?php else: ?><p class="muted">No homework posted.</p><?php endif; ?></div>
</div>

<?php elseif ($tab === 'results'): ?>
<?php if (!$cards): ?><p class="card empty">No report cards have been published yet. You will receive an SMS when results are ready.</p><?php else: $c = $cards[0]; ?>
<div class="card flush"><div class="card-h"><h2 style="margin:0"><?= e($c['year'] . ' ' . $c['term']) ?> — <?= e($c['class_name']) ?></h2><a class="btn sm pri" href="<?= url('print/report?term=' . $c['term_id'] . '&pupil=' . $p['id']) ?>">📄 Full report card</a></div>
<?php if ($isEcd || !$mine): ?>
  <table class="t"><tbody><?php foreach (json_decode(school('ecd_domains', '[]'), true) ?: [] as $dom): ?><tr><td><?= e($dom) ?></td><td><b><?= e($ecd[$dom] ?? '—') ?></b></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?>
  <div class="tablewrap"><table class="t"><thead><tr><th>Subject</th><th class="num">Total</th><th>Grade</th><th>Remark</th><th class="num">Position</th></tr></thead><tbody>
  <?php foreach ($res['subs'] as $s): $x = $mine['per'][$s['id']]; ?><tr><td><?= e($s['name']) ?></td><td class="num"><b><?= $x['total'] ?? '—' ?></b></td><td><?= e($x['grade']['grade']) ?></td><td class="small"><?= e($x['grade']['remark']) ?></td><td class="num"><?= $x['pos'] ? ordinal($x['pos']) : '—' ?></td></tr><?php endforeach; ?>
  <tr><th>Average</th><th class="num"><?= $mine['avg'] ?? '—' ?>%</th><th colspan="2">Position in class</th><th class="num"><?= $mine['position'] ? ordinal($mine['position']) . ' of ' . count($res['rows']) : '—' ?></th></tr></tbody></table></div>
<?php endif; ?>
<div style="padding:12px 18px"><p><b>Class teacher:</b> <i><?= e($c['teacher_comment'] ?? '') ?></i></p><p><b>Headteacher:</b> <i><?= e($c['head_comment'] ?? '') ?></i></p></div></div>
<?php if (count($cards) > 1): ?><div class="card flush" style="margin-top:16px"><h2>Earlier reports</h2><table class="t"><tbody><?php foreach (array_slice($cards, 1) as $o): ?><tr><td><?= e($o['year'] . ' ' . $o['term']) ?></td><td><?= e($o['class_name']) ?></td><td class="num"><?= $o['average'] !== null ? e($o['average']) . '%' : '' ?></td><td><?= $o['position'] ? ordinal($o['position']) : '' ?></td><td><a class="btn sm" href="<?= url('print/report?term=' . $o['term_id'] . '&pupil=' . $p['id']) ?>">View</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php endif; ?>

<?php elseif ($tab === 'attendance'): ?>
<div style="margin-top:16px"><?= kpi_row([
  ['green', 'This term', $att['pct'] !== null ? $att['pct'] . '%' : '—', $att['attended'] . ' of ' . $att['days'] . ' days'],
  [$att['absent'] ? 'red' : 'green', 'Absent', $att['absent'], 'this term'],
  [$att['late'] ? 'gold' : 'green', 'Late', $att['late'], 'this term'],
  ['info', 'All time', $year['pct'] !== null ? $year['pct'] . '%' : '—', $year['days'] . ' days recorded'],
]) ?></div>
</div>
<div class="card flush" style="margin-top:16px"><h2>Recent days</h2><div class="tablewrap"><table class="t"><tbody>
<?php foreach ($recent as $r): ?><tr><td class="nowrap"><?= fdate($r['rdate'], 'D j M Y') ?></td><td><?= pill(Attendance::CODES[$r['mark']]) ?></td><td class="small"><?= e($r['reason'] ?? '') ?></td></tr><?php endforeach; ?>
<?php if (!$recent): ?><tr><td class="empty">No registers yet.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="card" style="margin-top:16px"><h3>Report an absence<span class="sp"></span><?php if ($isParent): ?><button type="button" class="btn sm pri" data-dlg="dlg-abs">New request</button><?php endif; ?></h3>
<?php if ($absReq): ?><ul class="list pills"><?php foreach ($absReq as $a): ?><li><?= fdate($a['from_date']) ?> – <?= fdate($a['to_date']) ?> · <?= e($a['reason']) ?><span class="sp"></span><?= pill($a['status']) ?></li><?php endforeach; ?></ul><?php else: ?><div class="empty">No requests</div><?php endif; ?>
<p class="small muted">Approved days are recorded as Excused on the class register. Contact the office about any mark you believe is wrong.</p></div>
<?php if ($isParent) echo edit_dialog('dlg-abs', 'Absence / leave request for ' . $p['first_name'], '<input type="hidden" name="do" value="absence"><div class="grid g2"><div class="field"><label class="req" for="abF">From</label><input id="abF" type="date" name="from_date" required value="' . today() . '"></div><div class="field"><label class="req" for="abT">To</label><input id="abT" type="date" name="to_date" required value="' . today() . '"></div></div><div class="field"><label class="req" for="abR">Reason</label><textarea id="abR" name="reason" required minlength="4" rows="3"></textarea></div>', url('portal/child/' . $p['id'] . '?tab=attendance'), 'Send request', 'slim'); ?>

<?php elseif ($tab === 'fees'): ?>
<div class="grid g2">
<div class="card stack">
  <h2>Balance: <span style="color:<?= $balance > 0 ? 'var(--bad)' : 'var(--ok)' ?>"><?= $balance >= 0 ? ghs($balance) : 'CR ' . ghs(-$balance) ?></span></h2>
  <?php if ($balance > 0): ?>
  <form method="post" class="stack" data-confirm="You will receive a prompt on your phone to approve this payment. Continue?"><?= csrf_field() ?><input type="hidden" name="do" value="pay">
    <div class="grid g2">
      <div class="field"><label class="req" for="pa">Amount (GHS)</label><input id="pa" name="amount" inputmode="decimal" required value="<?= number_format($balance / 100, 2, '.', '') ?>"></div>
      <div class="field"><label class="req" for="pn">Network</label><select id="pn" name="network"><?= opt(['MTN Mobile Money', 'Telecel Cash', 'AirtelTigo Money'], 'MTN Mobile Money') ?></select></div>
      <div class="field" style="grid-column:1/-1"><label class="req" for="pw">Mobile money number</label><input id="pw" name="wallet" type="tel" required value="<?= e($g['phone'] ?? '') ?>"></div>
    </div>
    <button class="btn pri">Pay with Mobile Money</button>
    <p class="small muted">Never share your MoMo PIN with anyone — the school will never ask for it. You approve the payment on your own phone.</p>
  </form>
  <?php endif; ?>
  <p class="small">Other ways to pay: bank — <?= e(school('bank_details')) ?>; or cash at the bursary. Use pupil ID <b><?= e($p['pupil_no']) ?></b> as the reference.</p>
  <p><a class="btn sm" href="<?= url('print/statement/' . $p['id']) ?>">📄 Statement of account</a></p>
</div>
<div class="card flush"><h2>Invoices</h2><div class="tablewrap"><table class="t"><tbody>
<?php foreach ($invoices as $i): ?><tr><td class="mono small"><?= e($i['invoice_no']) ?></td><td><?= e(term_name((int) $i['term_id'])) ?></td><td class="num"><?= ghs(Finance::invoiceTotal((int) $i['id'])) ?></td><td><?= pill(Finance::invStatus($i)) ?></td><td><a class="btn sm" href="<?= url('print/invoice/' . $i['id']) ?>">View</a></td></tr><?php endforeach; ?>
<?php if (!$invoices): ?><tr><td class="empty">No invoices.</td></tr><?php endif; ?></tbody></table></div></div>
</div>
<div class="card flush" style="margin-top:16px"><h2>Payments</h2><div class="tablewrap"><table class="t"><thead><tr><th>Date</th><th>Receipt</th><th>Method</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($payments as $py): ?><tr><td class="nowrap"><?= fdate($py['pay_date']) ?></td><td class="mono small"><?= e($py['receipt_no']) ?></td><td class="small"><?= e($py['method']) ?></td><td class="num"><?= $py['kind'] === 'refund' ? '−' : '' ?><?= ghs($py['amount_p']) ?></td><td><?= pill($py['status']) ?></td><td><?php if (in_array($py['status'], Finance::OK, true)): ?><a class="btn sm" href="<?= url('print/receipt/' . $py['id']) ?>">Receipt</a><?php elseif ($py['status'] === 'Pending' && $py['channel'] === 'Portal' && $py['provider_token']): ?><a class="btn sm" href="<?= url('pay/sandbox/' . $py['provider_token']) ?>">Complete</a><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$payments): ?><tr><td colspan="6" class="empty">No payments yet.</td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'homework'): ?>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Set</th><th>Subject</th><th>Task</th><th>Due</th></tr></thead><tbody>
<?php foreach ($homework as $h): ?><tr><td class="nowrap small"><?= fdate($h['set_on'], 'D j M') ?></td><td><?= e($h['subject']) ?><br><span class="small muted"><?= e($h['kind']) ?></span></td><td><b><?= e($h['title']) ?></b><?= $h['details'] ? '<br><span class="small">' . nl2br(e($h['details'])) . '</span>' : '' ?></td><td class="nowrap"><?= $h['due_on'] ? fdate($h['due_on'], 'D j M') . ($h['due_on'] < today() ? '' : ' ' . pill('Open')) : '—' ?></td></tr><?php endforeach; ?>
<?php if (!$homework): ?><tr><td colspan="4" class="empty">No homework posted.</td></tr><?php endif; ?></tbody></table></div></div>

<?php else: ?>
<div class="stack">
<?php foreach ($events as $e): ?><div class="card"><div class="cal-item" style="border:0;padding:0"><div class="cal-date"><b><?= fdate($e['start_date'], 'j') ?></b><small><?= fdate($e['start_date'], 'M') ?></small></div><div style="flex:1">
  <b><?= e($e['title']) ?></b> <span class="small muted"><?= e($e['kind']) ?><?= $e['venue'] ? ' · ' . e($e['venue']) : '' ?><?= $e['start_time'] ? ' · ' . e($e['start_time']) : '' ?></span>
  <?= $e['description'] ? '<p class="small">' . nl2br(e($e['description'])) . '</p>' : '' ?><?= $e['cost_p'] ? '<p class="small">Cost: <b>' . ghs($e['cost_p']) . '</b></p>' : '' ?>
  <?php if ($e['needs_consent']): ?><p>Your consent: <?= $e['decision'] ? pill($e['decision']) : '<span class="pill pill-warn">! needed</span>' ?></p>
    <?php if ($isParent): ?><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="do" value="consent"><input type="hidden" name="event_id" value="<?= $e['id'] ?>"><button class="btn sm green" name="decision" value="Yes">✓ I consent for <?= e($p['first_name']) ?> to attend</button><button class="btn sm" name="decision" value="No">✕ Not attending</button></form><?php endif; ?>
  <?php endif; ?>
</div></div></div><?php endforeach; ?>
<?php if (!$events): ?><p class="card empty">No upcoming events.</p><?php endif; ?>
</div>
<?php endif; ?>

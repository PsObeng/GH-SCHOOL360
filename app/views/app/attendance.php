<?php
/* Attendance & punctuality — the specification's Pages.attendance: Take register | Daily overview |
   Class summary & register print | Corrections | Parent absence requests | Late arrivals | Staff attendance. */
$pcell = fn($p, $sub = null) => '<a class="who" href="' . url('app/pupils/' . ($p['pupil_id'] ?? $p['id'])) . '">' . pav($p['first_name'] . ' ' . $p['last_name'], $p['sex'], 'p' . ($p['pupil_id'] ?? $p['id'])) . '<span><b>' . e($p['first_name'] . ' ' . $p['last_name']) . '</b>' . ($sub !== null && $sub !== '' ? '<small>' . e($sub) . '</small>' : '') . '</span></a>';
$scell = fn($s) => '<span class="who">' . pav($s['first_name'] . ' ' . $s['last_name'], $s['sex'], 's' . ($s['teacher_id'] ?? $s['id'])) . '<span><b>' . e(trim($s['title'] . ' ' . $s['first_name'] . ' ' . $s['last_name'])) . '</b></span></span>';
$badge = fn($m) => ['P' => '<span class="badge b-ok">Present</span>', 'A' => '<span class="badge b-bad">Absent</span>', 'L' => '<span class="badge b-warn">Late</span>', 'E' => '<span class="badge b-info">Excused</span>'][$m] ?? '—';
?>
<div class="page-h"><div><h1>Attendance &amp; punctuality</h1><p>Teacher opens register → marks → submits → parents alerted per policy → corrections via approval</p></div></div>
<nav class="tabs"><?php foreach ($tabs as $k => [$l]): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'take'): $ro = (bool) $reg; $open = !$ro && $schoolDay && $cid; ?>
<?php if ($open): ?><form method="post" id="rgForm" data-confirm="Submit the register? It is locked afterwards (changes need an approved correction)."><?= csrf_field() ?><input type="hidden" name="do" value="submit"><input type="hidden" name="class_id" value="<?= $cid ?>"><input type="hidden" name="date" value="<?= e($date) ?>"></form><?php endif; ?>
<div class="card">
  <form class="row ctl rgbar" method="get"><input type="hidden" name="tab" value="take">
    <div class="fld"><label for="rgC">Class</label><select class="inp" id="rgC" name="class" data-autosubmit><?= opt($classes, $cid) ?></select></div>
    <div class="fld"><label for="rgD">Date</label><input class="inp" type="date" id="rgD" name="date" value="<?= e($date) ?>" max="<?= today() ?>" data-autosubmit></div>
    <span class="rgtools"><?php if ($open): ?><button type="button" class="btn sm" data-mark-all="P" title="Mark all present"><span class="lg">Mark all present</span><span class="sm2">All present</span></button>
      <span class="attkey"><?php foreach (Attendance::CODES as $k => $w): ?><span class="k <?= $k ?>" title="<?= $k ?> = <?= $w ?>"><i><?= $k ?></i><span><?= $w ?></span></span><?php endforeach; ?></span>
      <span class="tally" id="rgCount" aria-live="polite"></span><?php endif; ?></span>
    <span class="sp"></span>
    <div><?= !$cid ? '' : (!$schoolDay ? '<span class="badge b-warn">Not a school day (weekend, holiday or break)</span>' : ($reg ? '<span class="badge b-ok">Submitted ' . e(fdt($reg['submitted_at'])) . '</span>' : '<span class="badge b-bad">Not yet submitted</span>')) ?></div>
  </form>
  <?php if (!$cid): ?><div class="empty">No classes assigned to you.</div>
  <?php else: ?>
  <?php if ($ro): ?><div class="alert info">This register is locked after submission<?= $by ? ' (submitted by ' . e($by) . ')' : '' ?>. Use “Request correction” for any change — it will need approval.</div><?php endif; ?>
  <div class="tw"><table class="t nonum"><thead><tr><th>#</th><th>Pupil</th><th>Status</th><th>Reason / note</th></tr></thead><tbody>
  <?php foreach ($pupils as $i => $p): $pid = (int) $p['id']; $m = $marks[$pid] ?? null; $pre = $prefill[$pid] ?? null; ?><tr><td><?= $i + 1 ?></td>
    <td class="nowrap"><?= $pcell($p, $p['pupil_no']) ?><?= $p['allergies'] ? ' <span class="badge b-bad" title="Allergy: ' . e($p['allergies']) . '">⚕</span>' : '' ?></td>
    <td class="nowrap"><?php if ($ro): ?><?= $badge($m['mark'] ?? '') ?><?php if ($m && isset($pending[$pid])): ?> <span class="badge b-warn">correction pending</span><?php elseif ($m && can('att.take')): ?> <button type="button" class="btn sm" data-dlg="dlg-corr-<?= $pid ?>">Request correction</button><?php endif; ?>
      <?php else: ?><span class="att-btns" role="radiogroup" aria-label="Attendance for <?= e($p['first_name']) ?>"><?php foreach (Attendance::CODES as $k => $l): ?><label title="<?= $l ?>"><input type="radio" form="rgForm" name="m[<?= $pid ?>]" value="<?= $k ?>"<?= $pre && $k === 'E' ? ' checked' : '' ?><?= $open ? '' : ' disabled' ?>><span class="<?= $k ?>"><?= $k ?></span><span class="sr"><?= $l ?></span></label><?php endforeach; ?></span><?php endif; ?></td>
    <td><?php if ($ro): ?><?= e((string) ($m['reason'] ?? '')) ?><?php else: ?><input class="inp" form="rgForm" name="r[<?= $pid ?>]" value="<?= e((string) $pre) ?>" placeholder="Reason (for A / E)" aria-label="Reason for <?= e($p['first_name']) ?>"<?= $open ? '' : ' disabled' ?>><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$pupils): ?><tr><td colspan="4" class="empty">No pupils on roll in this class.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?php if ($open && $pupils): ?><div class="row" style="margin-top:12px"><span class="sp"></span><button class="btn pri" form="rgForm">Submit register</button></div><?php endif; ?>
  <?php endif; ?>
</div>
<?php if ($ro && can('att.take')) foreach ($pupils as $p) { $pid = (int) $p['id']; $m = $marks[$pid] ?? null; if (!$m || isset($pending[$pid])) continue;
    $o = ''; foreach (Attendance::CODES as $k => $l) if ($k !== $m['mark']) $o .= '<option value="' . $k . '">' . $l . '</option>';
    echo edit_dialog('dlg-corr-' . $pid, 'Correction — ' . $p['first_name'] . ' ' . $p['last_name'] . ' · ' . fdate($date),
        '<p>Currently recorded: ' . $badge($m['mark']) . '</p><input type="hidden" name="do" value="correct"><input type="hidden" name="register_id" value="' . (int) $reg['id'] . '"><input type="hidden" name="pupil_id" value="' . $pid . '">'
        . '<div class="field"><label class="req" for="co' . $pid . '">Change to</label><select id="co' . $pid . '" name="to" required>' . $o . '</select></div>'
        . '<div class="field"><label class="req" for="cr' . $pid . '">Reason</label><textarea id="cr' . $pid . '" name="reason" required minlength="4" rows="3"></textarea></div>',
        url('app/attendance?tab=take&class=' . $cid . '&date=' . $date), 'Submit for approval', 'slim'); } ?>

<?php elseif ($tab === 'daily'): ?>
<div class="card">
  <?= kpi_row([[$ds['pct'] !== null && $ds['pct'] < 90 ? 'gold' : 'green', 'Attendance', $ds['pct'] !== null ? $ds['pct'] . '%' : '—', $ds['total'] . ' marks'], ['red', 'Absent', $ds['A'], 'unexcused'], ['gold', 'Late', $ds['L'], ''], ['info', 'Registers missing', $missing, is_school_day($day) ? 'of ' . count($list) : 'not a school day']], 'kgrid') ?>
  <template class="tbx"><form class="tfld" method="get"><input type="hidden" name="tab" value="daily"><label for="dyD">Date</label><input class="inp" type="date" id="dyD" name="date" value="<?= e($day) ?>" max="<?= today() ?>" data-autosubmit></form></template>
  <div data-tbar-here></div>
  <div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Class</th><th>Teacher</th><th>Register</th><th class="n">P</th><th class="n">A</th><th class="n">L</th><th class="n">E</th><th class="n">%</th></tr></thead><tbody>
  <?php foreach ($list as $c): $r = (bool) $c['reg']; ?><tr<?= can('att.take') ? ' data-href="' . e(url('app/attendance?tab=take&class=' . $c['id'] . '&date=' . $day)) . '" style="cursor:pointer"' : '' ?>><td class="nowrap"><?= e($c['name']) ?></td><td class="nowrap"><?= $c['teacher_id'] && $c['first_name'] !== null ? $scell($c) : '—' ?></td>
    <td class="nowrap"><?= $r ? '<span class="badge b-ok">Submitted</span> <small>' . e(fdt($c['submitted_at'])) . '</small>' : '<span class="badge b-bad">Missing</span>' ?></td>
    <td class="n"><?= $r ? (int) $c['p'] : '—' ?></td><td class="n"><?= $r ? (int) $c['a'] : '—' ?></td><td class="n"><?= $r ? (int) $c['l'] : '—' ?></td><td class="n"><?= $r ? (int) $c['e'] : '—' ?></td>
    <td class="n"><?= $r && $c['tot'] ? round(((int) $c['p'] + (int) $c['l']) / (int) $c['tot'] * 100) . '%' : '—' ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8" class="empty">No classes.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php elseif ($tab === 'summary'): $cname = ''; foreach ($classes as $c) if ((int) $c['id'] === $cid) $cname = $c['name']; ?>
<div class="card">
  <form class="row rcpick noprint" method="get"><input type="hidden" name="tab" value="summary">
    <div class="fld"><label for="smC">Class</label><select class="inp" id="smC" name="class" data-autosubmit><?= opt($classes, $cid) ?></select></div>
    <div class="fld"><label for="smT">Term</label><select class="inp" id="smT" name="term" data-autosubmit><?php foreach ($terms as $x): ?><option value="<?= (int) $x['id'] ?>"<?= (int) $x['id'] === $tid ? ' selected' : '' ?>><?= e($x['year_name'] . ' ' . $x['name']) ?></option><?php endforeach; ?></select></div>
    <div class="fld"><label for="smM">Printable month</label><input type="month" class="inp" id="smM" name="month" value="<?= e($month) ?>" data-autosubmit></div>
    <button type="button" class="btn sm" data-print-node="smO" title="Print register">🖨 Print<span class="pnm"> register</span></button></form>
  <div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Pupil</th><th class="n">Days</th><th class="n">Present</th><th class="n">Late</th><th class="n">Excused</th><th class="n">Absent</th><th class="n">Attendance %</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $s = $r['s']; ?><tr><td class="nowrap"><?= $pcell($r['p'], $r['p']['pupil_no']) ?></td><td class="n"><?= $s['days'] ?></td><td class="n"><?= $s['present'] ?></td><td class="n"><?= $s['late'] ?></td><td class="n"><?= $s['excused'] ?></td><td class="n"><?= $s['absent'] ?></td>
    <td class="n"><?= $s['pct'] === null ? '—' : '<b style="color:' . ($s['pct'] < $threshold ? 'var(--bad)' : 'inherit') . '">' . $s['pct'] . '%</b>' ?></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">No pupils in this class for the term.</td></tr><?php endif; ?>
  </tbody></table></div>
  <div id="smO"><h3 style="margin-top:16px">Register — <?= e($cname) ?> · <?= e($month) ?></h3><div style="overflow-x:auto"><table class="tt"><tr><th style="text-align:left">Pupil</th><?php foreach ($days as $d): ?><th><?= (int) substr($d, 8) ?></th><?php endforeach; ?><th>P</th><th>A</th></tr>
  <?php foreach ($rows as $r): $pp = 0; $aa = 0; $pid = (int) $r['p']['id']; ?><tr><td style="text-align:left;white-space:nowrap"><?= e($r['p']['last_name'] . ', ' . $r['p']['first_name']) ?></td><?php foreach ($days as $d): $m = $grid[$pid][$d] ?? ''; if ($m === 'P' || $m === 'L') $pp++; if ($m === 'A') $aa++; ?><td<?= $m === 'A' ? ' style="color:var(--bad);font-weight:700"' : '' ?>><?= $m === 'P' ? '✓' : e($m) ?></td><?php endforeach; ?><td><b><?= $pp ?></b></td><td><b><?= $aa ?></b></td></tr><?php endforeach; ?>
  </table></div><?php if (!$days): ?><p class="small muted">No registers were submitted for this class in <?= e(date('F Y', strtotime($month . '-01'))) ?>.</p><?php endif; ?></div>
</div>

<?php elseif ($tab === 'corrections'): ?>
<div class="card"><div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Requested</th><th>Pupil</th><th>Date</th><th>Change</th><th>Reason</th><th>By</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $c): ?><tr><td class="nowrap"><?= e(fdt($c['created_at'])) ?></td><td class="nowrap"><?= e($c['first_name'] . ' ' . $c['last_name']) ?><br><small><?= e($c['class_name']) ?></small></td><td class="nowrap"><?= fdate($c['rdate']) ?></td>
  <td class="nowrap"><?= Attendance::CODES[$c['from_mark']] ?> → <b><?= Attendance::CODES[$c['to_mark']] ?></b></td><td><?= e($c['reason']) ?></td><td class="nowrap"><?= e($c['requester']) ?></td><td class="nowrap"><?= pill($c['status']) ?></td>
  <td class="nowrap"><?php if ($c['status'] === 'Pending' && can('att.correct')): ?><span class="acts"><form method="post" action="<?= url('app/attendance/' . $c['id'] . '?tab=corrections') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="decide"><input type="hidden" name="ok" value="1"><button class="btn sm pri">Approve</button></form><form method="post" action="<?= url('app/attendance/' . $c['id'] . '?tab=corrections') ?>" class="inline-form" data-confirm="Reject this correction?"><?= csrf_field() ?><input type="hidden" name="do" value="decide"><input type="hidden" name="ok" value="0"><button class="btn sm">Reject</button></form></span><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="8" class="empty">No correction requests.</td></tr><?php endif; ?>
</tbody></table></div></div>

<?php elseif ($tab === 'requests'): ?>
<div class="card"><div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Pupil</th><th>From</th><th>To</th><th>Reason</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $a): ?><tr><td class="nowrap"><?= $pcell($a, $a['class_name']) ?></td><td class="nowrap"><?= fdate($a['from_date']) ?></td><td class="nowrap"><?= fdate($a['to_date']) ?></td><td><?= e($a['reason']) ?></td><td class="nowrap"><?= pill($a['status']) ?></td>
  <td class="nowrap"><?php if ($a['status'] === 'Pending'): ?><span class="acts"><?php foreach (['1' => ['Approve', 'btn sm pri'], '0' => ['Decline', 'btn sm']] as $v => [$lab, $cls]): ?><form method="post" action="<?= url('app/attendance/' . $a['id'] . '?tab=requests') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="absence"><input type="hidden" name="ok" value="<?= $v ?>"><button class="<?= $cls ?>"><?= $lab ?></button></form><?php endforeach; ?></span><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="6" class="empty">No absence requests from parents.</td></tr><?php endif; ?>
</tbody></table></div></div>

<?php elseif ($tab === 'late'): ?>
<div class="card"><div class="tbar one"><b class="rowttl">Late arrivals this term (after <?= e($lateAfter) ?>)</b></div><div data-tbar-here></div>
<div class="tablewrap"><table class="t"><thead><tr><th>Pupil</th><th class="n">Times late</th><th>Most recent</th><th>Transport</th></tr></thead><tbody>
<?php foreach ($list as $x): ?><tr><td class="nowrap"><?= $pcell($x, $x['class_name']) ?></td><td class="n"><?= $x['n'] >= 3 ? '<b style="color:var(--bad)">' . (int) $x['n'] . '</b>' : (int) $x['n'] ?></td><td class="nowrap"><?= fdate($x['last']) ?></td><td><?= e($x['route'] ?: 'Own arrangement') ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="4" class="empty">No late arrivals recorded this term.</td></tr><?php endif; ?>
</tbody></table></div></div>

<?php else: ?>
<form method="post" id="saForm"><?= csrf_field() ?><input type="hidden" name="do" value="staff"></form>
<div class="card"><h3>Staff attendance — <?= fdate($date) ?> <?= $saved ? '<span class="badge b-ok">Saved</span>' : '' ?></h3>
  <div class="tw"><table class="t nonum notools"><tr><th>Staff</th><th>Role</th><th>Status</th></tr>
  <?php foreach ($staff as $s): $sid = (int) $s['id']; $m = $marks[$sid] ?? (in_array($sid, $leave, true) ? 'E' : ''); ?><tr><td><?= e(staff_name($s)) ?></td><td><?= e($s['job_title']) ?></td>
    <td class="nowrap"><span class="att-btns" role="radiogroup" aria-label="Attendance for <?= e(staff_name($s)) ?>"><?php foreach (Attendance::CODES as $k => $l): ?><label title="<?= $l ?>"><input type="radio" form="saForm" name="m[<?= $sid ?>]" value="<?= $k ?>"<?= $m === $k ? ' checked' : '' ?>><span class="<?= $k ?>"><?= $k ?></span><span class="sr"><?= $l ?></span></label><?php endforeach; ?></span><?= in_array($sid, $leave, true) ? ' <span class="badge b-warn">On approved leave</span>' : '' ?></td></tr><?php endforeach; ?>
  </table></div>
  <div class="row" style="margin-top:10px"><span class="sp"></span><button class="btn pri" form="saForm">Save staff attendance</button></div></div>
<div class="card" style="margin-top:14px"><div class="tbar one"><b class="rowttl">Term summary</b></div><div data-tbar-here></div>
  <div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Staff</th><th class="n">Days</th><th class="n">Absent</th><th class="n">Late</th><th class="n">Attendance %</th></tr></thead><tbody>
  <?php foreach ($staff as $s): ?><tr><td class="nowrap"><a class="who" href="<?= url('app/staff/' . $s['id']) ?>"><?= pav($s['first_name'] . ' ' . $s['last_name'], $s['sex'], 's' . $s['id']) ?><span><b><?= e(staff_name($s)) ?></b><small><?= e($s['staff_no']) ?></small></span></a></td><td class="n"><?= $days ?></td><td class="n"><?= (int) $s['ab'] ?></td><td class="n"><?= (int) $s['lt'] ?></td><td class="n"><?= $days ? round((int) $s['att'] / $days * 100) : 0 ?>%</td></tr><?php endforeach; ?>
  </tbody></table></div></div>
<?php endif; ?>

<?php
/* Assessment & examinations — the specification's Pages.assessments: Mark sheets | Class broadsheet |
   Result analysis | Early years records | Seating & invigilation. */
$termSel = function (string $id) use ($terms, $tid) { $h = '<select class="inp" id="' . $id . '" name="term" data-autosubmit>'; foreach ($terms as $x) $h .= '<option value="' . (int) $x['id'] . '"' . ((int) $x['id'] === $tid ? ' selected' : '') . '>' . e($x['year_name'] . ' ' . $x['name']) . '</option>'; return $h . '</select>'; };
$bars = function (array $data, string $color = '', ?float $max = null, bool $h = false) {
    if (!$data) return '<div class="empty">No data</div>';
    $m = $max ?? max(1, ...array_map(fn($x) => (float) $x['value'], $data)); $o = '<div>';
    $pal = ['#006B3F', '#7a1631', '#d4a90a', '#1b4f8a', '#CE1126', '#0a7d46', '#5b2a86', '#b5651d'];
    foreach ($data as $i => $x) $o .= '<div style="display:grid;grid-template-columns:minmax(80px,120px) 1fr minmax(70px,max-content);gap:8px;align-items:center;margin:5px 0;font-size:12.5px"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' . e($x['label']) . '">' . e($x['label']) . '</span><div style="background:var(--neu-bg);border-radius:6px;height:14px;overflow:hidden"><div style="height:100%;width:' . min(100, round((float) $x['value'] / $m * 100, 1)) . '%;background:' . ($x['color'] ?? ($color ?: $pal[$i % count($pal)])) . ';border-radius:6px"></div></div><b style="text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap">' . e($x['text'] ?? (string) $x['value']) . '</b></div>';
    return $o . '</div>';
};
$who = fn($s) => $s && isset($s['first_name']) ? '<span class="who">' . pav($s['first_name'] . ' ' . $s['last_name'], $s['sex'] ?? null, 's' . ($s['id'] ?? 0)) . '<span><b>' . e(trim(($s['title'] ?? '') . ' ' . $s['first_name'] . ' ' . $s['last_name'])) . '</b></span></span>' : '—';
?>
<div class="page-h"><div><h1>Assessment &amp; examinations</h1><p>Draft → Teacher Submitted → Academic Review → Headteacher Approval → Published → Locked</p></div></div>
<nav class="tabs"><?php foreach ($tabs as $k => $l): ?><a href="?tab=<?= $k ?>&amp;term=<?= $tid ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'sheets'): ?>
<div class="card">
  <form class="row rcpick" method="get"><input type="hidden" name="tab" value="sheets">
    <div class="fld"><label for="asTerm">Term</label><?= $termSel('asTerm') ?></div>
    <div class="fld"><label for="asCls">Class</label><select class="inp" id="asCls" name="class" data-autosubmit><option value="">All my classes</option><?= opt($classes, $cid) ?></select></div></form>
  <div class="tablewrap"><table class="t" data-filters="Status"><thead><tr><th>Class</th><th>Subject</th><th>Teacher</th><th class="n">Complete</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): ?><tr><td class="nowrap"><?= e($r['c']['name']) ?></td><td><?= e($r['s']['name']) ?></td><td class="nowrap"><?= $who($r['t']) ?></td><td class="n"><?= $r['pct'] ?>%</td>
    <td class="nowrap"><?= $r['sh'] ? pill($r['sh']['status']) : '<span class="badge">Not started</span>' ?></td>
    <td class="nowrap"><?php if ($r['sh']): ?><a class="btn sm" href="<?= url('app/assessments/' . $r['sh']['id']) ?>">Open</a><?php elseif ($r['mine'] && can('ass.enter') && $tid === $curTerm): ?><a class="btn sm pri" href="?term=<?= $tid ?>&amp;open=1&amp;class=<?= (int) $r['c']['id'] ?>&amp;subject=<?= (int) $r['s']['id'] ?>">Start sheet</a><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="6" class="empty">No mark sheets for your classes.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php elseif ($tab === 'broadsheet'): ?>
<div class="card">
  <form class="row rcpick noprint" method="get"><input type="hidden" name="tab" value="broadsheet">
    <div class="fld"><label for="bsT">Term</label><?= $termSel('bsT') ?></div>
    <div class="fld"><label for="bsC">Class</label><select class="inp" id="bsC" name="class" data-autosubmit><?= opt($classes, $cid) ?></select></div></form>
  <?php if ($R): $tname = ''; foreach ($terms as $x) if ((int) $x['id'] === $tid) $tname = $x['year_name'] . ' ' . $x['name']; ?>
  <div class="tbar one"><b class="rowttl"><?= e($R['cls']['name']) ?> broadsheet — <?= e($tname) ?></b></div><div data-tbar-here></div>
  <div class="tablewrap"><table class="t nonum" data-nosearch><thead><tr><th class="n">Pos</th><th>Pupil</th><?php foreach ($R['subs'] as $s): ?><th class="n"><?= e($s['code']) ?></th><?php endforeach; ?><th class="n">Total</th><th class="n">Avg</th></tr></thead><tbody>
  <?php foreach ($R['rows'] as $r): ?><tr><td class="n"><?= $r['position'] ? ordinal($r['position']) : '—' ?></td><td class="nowrap"><?= e($r['pupil']['last_name'] . ', ' . $r['pupil']['first_name']) ?></td>
    <?php foreach ($R['subs'] as $s): $x = $r['per'][$s['id']]; ?><td class="n"><?= $x['total'] === null ? '—' : $x['total'] . '<br><small>' . e($x['grade']['grade'] ?? '') . '</small>' ?></td><?php endforeach; ?>
    <td class="n"><?= $r['total'] ?></td><td class="n"><b><?= $r['avg'] ?? '—' ?></b></td></tr><?php endforeach; ?>
  <?php if (!$R['rows']): ?><tr><td colspan="<?= count($R['subs']) + 4 ?>" class="empty">No pupils on the roll.</td></tr><?php endif; ?>
  </tbody></table></div>
  <p><small>Totals are weighted per the configuration saved on each mark sheet. Unfinished sheets show “—”. <?= setting('show_position', '1') === '1' ? '' : 'Positions are suppressed on report cards by school policy.' ?></small></p>
  <?php else: ?><div class="empty">No class available.</div><?php endif; ?></div>

<?php elseif ($tab === 'analysis'): ?>
<div class="card"><form class="row" method="get"><input type="hidden" name="tab" value="analysis"><div class="fld"><label for="anT">Term</label><?= $termSel('anT') ?></div></form>
  <div style="margin-top:12px"><?php if ($nSheets): ?><div class="grid g2">
    <div class="card"><h3>Mean score by subject</h3><?= $bars($sub) ?></div>
    <div class="card"><h3>Mean score by class</h3><?= $bars($cls, '#1b4f8a') ?></div>
    <div class="card"><h3>JHS grade distribution (1 = highest)</h3><?= $bars(array_map(fn($g, $n) => ['label' => 'Grade ' . $g, 'value' => $n, 'color' => (int) $g <= 3 ? '#006B3F' : ((int) $g <= 6 ? '#d4a90a' : '#CE1126')], array_keys($grades), $grades)) ?></div>
    <div class="card"><h3>Girls vs boys (mean)</h3><?= $bars($sex, '', 100) ?><h3 style="margin-top:14px">Pass rate (≥50) by subject</h3><?= $bars(array_map(fn($x) => ['label' => $x['label'], 'value' => $x['pass'], 'text' => $x['pass'] . '%'], $sub), '', 100) ?></div>
  </div><p><small>Calculated from <?= $nSheets ?> mark sheets. Aggregated — no pupil-level comparisons are published.</small></p>
  <?php else: ?><div class="empty">No mark sheets for this term yet.</div><?php endif; ?></div></div>

<?php elseif ($tab === 'ecd'): ?>
<div class="card"><form class="row" method="get"><input type="hidden" name="tab" value="ecd">
    <div class="fld"><label for="ecT">Term</label><?= $termSel('ecT') ?></div>
    <div class="fld"><label for="ecC">Class</label><select class="inp" id="ecC" name="class" data-autosubmit><?= opt($ecdCls, $cid) ?></select></div></form>
  <div class="alert info" style="margin-top:10px">Creche and Nursery children are assessed with observation-based developmental ratings (<?= e(implode(' → ', $rts)) ?>), not marks or positions.</div>
  <?php if (!$cid): ?><div class="empty">No early years class assigned to you.</div><?php else: ?>
  <form method="post" action="?tab=ecd&amp;term=<?= $tid ?>&amp;class=<?= $cid ?>"><?= csrf_field() ?><input type="hidden" name="do" value="ecd"><input type="hidden" name="class" value="<?= $cid ?>">
  <div class="tw"><table class="t nonum notools"><tr><th>Child</th><?php foreach ($doms as $dm): ?><th style="white-space:normal;min-width:110px"><?= e($dm) ?></th><?php endforeach; ?><th>Observation</th><th>Status</th></tr>
  <?php foreach ($pupils as $p): $pid = (int) $p['id']; $rc = $cards[$pid] ?? null; $pub = ($rc['status'] ?? '') === 'Published'; $ed = $canEdit && !$pub; ?><tr><td class="nowrap"><?= e($p['first_name'] . ' ' . $p['last_name']) ?><br><small><?= e(age_text($p['dob'])) ?></small></td>
    <?php foreach ($doms as $dm): $v = $ratings[$pid][$dm] ?? ''; ?><td><?php if ($ed): ?><select class="inp" name="ecd[<?= $pid ?>][<?= e($dm) ?>]" aria-label="<?= e($dm) ?>"><option value="">—</option><?php foreach ($rts as $x): ?><option<?= $v === $x ? ' selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select><?php else: ?><?= e($v ?: '—') ?><?php endif; ?></td><?php endforeach; ?>
    <td><?php if ($ed): ?><textarea class="inp" name="obs[<?= $pid ?>]" style="min-height:40px" aria-label="Observation"><?= e((string) ($rc['teacher_comment'] ?? '')) ?></textarea><?php else: ?><?= e((string) ($rc['teacher_comment'] ?? '')) ?><?php endif; ?></td>
    <td><?= pill($rc['status'] ?? 'Draft') ?></td></tr><?php endforeach; ?>
  <?php if (!$pupils): ?><tr><td colspan="<?= count($doms) + 3 ?>" class="empty">No children on the roll.</td></tr><?php endif; ?>
  </table></div>
  <?php if ($canEdit && $pupils): ?><div class="row" style="margin-top:10px"><span class="sp"></span><button class="btn pri">Save records</button></div><?php endif; ?></form>
  <?php endif; ?></div>

<?php else: ?>
<div class="card"><h3>Examination seating plan</h3>
  <form method="get" class="noprint"><input type="hidden" name="tab" value="exams"><input type="hidden" name="go" value="1"><div class="fgrid">
    <div class="fld"><label>Classes sitting together</label><div class="row"><?php foreach ($pc as $c): ?><label style="font-weight:400"><input type="checkbox" name="c[]" value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $sel, true) ? ' checked' : '' ?>> <?= e($c['name']) ?></label> <?php endforeach; ?></div></div>
    <div class="fld"><label for="exR">Rooms (capacity each)</label><div class="row"><select class="inp" id="exR" name="r[]" multiple size="4" style="width:auto"><?php foreach ($rooms as $r): ?><option<?= in_array($r, $selRooms, true) ? ' selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select><input class="inp" type="number" name="cap" min="1" max="200" value="<?= $cap ?>" style="width:80px" aria-label="Capacity per room"></div></div>
    <div class="fld"><label for="exP">Paper</label><input class="inp" id="exP" name="paper" value="<?= e($paper) ?>"></div>
    <div class="fld"><label for="exD">Date</label><input class="inp" type="date" id="exD" name="date" value="<?= e($date) ?>"></div></div>
    <div class="row" style="margin-top:10px"><button class="btn pri">Generate seating plan</button></div></form>
  <?php if ($err): ?><div class="alert bad" style="margin-top:10px"><?= e($err) ?></div><?php endif; ?>
  <?php if ($plan): ?><div id="exOut" style="margin-top:14px"><h3><?= e($paper) ?> · <?= fdate($date) ?></h3>
    <?php foreach ($plan as $x): ?><div class="card" style="margin-bottom:10px"><h3><?= e($x['room']) ?> — <?= count($x['pupils']) ?> candidates · Invigilators: <?= $x['inv'] ? e(implode(', ', array_map(fn($t) => trim($t['title'] . ' ' . $t['first_name'] . ' ' . $t['last_name']), $x['inv']))) : 'assign manually' ?></h3>
      <table class="tt"><tr><th>Seat</th><th>Pupil</th><th>Class</th><th>Signature</th></tr><?php foreach ($x['pupils'] as $k => $p): ?><tr><td><?= $k + 1 ?></td><td style="text-align:left"><?= e($p['last_name'] . ', ' . $p['first_name']) ?> (<?= e($p['pupil_no']) ?>)</td><td><?= e($p['cname']) ?></td><td style="width:120px"></td></tr><?php endforeach; ?></table></div><?php endforeach; ?>
    <button type="button" class="btn noprint" data-print-node="exOut">🖨 Print seating plan</button></div><?php endif; ?>
</div>
<?php endif; ?>

<div class="page-h"><div><h1>Events & calendar</h1><p>School events, PTA meetings, excursions and term dates. Public events appear on the website calendar.</p></div>
<?php if (can('evt.edit')): ?><?= $ev ? '<a class="btn pri" href="' . url('app/events?new=1') . '">＋ New event</a>' : '<button type="button" class="btn pri" data-dlg="dlg-new">＋ New event</button>' ?><?php endif; ?></div>

<?php if (can('evt.edit')): ?>
<div class="dlg" id="dlg-new" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-new-t" <?= $edit ? 'data-open' : '' ?>><form class="box" method="post" action="<?= url('app/events' . ($ev ? '/' . $ev['id'] : '')) ?><?= csrf_field() ?><div class="mh"><b id="dlg-new-t"><?= $ev ? 'Edit event' : 'New event' ?></b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb">" style="margin-bottom:16px"><input type="hidden" name="do" value="save">
  
  <div class="grid g4">
    <div class="field" style="grid-column:span 2"><label class="req">Title</label><input name="title" required value="<?= e($ev['title'] ?? '') ?>"></div>
    <div class="field"><label>Type</label><select name="kind"><?= opt(['Event', 'PTA', 'Excursion', 'Sports', 'Cultural', 'Exam', 'Holiday', 'Meeting'], $ev['kind'] ?? 'Event') ?></select></div>
    <div class="field"><label>Audience</label><select name="audience"><?= opt(['Whole school', 'Parents', 'Staff', 'Pre-school', 'Primary', 'JHS', 'JHS 3'], $ev['audience'] ?? 'Whole school') ?></select></div>
    <div class="field"><label class="req">Start date</label><input type="date" name="start_date" required value="<?= e($ev['start_date'] ?? '') ?>"></div>
    <div class="field"><label>End date</label><input type="date" name="end_date" value="<?= e($ev['end_date'] ?? '') ?>"></div>
    <div class="field"><label>Time</label><input type="time" name="start_time" value="<?= e($ev['start_time'] ?? '') ?>"></div>
    <div class="field"><label>Venue</label><input name="venue" value="<?= e($ev['venue'] ?? '') ?>"></div>
    <div class="field"><label>Cost per pupil (GHS)</label><input name="cost" inputmode="decimal" value="<?= $ev && $ev['cost_p'] ? number_format($ev['cost_p'] / 100, 2, '.', '') : '' ?>"></div>
    <label class="check"><input type="checkbox" name="is_public" value="1" <?= ($ev['is_public'] ?? 1) ? 'checked' : '' ?>> Show on public website</label>
    <label class="check"><input type="checkbox" name="needs_consent" value="1" <?= !empty($ev['needs_consent']) ? 'checked' : '' ?>> Parents must give consent (portal)</label>
  </div>
  <div class="field"><label>Description</label><textarea name="description" rows="3"><?= e($ev['description'] ?? '') ?></textarea></div>
  <div class="row"><a class="btn" href="<?= url('app/events') ?>">Cancel</a></div></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Save event</button></div></form></div>
<?php if ($ev): ?><form method="post" action="<?= url('app/events/' . $ev['id']) ?>" data-confirm="Delete this event and its consents?" style="margin:-8px 0 16px"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="btn sm bad">Delete event</button></form><?php endif; ?>
<?php if ($ev && $ev['needs_consent']): ?><div class="card flush" style="margin-bottom:16px"><h2>Consents (<?= count($consents) ?>)</h2><div class="tablewrap"><table class="t"><thead><tr><th>Pupil</th><th>Class</th><th>Decision</th><th>By</th><th>When</th></tr></thead><tbody>
<?php foreach ($consents as $c): ?><tr><td><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td><td><?= e($c['class_name']) ?></td><td><?= pill($c['decision']) ?></td><td class="small"><?= e($c['by_name']) ?></td><td class="small"><?= fdt($c['at']) ?></td></tr><?php endforeach; ?>
<?php if (!$consents): ?><tr><td colspan="5" class="empty">No responses yet.</td></tr><?php endif; ?></tbody></table></div></div><?php endif; ?>
<?php endif; ?>

<nav class="tabs"><?php foreach (['calendar' => 'Calendar', 'all' => 'All events', 'houses' => 'Houses', 'clubs' => 'Clubs'] as $k => $l): ?><a href="<?= url('app/events?tab=' . $k) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'calendar'):
  $mt = strtotime($cal['first']);
  $prev = date('Y-m', strtotime('-1 month', $mt)); $next = date('Y-m', strtotime('+1 month', $mt));
  /* chips per day in the specification's order: holiday, term start / end, then up to two events */
  $hol = []; $trm = []; $evs = []; $n = 0;
  foreach ($cal['holidays'] as $d => $name) { $hol[$d][] = $name; $n++; }
  foreach ($cal['terms'] as $t) {
    $tn = $t['year_name'] . ' ' . $t['name'];
    if ($t['start_date'] >= $cal['first'] && $t['start_date'] <= $cal['last']) $trm[$t['start_date']][] = $tn . ' begins';
    if ($t['end_date'] >= $cal['first'] && $t['end_date'] <= $cal['last']) $trm[$t['end_date']][] = $tn . ' ends';
  }
  foreach ($cal['events'] as $e) {   // an event spanning days shows on each of its days within the month
    if ($e['kind'] === 'Holiday' && isset($hol[$e['start_date']])) continue;
    $d = max($e['start_date'], $cal['first']); $end = min($e['end_date'] ?: $e['start_date'], $cal['last']);
    for (; $d <= $end; $d = date('Y-m-d', strtotime("$d +1 day"))) $evs[$d][] = $e;
    $n++;
  }
  $schoolDay = function (string $d) use ($cal): bool {   // a weekday inside a term, outside its mid-term break, not a holiday
    if ((int) date('N', strtotime($d)) >= 6 || isset($cal['holidays'][$d])) return false;
    foreach ($cal['terms'] as $t) if ($d >= $t['start_date'] && $d <= $t['end_date'] && !($t['mid_break_from'] && $d >= $t['mid_break_from'] && $d <= ($t['mid_break_to'] ?: $t['mid_break_from']))) return true;
    return false;
  };
  $lead = (int) date('N', $mt) - 1; $days = (int) date('t', $mt); $today = today();
?>
<div class="card">
  <div class="tbar one"><span class="rowttl"><?= date('F Y', $mt) ?></span>
    <a class="btn sm" href="?tab=calendar&amp;m=<?= $prev ?>" aria-label="Previous month">‹</a><a class="btn sm" href="?tab=calendar&amp;m=<?= $next ?>" aria-label="Next month">›</a>
    <a class="btn sm" href="?tab=calendar">Today</a><span class="selnote"><?= $n ? $n . ' entr' . ($n === 1 ? 'y' : 'ies') : 'nothing scheduled' ?></span>
    <span class="sp"></span><span class="calleg"><i class="lg-hol"></i>holiday<i class="lg-ev"></i>event<i class="lg-trm"></i>term start / end<i class="lg-off"></i>non-school day</span>
    <button type="button" class="btn sm" data-print-card title="Print calendar">🖨 Print<span class="pnm"> calendar</span></button></div>
  <table class="cal"><thead><tr><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th><th>Sun</th></tr></thead><tbody><tr>
  <?php for ($i = 0; $i < $lead; $i++): ?><td class="pad"></td><?php endfor;
  for ($day = 1, $col = $lead; $day <= $days; $day++, $col++):
    $d = $cal['month'] . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
    if ($col && $col % 7 === 0) echo '</tr><tr>'; ?>
    <td class="<?= trim(($d === $today ? 'today ' : '') . ($schoolDay($d) ? '' : 'off')) ?>"><span class="cnum"><?= $day ?></span><?php
      foreach ($hol[$d] ?? [] as $x) echo '<span class="cev hol" title="' . e($x) . '">' . e($x) . '</span>';
      foreach ($trm[$d] ?? [] as $x) echo '<span class="cev trm" title="' . e($x) . '">' . e($x) . '</span>';
      foreach (array_slice($evs[$d] ?? [], 0, 2) as $x) {
        $tip = $x['title'] . ($x['start_time'] ? ' · ' . $x['start_time'] : '') . ($x['venue'] ? ' · ' . $x['venue'] : '');
        $inner = ($x['start_time'] ? '<i>' . e($x['start_time']) . '</i> ' : '') . e($x['title']);
        echo can('evt.edit') ? '<a class="cev ev" href="' . url('app/events/' . $x['id']) . '" title="' . e($tip) . '">' . $inner . '</a>' : '<span class="cev ev" title="' . e($tip) . '">' . $inner . '</span>';
      }
      if (count($evs[$d] ?? []) > 2) echo '<a class="cev more" href="' . url('app/events?tab=all&rq=custom&rf=' . $d . '&rt=' . $d) . '">+' . (count($evs[$d]) - 2) . ' more</a>';
    ?></td>
  <?php endfor;
  for (; $col % 7; $col++): ?><td class="pad"></td><?php endfor; ?>
  </tr></tbody></table>
</div>
<?php elseif ($tab === 'houses'):
  $byPts = $houses; usort($byPts, fn($a, $b) => $b['points'] <=> $a['points']);
  $maxPts = max(1, ...array_map(fn($h) => (int) $h['points'], $houses ?: [['points' => 1]])); ?>
<div class="grid g2">
  <div class="card"><h3>House standings</h3>
    <?php if (!$houses): ?><div class="empty">No houses set up.</div><?php else: ?><div>
    <?php foreach ($byPts as $h): ?><div style="display:grid;grid-template-columns:minmax(80px,120px) 1fr minmax(70px,max-content);gap:8px;align-items:center;margin:5px 0;font-size:12.5px"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= e($h['name']) ?>"><?= e($h['name']) ?></span><div style="background:var(--neu-bg);border-radius:6px;height:14px;overflow:hidden"><div style="height:100%;width:<?= max(0, min(100, round($h['points'] / $maxPts * 100, 1))) ?>%;background:<?= e($h['colour']) ?>;border-radius:6px"></div></div><b style="text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap"><?= number_format((int) $h['points']) ?></b></div>
    <?php endforeach; ?></div><?php endif; ?>
    <?php if (can('evt.edit') && $houses): ?><button type="button" class="btn sm" data-dlg="dlg-pts" style="margin-top:10px">＋ Award points</button><?php endif; ?>
  </div>
  <div class="card"><h3>Membership</h3><table class="t hmem nonum notools"><tbody>
    <?php foreach ($houses as $h): ?><tr><td><a href="?tab=houses&amp;house=<?= (int) $h['id'] ?>" title="See the pupils in <?= e($h['name']) ?>" style="color:inherit;text-decoration:none;display:block"><i style="display:inline-block;width:12px;height:12px;border-radius:3px;background:<?= e($h['colour']) ?>"></i> <?= e($h['name']) ?></a></td><td class="n"><?= (int) $h['members'] ?> pupils</td><td class="n cv">›</td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php if (can('evt.edit') && $houses):
  ob_start(); ?>
  <div class="field"><label class="req" for="hp-h">House</label><select id="hp-h" name="house" required><option value="">Choose…</option><?php foreach ($houses as $h): ?><option value="<?= (int) $h['id'] ?>"><?= e($h['name']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label class="req" for="hp-p">Points (negative to deduct)</label><input id="hp-p" name="points" type="number" min="-100" max="100" step="1" required></div>
  <div class="field"><label class="req" for="hp-r">Reason</label><input id="hp-r" name="reason" maxlength="200" required placeholder="e.g. Cleanest dormitory inspection"></div>
  <input type="hidden" name="do" value="points">
<?php echo edit_dialog('dlg-pts', 'Award house points', ob_get_clean(), url('app/events'), 'Save points', 'slim'); endif; ?>
<?php if ($house):
  $girls = count(array_filter($roll, fn($p) => $p['sex'] === 'F'));
  $pts = 0; foreach ($houses as $h) if ((int) $h['id'] === (int) $house['id']) $pts = (int) $h['points'];
  $groups = []; foreach ($roll as $p) $groups[$p['class_name']][] = $p; ?>
<div class="dlg" id="dlg-house" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-house-t" data-open data-strip="house"><div class="box clubbox"><div class="mh"><b id="dlg-house-t"><?= e($house['name']) ?></b><button type="button" class="btn sm dlgx" data-dlg-close aria-label="Close">✕</button></div>
  <div class="mb"><div class="clubw">
    <div class="actkv"><span>House</span><b><i class="hdot" style="background:<?= e($house['colour']) ?>"></i> <?= e($house['name']) ?></b>
      <span>Points</span><b><?= number_format($pts) ?></b>
      <span>Members</span><b><?= count($roll) ?> pupils · <?= $girls ?> girls, <?= count($roll) - $girls ?> boys</b></div>
    <?php if ($roll): ?><div class="hroll"><?php foreach ($groups as $cn => $ps): ?><div class="hgrp"><div class="onsep"><?= e($cn) ?> · <?= count($ps) ?></div>
      <div class="memgrid"><?php foreach ($ps as $p): ?><a class="memchip" href="<?= url('app/pupils/' . $p['id']) ?>" title="Open <?= e($p['first_name'] . ' ' . $p['last_name']) ?>" style="color:inherit;text-decoration:none"><?= pav($p['first_name'] . ' ' . $p['last_name'], $p['sex'], 'p' . $p['id'], '') ?><span><b><?= e($p['first_name'] . ' ' . $p['last_name']) ?></b><small><?= e($p['pupil_no']) ?></small></span></a><?php endforeach; ?></div></div><?php endforeach; ?></div>
    <?php else: ?><div class="empty">No pupils in this house yet.</div><?php endif; ?>
    <?php if ($housePts): ?><div class="onsep">Recent points</div><ul class="plain small"><?php foreach ($housePts as $x): ?><li><b style="color:<?= $x['points'] < 0 ? 'var(--bad)' : 'var(--ok)' ?>"><?= $x['points'] > 0 ? '+' : '' ?><?= (int) $x['points'] ?></b> · <?= e($x['reason']) ?> <span class="muted">— <?= fdate($x['awarded_at']) ?><?= $x['by_name'] ? ', ' . e($x['by_name']) : '' ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  </div></div>
  <div class="mf"><button type="button" class="btn" data-dlg-close>Close</button><button type="button" class="btn" data-print-dlg>🖨 Print list</button></div></div></div>
<?php endif; ?>
<?php elseif ($tab === 'clubs'):
  $places = array_sum(array_map(fn($c) => (int) $c['members'], $clubs)); ?>
<div class="card">
  <div class="tbar one"><span class="rowttl">🎭 Clubs</span><span class="selnote"><?= count($clubs) ?> clubs · <?= $places ?> places</span>
    <input class="inp search" id="clQ" type="search" placeholder="Search clubs…" aria-label="Search clubs" data-filter="#clG .clubcard">
    <span class="sp"></span><button type="button" class="btn sm" data-print-card title="Print clubs">🖨 Print<span class="pnm"> clubs</span></button><?php if (can('rep.export')): ?><a class="btn sm" href="?tab=clubs&amp;export=clubs">⬇ CSV</a><?php endif; ?></div>
  <div class="clubgrid" id="clG">
  <?php foreach ($clubs as $c): $pn = $c['first_name'] ? trim(($c['title'] ? $c['title'] . ' ' : '') . $c['first_name'] . ' ' . $c['last_name']) : ''; ?>
    <a class="clubcard" href="?tab=clubs&amp;club=<?= (int) $c['id'] ?>" title="<?= e($c['name']) ?> — see members" style="text-decoration:none">
      <span class="clubh"><b><?= e($c['name']) ?></b><span class="clubn"><?= (int) $c['members'] ?></span></span>
      <span class="clubp"><?= $pn ? pav($c['first_name'] . ' ' . $c['last_name'], $c['sex'], 's' . $c['patron_id'], '') : '' ?><em><?= e($pn ?: 'No patron') ?></em></span>
      <span class="clubm"><?= e($c['meets'] ?: 'Not scheduled') ?></span></a>
  <?php endforeach; if (!$clubs): ?><div class="empty">No clubs set up yet.</div><?php endif; ?>
  </div>
  <div class="empty" id="clNone" hidden>No club matches that search.</div>
</div>
<?php if ($club): $pn = $club['first_name'] ? trim(($club['title'] ? $club['title'] . ' ' : '') . $club['first_name'] . ' ' . $club['last_name']) : ''; ?>
<div class="dlg" id="dlg-club" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-club-t" data-open data-strip="club"><div class="box clubbox"><div class="mh"><b id="dlg-club-t"><?= e($club['name']) ?></b><button type="button" class="btn sm dlgx" data-dlg-close aria-label="Close">✕</button></div>
  <div class="mb"><div class="clubw">
    <div class="actkv"><span>Patron</span><b><?php if ($pn): ?><span class="idcell one"><?= pav($club['first_name'] . ' ' . $club['last_name'], $club['sex'], 's' . $club['patron_id']) ?><span class="idtx"><b><?= e($pn) ?></b></span></span><?php else: ?>—<?php endif; ?></b>
      <span>Meets</span><b><?= e($club['meets'] ?: 'Not scheduled') ?></b>
      <span>Members</span><b><?= count($roll) ?> active pupil<?= count($roll) === 1 ? '' : 's' ?></b></div>
    <div class="memgrid"><?php foreach ($roll as $p): ?><a class="memchip" href="<?= url('app/pupils/' . $p['id']) ?>" style="color:inherit;text-decoration:none"><?= pav($p['first_name'] . ' ' . $p['last_name'], $p['sex'], 'p' . $p['id'], '') ?><span><b><?= e($p['first_name'] . ' ' . $p['last_name']) ?></b><small><?= e($p['class_name']) ?></small></span></a><?php endforeach; ?>
      <?php if (!$roll): ?><div class="empty">No members yet.</div><?php endif; ?></div>
  </div></div>
  <div class="mf"><button type="button" class="btn" data-dlg-close>Close</button><button type="button" class="btn" data-print-dlg>🖨 Print list</button></div></div></div>
<?php endif; ?>
<?php else: ?>
<div class="grid g2">
<div class="card flush"><h2>Upcoming</h2><div class="tablewrap"><table class="t"><tbody>
<?php foreach ($upcoming as $e): ?><tr><td class="nowrap"><b><?= fdate($e['start_date'], 'D j M') ?></b><?= $e['end_date'] && $e['end_date'] !== $e['start_date'] ? '<br><span class="small">to ' . fdate($e['end_date'], 'j M') . '</span>' : '' ?></td>
<td><?= can('evt.edit') ? '<a href="' . url('app/events/' . $e['id']) . '">' . e($e['title']) . '</a>' : e($e['title']) ?><br><span class="small muted"><?= e($e['kind']) ?> · <?= e($e['audience']) ?><?= $e['venue'] ? ' · ' . e($e['venue']) : '' ?><?= $e['start_time'] ? ' · ' . e($e['start_time']) : '' ?></span></td>
<td class="small nowrap"><?= $e['is_public'] ? '🌐 public' : '🔒 internal' ?><?= $e['needs_consent'] ? '<br>✓ ' . (int) $e['yes'] . ' · ✕ ' . (int) $e['no'] : '' ?></td></tr><?php endforeach; ?>
<?php if (!$upcoming): ?><tr><td class="empty">Nothing scheduled.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="stack">
<div class="card flush"><h2>Term dates</h2><table class="t"><tbody><?php foreach ($terms as $t): ?><tr><td><?= e($t['year_name'] . ' ' . $t['name']) ?></td><td class="small"><?= fdate($t['start_date']) ?> – <?= fdate($t['end_date']) ?><?= $t['mid_break_from'] ? '<br>Mid-term: ' . fdate($t['mid_break_from'], 'j M') . ' – ' . fdate($t['mid_break_to'], 'j M') : '' ?></td><td><?= pill($t['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="card flush"><h2>Public holidays</h2><table class="t"><tbody><?php foreach ($holidays as $h): ?><tr><td class="nowrap"><?= fdate($h['hdate'], 'D j M Y') ?></td><td><?= e($h['name']) ?></td></tr><?php endforeach; ?><?php if (!$holidays): ?><tr><td class="empty">None upcoming.</td></tr><?php endif; ?></tbody></table></div>
<?php if ($past): ?><details class="card"><summary><b>Past events (<?= count($past) ?>)</b></summary><ul class="plain"><?php foreach ($past as $e): ?><li><?= fdate($e['start_date']) ?> — <?= e($e['title']) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
</div></div>
<?php endif; ?>

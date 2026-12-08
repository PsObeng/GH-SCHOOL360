<?php
/* Timetable — the specification's Pages.timetable: conflict alert, stat cylinders (layout), then Class
   timetable (click a cell to edit) | Teacher timetable | Substitutions | Period configuration, with the
   page's Print button at the end of the tab strip. The grid is days × periods, breaks shaded. */
$periods = periods();
$grid = function (array $entries, bool $byTeacher, bool $edit, int $cid = 0) use ($periods, $busy, $subsAhead) {
    $at = []; foreach ($entries as $e) $at[$e['day'] . '|' . $e['period']][] = $e;
    $h = '<table class="tt"><thead><tr><th>Day</th>';
    foreach ($periods as $p) $h .= '<th>' . e($p['label']) . '<br><small>' . e($p['start'] . '–' . $p['end']) . '</small></th>';
    $h .= '</tr></thead><tbody>';
    foreach (DAYS as $di => $dn) {
        $h .= '<tr><th>' . $dn . '</th>';
        foreach ($periods as $p) {
            if ($p['type'] !== 'lesson') { $h .= '<td class="brk">' . e($p['label']) . '</td>'; continue; }
            $es = $at[$di . '|' . $p['code']] ?? [];
            $conf = false; $sub = false;
            foreach ($es as $x) { if ($x['teacher_id'] && count($busy[$x['teacher_id']][$di . '|' . $p['code']] ?? []) > 1) $conf = true; if (!empty($subsAhead[(int) $x['id']])) $sub = true; }
            $in = implode('<hr style="margin:2px 0;border:0;border-top:1px dashed var(--line)">', array_map(fn($x) => '<span class="subj">' . e($x['code']) . '</span><small>' . e($byTeacher ? $x['class_name'] : (string) $x['t_last']) . '</small>', $es));
            $h .= '<td' . ($conf ? ' class="conf"' : '') . ($edit ? ' data-dlg="dlg-tt-' . $di . $p['code'] . '" style="cursor:pointer" title="' . DAYS[$di] . ' ' . e($p['code']) . ' — click to edit"' : '') . '>' . $in . ($sub ? '<br><span class="badge b-warn">sub</span>' : '') . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table>';
};
$sname = fn($t, $f, $l) => trim($t . ' ' . $f . ' ' . $l);
?>
<div class="page-h"><div><h1>Timetable</h1><p>Class, teacher and substitution timetables with conflict detection</p></div></div>
<?= $conflicts ? '<div class="alert bad">' . $conflicts . ' timetable conflict(s) detected — highlighted in red.</div>' : '<div class="alert info">No teacher or class double-bookings detected.</div>' ?>
<nav class="tabs"><?php foreach ($tabs as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?><span class="sp"></span><button type="button" class="btn sm wine" data-print-node="ttBody" title="Print timetable">🖨 Print<span class="pnm"> timetable</span></button></nav>
<div id="ttBody">
<?php if ($tab === 'class'): $edit = can('tt.edit') && $cls; ?>
<div class="card"><form class="row ctl noprint ttrow" method="get"><input type="hidden" name="tab" value="class"><b class="rowttl"><?= $cls ? e($cls['name']) . ' — ' . e((string) (current_term()['name'] ?? '')) : 'Class timetable' ?></b>
  <select class="inp" name="class" aria-label="Class" data-autosubmit><?= opt($classes, $cid) ?></select><?php if ($edit): ?><small style="color:var(--muted)">Click a cell to edit</small><?php endif; ?></form>
  <div style="overflow-x:auto"><?= $cls ? $grid($entries, false, (bool) $edit, $cid) : '<div class="empty">No class available</div>' ?></div></div>
<?php if ($edit) { $at = []; foreach ($entries as $x) $at[$x['day'] . '|' . $x['period']] = $x;
    $busyName = fn($sid, $di, $pc, $mine) => count(array_diff($busy[$sid][$di . '|' . $pc] ?? [], $mine ? [(int) $mine] : [])) > 0;
    foreach (DAYS as $di => $dn) foreach ($periods as $p) { if ($p['type'] !== 'lesson') continue; $cur = $at[$di . '|' . $p['code']] ?? null;
        $to = '<option value="">—</option>'; foreach ($teachers as $t) $to .= '<option value="' . (int) $t['id'] . '"' . ((int) ($cur['teacher_id'] ?? $cls['teacher_id']) === (int) $t['id'] ? ' selected' : '') . '>' . e($t['name']) . ($busyName($t['id'], $di, $p['code'], $cur['id'] ?? null) ? ' (busy)' : '') . '</option>';
        echo edit_dialog('dlg-tt-' . $di . $p['code'], $cls['name'] . ' · ' . $dn . ' · ' . $p['code'],
            '<input type="hidden" name="do" value="cell"><input type="hidden" name="class_id" value="' . $cid . '"><input type="hidden" name="day" value="' . $di . '"><input type="hidden" name="period" value="' . e($p['code']) . '">'
            . '<div class="field"><label for="ts' . $di . $p['code'] . '">Subject</label><select id="ts' . $di . $p['code'] . '" name="subject_id">' . opt($subjects, $cur['subject_id'] ?? '', 'id', 'name', '— Free period —') . '</select></div>'
            . '<div class="field"><label for="tt' . $di . $p['code'] . '">Teacher</label><select id="tt' . $di . $p['code'] . '" name="teacher_id">' . $to . '</select></div>'
            . '<div class="field"><label for="tr' . $di . $p['code'] . '">Room</label><input id="tr' . $di . $p['code'] . '" name="room" maxlength="20" value="' . e((string) ($cur['room'] ?? $cls['room'])) . '"></div>',
            url('app/timetable?tab=class&class=' . $cid), 'Save', 'slim'); } } ?>

<?php elseif ($tab === 'teacher'): $me = null; foreach ($tchs as $t) if ((int) $t['id'] === $sid) $me = $t; ?>
<div class="card"><form class="row ctl noprint ttrow" method="get"><input type="hidden" name="tab" value="teacher"><b class="rowttl"><?= $me ? e($sname($me['title'], $me['first_name'], $me['last_name'])) . ' — ' . count($entries) . ' periods/week' : 'Teacher timetable' ?></b>
  <select class="inp" name="staff" aria-label="Teacher" data-autosubmit><?php foreach ($tchs as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) $t['id'] === $sid ? ' selected' : '' ?>><?= e($sname($t['title'], $t['first_name'], $t['last_name'])) ?></option><?php endforeach; ?></select></form>
  <div style="overflow-x:auto"><?= $sid ? $grid($entries, true, false) : '<div class="empty">No teachers</div>' ?></div></div>

<?php elseif ($tab === 'subs'): ?>
<div class="card"><form class="row" method="get"><input type="hidden" name="tab" value="subs">
  <div class="fld"><label for="sbT">Absent teacher</label><select class="inp" id="sbT" name="absent" data-autosubmit><?php foreach ($tchs as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) $t['id'] === $tid ? ' selected' : '' ?>><?= e($sname($t['title'], $t['first_name'], $t['last_name'])) ?></option><?php endforeach; ?></select></div>
  <div class="fld"><label for="sbD">Date</label><input type="date" class="inp" id="sbD" name="date" value="<?= e($date) ?>" min="<?= today() ?>" data-autosubmit></div></form>
  <div style="margin-top:12px"><?php if ($lessons): ?><table class="t notools nonum"><tr><th>Period</th><th>Class</th><th>Subject</th><th>Cover teacher (free at that time)</th></tr>
  <?php foreach ($lessons as $l): $ex = $assigned[(int) $l['id']] ?? null; ?><tr><td><?= e($l['period']) ?></td><td><?= e($l['class_name']) ?></td><td><?= e($l['subject']) ?></td>
    <td><?php if ($ex): ?><span class="badge b-ok"><?= e($ex['cover']) ?></span><?php else: ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="sub"><input type="hidden" name="tt_id" value="<?= (int) $l['id'] ?>"><input type="hidden" name="absent" value="<?= $tid ?>"><input type="hidden" name="date" value="<?= e($date) ?>">
      <select class="inp" name="cover" style="width:auto" aria-label="Cover teacher for <?= e($l['period']) ?>" data-autosubmit><option value="">— choose —</option><?php foreach ($free[$l['id']] as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($sname($s['title'], $s['first_name'], $s['last_name'])) ?></option><?php endforeach; ?></select></form><?php endif; ?></td></tr><?php endforeach; ?></table>
  <?php else: ?><div class="empty"><?= $dn >= 6 ? 'Weekend.' : 'No lessons for this teacher on ' . e(DAYS[$dn] ?? '') . '.' ?></div><?php endif; ?></div></div>
<div class="card" style="margin-top:14px"><h3>Upcoming substitutions</h3>
  <div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Date</th><th>Lesson</th><th>Absent</th><th>Cover</th></tr></thead><tbody>
  <?php foreach ($upcoming as $s): ?><tr><td class="nowrap"><?= fdate($s['sdate']) ?></td><td><?= e($s['class_name'] . ' · ' . $s['period'] . ' · ' . $s['subject']) ?></td>
    <td class="nowrap"><span class="who"><?= pav($s['a_first'] . ' ' . $s['a_last'], $s['a_sex'], 's' . $s['absent_id']) ?><span><b><?= e($sname($s['a_title'], $s['a_first'], $s['a_last'])) ?></b></span></span></td>
    <td class="nowrap"><span class="who"><?= pav($s['v_first'] . ' ' . $s['v_last'], $s['v_sex'], 's' . $s['cover_id']) ?><span><b><?= e($sname($s['v_title'], $s['v_first'], $s['v_last'])) ?></b></span></span></td></tr><?php endforeach; ?>
  <?php if (!$upcoming): ?><tr><td colspan="4" class="empty">No upcoming substitutions.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php else: ?>
<div class="card"><table class="t notools nonum"><tr><th>Code</th><th>Label</th><th>Start</th><th>End</th><th>Type</th></tr>
<?php foreach ($periods as $p): ?><tr><td><?= e($p['code']) ?></td><td><?= e($p['label']) ?></td><td><?= e($p['start']) ?></td><td><?= e($p['end']) ?></td><td><?= $p['type'] === 'break' ? '<span class="badge">Break / assembly</span>' : 'Lesson' ?></td></tr><?php endforeach; ?>
</table><p><small>School days: <?= e(implode(', ', DAYS)) ?>. Late arrival after <?= e(school('late_after', '07:45')) ?>.</small></p></div>
<?php endif; ?>
</div>

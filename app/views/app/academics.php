<?php
/* Academic structure & curriculum — the specification's Pages.academics: page head with the tab's own
   tool, the stat cylinders (inserted by the layout), then Classes & streams | Subjects by class |
   Curriculum topics | Grading & assessment policy | Teaching workload. */
$cfg = can('aca.config');
$tool = $cfg ? (['classes' => ['dlg-class', '＋ Add class / stream'], 'subjects' => ['dlg-subject', '＋ Add subject'], 'topics' => ['dlg-topic', '＋ Add topic / learning outcome']][$tab] ?? null) : null;
$who = fn($r) => '<span class="who">' . pav($r['first_name'] . ' ' . $r['last_name'], $r['sex'], 's' . ($r['teacher_id'] ?? $r['id'])) . '<span><b>' . e(trim($r['title'] . ' ' . $r['first_name'] . ' ' . $r['last_name'])) . '</b></span></span>';
$lvTaught = array_values(array_filter($levels, fn($l) => !in_array($l['stage'], ['Creche', 'Nursery'], true)));
?>
<div class="page-h"><div><h1>Academic structure &amp; curriculum</h1><p>Stages, classes, streams, subjects, curriculum topics and grading — all configurable and versioned</p></div>
<div class="row"><?php if ($tool): ?><button type="button" class="btn pri" data-dlg="<?= $tool[0] ?>"><?= e($tool[1]) ?></button><?php endif; ?></div></div>
<nav class="tabs"><?php foreach (['classes' => 'Classes & streams', 'subjects' => 'Subjects by class', 'topics' => 'Curriculum topics', 'grading' => 'Grading & assessment policy', 'workload' => 'Teaching workload'] as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'classes'): ?>
<div class="card">
  <div class="tablewrap"><table class="t" data-filters="Stage"><thead><tr><th>Class</th><th>Stage</th><th>Code</th><th>Class teacher</th><th>Room</th><th class="n">Enrolled</th><th class="n">Girls / Boys</th><th class="n">Subjects</th></tr></thead><tbody>
<?php foreach ($classes as $c): ?><tr data-id="<?= (int) $c['id'] ?>"<?= $cfg ? ' data-dlg="dlg-c' . (int) $c['id'] . '" style="cursor:pointer"' : '' ?>>
  <td class="nowrap"><b><?= e($c['name']) ?></b><?= $c['active'] ? '' : ' <span class="badge">closed</span>' ?></td><td><?= e($c['stage']) ?></td><td><?= e($c['level_code']) ?></td>
  <td class="nowrap"><?= $c['teacher_id'] && $c['first_name'] !== null ? $who($c) : '<span class="badge b-warn">not assigned</span>' ?></td><td><?= e((string) $c['room']) ?></td>
  <td class="n nowrap"><?= (int) $c['size'] ?> / <?= (int) $c['capacity'] ?><?= $c['size'] >= $c['capacity'] ? ' <span class="badge b-bad">full</span>' : '' ?></td>
  <td class="n nowrap"><?= (int) $c['girls'] ?> / <?= (int) $c['size'] - (int) $c['girls'] ?></td>
  <td class="n nowrap"><?= in_array($c['stage'], ['Creche', 'Nursery'], true) ? 'Dev. domains' : (int) $c['subs'] ?></td></tr>
<?php endforeach; ?>
<?php if (!$classes): ?><tr><td colspan="8" class="empty">No classes yet.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php if ($cfg) {
    $f = function (?array $c) use ($levels, $teachers) {
        $v = $c ?? ['level_id' => '', 'stream' => '', 'name' => '', 'room' => '', 'capacity' => 35, 'teacher_id' => '', 'active' => 1];
        $k = $c ? $c['id'] : 'n';
        return '<input type="hidden" name="do" value="class"><div class="grid g2">'
            . '<div class="field"><label class="req" for="cL' . $k . '">Level</label><select id="cL' . $k . '" name="level_id" required' . ($c ? ' disabled' : '') . '><option value="">— choose —</option>' . opt($levels, $v['level_id']) . '</select></div>'
            . '<div class="field"><label class="req" for="cS' . $k . '">Stream</label><input id="cS' . $k . '" name="stream" required maxlength="4" placeholder="A, B, Gold…" value="' . e($v['stream']) . '"' . ($c ? ' disabled' : '') . '></div>'
            . '<div class="field"><label class="req" for="cN' . $k . '">Display name</label><input id="cN' . $k . '" name="name" required maxlength="40" placeholder="e.g. JHS 1 B" value="' . e($v['name']) . '"></div>'
            . '<div class="field"><label for="cR' . $k . '">Room</label><input id="cR' . $k . '" name="room" maxlength="20" value="' . e((string) $v['room']) . '"></div>'
            . '<div class="field"><label class="req" for="cC' . $k . '">Capacity</label><input id="cC' . $k . '" type="number" name="capacity" min="1" max="80" required value="' . (int) $v['capacity'] . '"></div>'
            . '<div class="field"><label for="cT' . $k . '">Class teacher</label><select id="cT' . $k . '" name="teacher_id">' . opt($teachers, $v['teacher_id'], 'id', 'name', '—') . '</select></div></div>'
            . ($c ? '<label class="check"><input type="checkbox" name="active" value="1"' . ($c['active'] ? ' checked' : '') . '> Active (open for enrolment)</label>' : '');
    };
    echo edit_dialog('dlg-class', 'Add class / stream', $f(null), url('app/academics?tab=classes'), 'Save');
    foreach ($classes as $c) echo edit_dialog('dlg-c' . $c['id'], 'Edit ' . $c['name'], $f($c), url('app/academics/' . $c['id'] . '?tab=classes'), 'Save');
} ?>

<?php elseif ($tab === 'subjects'): ?>
<div class="alert info">Subject catalogue is school-configured and structured after the NaCCA Standards-Based Curriculum. Confirm against current NaCCA/GES guidance before official use. Creche and Nursery use developmental learning domains instead of subjects.</div>
<div class="card"><div class="tw"><table class="t nonum"><thead><tr><th>Subject</th><th>Code</th><th>Type</th><?php foreach ($lvTaught as $l): ?><th title="<?= e($l['name']) ?>" style="text-align:center"><?= e($l['code']) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($subjects as $s): $ids = array_map('intval', array_filter(explode(',', (string) $s['lvids']))); ?><tr<?= $cfg ? ' data-dlg="dlg-s' . (int) $s['id'] . '" style="cursor:pointer"' : '' ?>><td><b><?= e($s['name']) ?></b><?= $s['active'] ? '' : ' <span class="badge">inactive</span>' ?></td><td><?= e($s['code']) ?></td><td><?= $s['is_core'] ? 'Core' : 'Elective' ?><?= $s['examinable'] ? '' : ' · not graded' ?></td>
<?php foreach ($lvTaught as $l): ?><td style="text-align:center"><?= in_array((int) $l['id'], $ids, true) ? '●' : '' ?></td><?php endforeach; ?></tr>
<?php endforeach; ?></tbody></table></div>
<p><small>KG = K1–K2 · B1–B6 = Primary 1–6 · B7–B9 = JHS 1–3 · Curriculum version: <?= e((string) setting('curriculum_version', 'NaCCA SBC (school copy v1)')) ?></small></p>
<h3 style="margin-top:14px">Early-years developmental domains (Creche &amp; Nursery)</h3><ul class="list pills inline"><?php foreach ($ecd[0] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><small>Ratings: <?= e(implode(' → ', $ecd[1])) ?></small></div>
<?php if ($cfg) {
    $f = function (?array $s) use ($lvTaught) {
        $v = $s ?? ['id' => 0, 'name' => '', 'code' => '', 'is_core' => 1, 'examinable' => 1, 'active' => 1, 'lvids' => ''];
        $ids = array_map('intval', array_filter(explode(',', (string) $v['lvids']))); $k = $s ? $s['id'] : 'n';
        $ck = fn($n, $on, $l) => '<label class="check"><input type="checkbox" name="' . $n . '" value="1"' . ($on ? ' checked' : '') . '> ' . $l . '</label>';
        $lv = ''; foreach ($lvTaught as $l) $lv .= '<label class="check small"><input type="checkbox" name="levels[]" value="' . (int) $l['id'] . '"' . (in_array((int) $l['id'], $ids, true) ? ' checked' : '') . '> ' . e($l['name']) . '</label>';
        return '<input type="hidden" name="do" value="subject"><input type="hidden" name="subject_id" value="' . (int) $v['id'] . '"><div class="grid g2">'
            . '<div class="field"><label class="req" for="sN' . $k . '">Subject name</label><input id="sN' . $k . '" name="name" required maxlength="80" value="' . e($v['name']) . '"></div>'
            . '<div class="field"><label class="req" for="sC' . $k . '">Code</label><input id="sC' . $k . '" name="code" required maxlength="8" value="' . e($v['code']) . '"></div></div>'
            . $ck('is_core', $v['is_core'], 'Core (compulsory)') . $ck('examinable', $v['examinable'], 'Graded — appears on report card with marks') . $ck('active', $v['active'], 'Active')
            . '<div class="field"><label>Taught in</label><div class="grid g3">' . $lv . '</div></div>';
    };
    echo edit_dialog('dlg-subject', 'Add subject', $f(null), url('app/academics?tab=subjects'), 'Save');
    foreach ($subjects as $s) echo edit_dialog('dlg-s' . $s['id'], 'Edit subject', $f($s), url('app/academics?tab=subjects'), 'Save');
} ?>

<?php elseif ($tab === 'topics'): ?>
<div class="card">
  <form class="row rcpick" method="get"><input type="hidden" name="tab" value="topics">
    <select class="inp" name="lv" aria-label="Class level" data-autosubmit><?php foreach ($tlevels as $l): ?><option value="<?= (int) $l['id'] ?>"<?= (int) $l['id'] === $lv ? ' selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?></select>
    <select class="inp" name="sb" aria-label="Subject" data-autosubmit><?php foreach ($subs as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) $s['id'] === $sb ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></form>
  <div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Term</th><th>Strand / topic</th><th>Indicator code</th><th>Learning outcome</th><th class="n">Lesson plans</th></tr></thead><tbody>
<?php foreach ($list as $t): ?><tr><td class="nowrap"><?= e($t['term']) ?></td><td><b><?= e($t['strand']) ?></b><br><?= e($t['topic']) ?></td><td class="nowrap"><?= e((string) $t['indicator']) ?></td><td><?= e((string) $t['outcome']) ?></td><td class="n"><?= (int) $t['plans'] ?></td></tr>
<?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="5" class="empty">No topics recorded yet for this subject and level. Add the school’s scheme of learning here.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php if ($cfg && $sb) echo edit_dialog('dlg-topic', 'Add curriculum topic',
    '<input type="hidden" name="do" value="topic"><input type="hidden" name="level_id" value="' . $lv . '"><input type="hidden" name="subject_id" value="' . $sb . '">'
    . '<div class="grid g2"><div class="field"><label class="req" for="tpT">Term</label><select id="tpT" name="term" required>' . opt(['Term 1', 'Term 2', 'Term 3'], 'Term 1') . '</select></div>'
    . '<div class="field"><label class="req" for="tpS">Strand</label><input id="tpS" name="strand" required maxlength="120"></div>'
    . '<div class="field"><label class="req" for="tpP">Sub-strand / topic</label><input id="tpP" name="topic" required maxlength="160"></div>'
    . '<div class="field"><label for="tpI">Indicator code</label><input id="tpI" name="indicator" maxlength="30" placeholder="e.g. B4.1.2.1"></div></div>'
    . '<div class="field"><label for="tpO">Learning outcome</label><textarea id="tpO" name="outcome" rows="3"></textarea></div>',
    url('app/academics?tab=topics'), 'Save'); ?>

<?php elseif ($tab === 'grading'): $sp = setting('show_position', '1') === '1'; ?>
<div class="alert warn">School-approved weighting. Validate against current GES/NaCCA guidance before relying on it for official reporting. These scales are <b>school-configured</b> and are not presented as official GES, NaCCA or WAEC standards.</div>
<div class="grid g2"><div class="card"><h3>Assessment components<span class="sp"></span><?php if ($cfg): ?><button type="button" class="btn sm" data-dlg="dlg-comp">Edit</button><?php endif; ?></h3>
  <table class="t notools"><tr><th>Component</th><th class="n">Entered out of</th><th class="n">Weight</th></tr>
  <tr><td><b>Class Score (SBA)</b><br><small>Class tests, exercises, homework, project</small></td><td class="n"><?= (float) setting('ca_max', 50) ?></td><td class="n"><?= (float) setting('ca_weight', 50) ?>%</td></tr>
  <tr><td><b>End-of-Term Exam</b><br><small>Written examination</small></td><td class="n"><?= (float) setting('ex_max', 100) ?></td><td class="n"><?= (float) setting('ex_weight', 50) ?>%</td></tr></table>
  <p><small>Weights are snapshotted onto each mark sheet when created, so changes never rewrite historical results.</small></p>
  <h3>Promotion policy<span class="sp"></span><?php if ($cfg): ?><button type="button" class="btn sm" data-dlg="dlg-prom">Edit</button><?php endif; ?></h3>
  <dl class="kv"><dt>Minimum yearly average</dt><dd><?= (float) setting('promo_min_average', 40) ?>%</dd><dt>Minimum attendance</dt><dd><?= (float) setting('promo_min_attendance', 70) ?>%</dd><dt>Conditional band</dt><dd><?= (float) setting('promo_conditional_band', 8) ?> points below minimum</dd><dt>Class position on reports</dt><dd><?= $sp ? 'Shown' : 'Suppressed' ?></dd></dl></div>
  <div><?php foreach ($scales as $k => $g): ?><div class="card" style="margin-bottom:12px"><h3><?= e($g['name']) ?> <small class="badge">v<?= e($g['ver']) ?></small><span class="sp"></span><?php if ($cfg): ?><button type="button" class="btn sm" data-dlg="dlg-gs-<?= $k ?>">Edit</button><?php endif; ?></h3>
    <p><small>Applies to: <?= e($g['applies']) ?></small></p><table class="t notools"><tr><th>Range</th><th>Grade</th><th>Descriptor</th></tr>
    <?php foreach ($g['bands'] as $b): ?><tr><td><?= (float) $b['min_score'] ?> – <?= (int) floor((float) $b['max_score']) ?></td><td><b><?= e($b['grade']) ?></b></td><td><?= e($b['remark']) ?></td></tr><?php endforeach; ?></table></div><?php endforeach; ?></div></div>
<?php if ($cfg) {
    $num = fn($n, $l, $v, $min, $max) => '<div class="field"><label class="req" for="g' . $n . '">' . $l . '</label><input id="g' . $n . '" type="number" name="' . $n . '" min="' . $min . '"' . ($max !== null ? ' max="' . $max . '"' : '') . ' required value="' . (float) $v . '"></div>';
    echo edit_dialog('dlg-comp', 'Assessment components', '<input type="hidden" name="do" value="comp"><div class="grid g2">'
        . $num('ca_max', 'Class Score (SBA) — out of', setting('ca_max', 50), 1, null) . $num('ca_weight', 'Class Score (SBA) — weight %', setting('ca_weight', 50), 0, 100)
        . $num('ex_max', 'End-of-Term Exam — out of', setting('ex_max', 100), 1, null) . $num('ex_weight', 'End-of-Term Exam — weight %', setting('ex_weight', 50), 0, 100) . '</div><small>Weights must add up to 100%.</small>',
        url('app/academics?tab=grading'), 'Save', 'slim');
    echo edit_dialog('dlg-prom', 'Promotion policy', '<input type="hidden" name="do" value="prom"><div class="grid g2">'
        . $num('min_average', 'Minimum average %', setting('promo_min_average', 40), 0, 100) . $num('min_attendance', 'Minimum attendance %', setting('promo_min_attendance', 70), 0, 100)
        . $num('band', 'Conditional band (points)', setting('promo_conditional_band', 8), 0, 30) . '</div>'
        . '<label class="check"><input type="checkbox" name="show_position" value="1"' . ($sp ? ' checked' : '') . '> Show class positions on report cards</label>',
        url('app/academics?tab=grading'), 'Save', 'slim');
    foreach ($scales as $k => $g) echo edit_dialog('dlg-gs-' . $k, 'Edit ' . $g['name'], '<input type="hidden" name="do" value="scale"><input type="hidden" name="scale" value="' . $k . '">'
        . '<p><small>Editing creates a new version. Existing mark sheets keep a reference to this scale; for full historical fidelity, published reports store their grade at publication.</small></p>'
        . '<textarea class="inp" name="bands" aria-label="Grade bands" style="min-height:220px;font-family:monospace">' . e(implode("\n", array_map(fn($b) => (float) $b['min_score'] . ',' . (int) floor((float) $b['max_score']) . ',' . $b['grade'] . ',' . $b['remark'], $g['bands']))) . '</textarea><small>One band per line: min,max,grade,descriptor</small>',
        url('app/academics?tab=grading'), 'Save new version');
} ?>

<?php else: $top = array_slice($list, 0, 15); $m = $top ? max(1, ...array_map(fn($r) => (int) $r['periods'], $top)) : 1; ?>
<div class="grid g2"><div class="card"><h3>Periods per week</h3>
  <?php if ($top): ?><div><?php foreach ($top as $r): $p = (int) $r['periods']; ?><div style="display:grid;grid-template-columns:minmax(80px,120px) 1fr minmax(70px,max-content);gap:8px;align-items:center;margin:5px 0;font-size:12.5px"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= e($r['first_name'] . ' ' . $r['last_name']) ?>"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></span><div style="background:var(--neu-bg);border-radius:6px;height:14px;overflow:hidden"><div style="height:100%;width:<?= min(100, round($p / $m * 100, 1)) ?>%;background:<?= $p > 30 ? '#CE1126' : '#006B3F' ?>;border-radius:6px"></div></div><b style="text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap"><?= $p ?></b></div><?php endforeach; ?></div>
  <?php else: ?><div class="empty">No data</div><?php endif; ?><small>Red = above 30 periods/week</small></div>
<div class="card"><div class="tablewrap"><table class="t" data-nosearch><thead><tr><th>Teacher</th><th class="n">Periods</th><th class="n">Classes</th><th class="n">Subjects</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td class="nowrap"><a class="who" href="<?= url('app/staff/' . $r['id']) ?>"><?= pav($r['first_name'] . ' ' . $r['last_name'], $r['sex'], 's' . $r['id']) ?><span><b><?= e(trim($r['title'] . ' ' . $r['first_name'] . ' ' . $r['last_name'])) ?></b><small><?= e($r['job_title']) ?></small></span></a></td><td class="n"><?= (int) $r['periods'] ?></td><td class="n"><?= (int) $r['classes'] ?></td><td class="n"><?= (int) $r['subjects'] ?></td></tr>
<?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="4" class="empty">No teaching staff.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php endif; ?>

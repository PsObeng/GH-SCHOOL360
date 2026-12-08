<?php $i = array_search($s['status'], Results::STEPS, true); $next = Results::STEPS[$i + 1] ?? null; ?>
<div class="page-h"><div><p class="small"><a href="<?= url('app/assessments?class=' . $s['class_id'] . '&term=' . $s['term_id']) ?>">← Assessments</a></p><h1><?= e($s['class_name']) ?> — <?= e($s['subject']) ?></h1><p><?= e(term_name((int) $s['term_id'])) ?> · Class score /<?= (float) $s['ca_max'] ?> (<?= (float) $s['ca_weight'] ?>%) + Exam /<?= (float) $s['ex_max'] ?> (<?= (float) $s['ex_weight'] ?>%)</p></div><?= pill($s['status']) ?></div>
<ol class="steps"><?php foreach (Results::STEPS as $k => $st): ?><li class="<?= $k < $i ? 'done' : ($k === $i ? 'now' : '') ?>"><?= e($st) ?></li><?php endforeach; ?></ol>
<form method="post"><?= csrf_field() ?>
<div class="card flush"><div class="tablewrap"><table class="t" data-marksheet data-ca-max="<?= (float) $s['ca_max'] ?>" data-ca-w="<?= (float) $s['ca_weight'] ?>" data-ex-max="<?= (float) $s['ex_max'] ?>" data-ex-w="<?= (float) $s['ex_weight'] ?>">
<thead><tr><th>#</th><th>Pupil</th><th class="num">Class score</th><th class="num">Exam</th><th class="num">Total</th><th>Grade</th></tr></thead><tbody>
<?php $tot = []; foreach ($roster as $n => $p): $m = $marks[(int) $p['id']] ?? null; $t = Results::total($s, $m); if ($t !== null) $tot[] = $t; $g = grade_for($t, $s['stage']); ?>
<tr><td><?= $n + 1 ?></td><td><?= e($p['last_name'] . ', ' . $p['first_name']) ?></td>
<?php if ($canEnter):
  $draft = $draft ?? null; $pid = (int) $p['id'];
  $caV = $draft ? (string) ($draft['ca'][$pid] ?? '') : (($m['ca'] ?? null) !== null ? (string) (float) $m['ca'] : '');
  $exV = $draft ? (string) ($draft['ex'][$pid] ?? '') : (($m['ex'] ?? null) !== null ? (string) (float) $m['ex'] : '');
  $caBad = $caV !== '' && (!is_numeric($caV) || $caV < 0 || $caV > $s['ca_max']);
  $exBad = $exV !== '' && (!is_numeric($exV) || $exV < 0 || $exV > $s['ex_max']); ?>
  <td class="num"><input type="number" step="0.5" min="0" max="<?= (float) $s['ca_max'] ?>" name="ca[<?= $p['id'] ?>]" value="<?= e($caV) ?>"<?= $caBad ? ' aria-invalid="true"' : '' ?> data-ca aria-label="Class score for <?= e($p['first_name']) ?>"></td>
  <td class="num"><input type="number" step="0.5" min="0" max="<?= (float) $s['ex_max'] ?>" name="ex[<?= $p['id'] ?>]" value="<?= e($exV) ?>"<?= $exBad ? ' aria-invalid="true"' : '' ?> data-ex aria-label="Exam score for <?= e($p['first_name']) ?>"></td>
<?php else: ?><td class="num"><?= ($m['ca'] ?? null) !== null ? (float) $m['ca'] : '—' ?></td><td class="num"><?= ($m['ex'] ?? null) !== null ? (float) $m['ex'] : '—' ?></td><?php endif; ?>
<td class="num"><b data-total><?= $t ?? '—' ?></b></td><td><?= e($g['grade']) ?> <span class="small muted"><?= e($g['remark']) ?></span></td></tr>
<?php endforeach; ?></tbody>
<?php if ($tot): ?><tfoot><tr><td colspan="4">Class average · highest · lowest</td><td class="num"><?= round(array_sum($tot) / count($tot), 1) ?></td><td><?= max($tot) ?> · <?= min($tot) ?></td></tr></tfoot><?php endif; ?>
</table></div></div>
<?php if ($canEnter): ?><p class="row"><button class="btn" name="do" value="save">💾 Save draft</button><button class="btn pri" name="do" value="submit" formnovalidate data-keep>Save &amp; submit for review</button><span class="small muted">You can save as often as you like; submitting checks that every pupil has both scores.</span></p><?php endif; ?>
</form>

<div class="grid g2" style="margin-top:16px">
  <div class="card"><h3>Workflow</h3>
    <?php if ($next && $s['status'] !== 'Draft' && can(Results::STEP_PERM[$next] ?? 'ass.approve')): ?>
    <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="do" value="advance"><input type="hidden" name="to" value="<?= e($next) ?>"><input name="note" placeholder="Note (optional)" style="flex:1"><button class="btn green">Move to <?= e($next) ?></button></form>
    <?php endif; ?>
    <?php if (!in_array($s['status'], ['Draft', 'Published', 'Locked'], true) && can_any(['ass.review', 'ass.approve'])): ?>
    <form method="post" class="row" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="do" value="advance"><input type="hidden" name="to" value="Draft"><input name="note" placeholder="Why return it? (required)" required style="flex:1"><button class="btn bad">Return to teacher</button></form>
    <?php endif; ?>
    <ul class="timeline" style="margin-top:14px"><?php foreach ($hist as $h): ?><li><b><?= e($h['status']) ?></b> <span class="small muted"><?= fdt($h['at']) ?> · <?= e($h['by_name']) ?></span><?= $h['note'] ? '<br><span class="small">' . e($h['note']) . '</span>' : '' ?></li><?php endforeach; ?></ul>
  </div>
  <div class="card"><h3>Amendments to published results</h3>
    <?php if (in_array($s['status'], ['Published', 'Locked'], true) && can('ass.amend')): ?>
    <form method="post" class="grid g2"><?= csrf_field() ?><input type="hidden" name="do" value="amend">
      <div class="field"><label>Pupil</label><select name="pupil_id"><?php foreach ($roster as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['last_name'] . ', ' . $p['first_name']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Component</label><select name="comp"><option value="CA">Class score</option><option value="EX">Exam</option></select></div>
      <div class="field"><label>New value</label><input type="number" step="0.5" name="value" required></div>
      <div class="field"><label>Reason (required)</label><input name="reason" required minlength="5"></div>
      <div><button class="btn">Record amendment</button></div></form>
    <?php endif; ?>
    <?php foreach ($amends as $a): ?><p class="small" style="margin:6px 0;border-bottom:1px solid var(--line);padding-bottom:6px"><b><?= e($a['first_name'] . ' ' . $a['last_name']) ?></b> <?= $a['comp'] ?>: <?= $a['from_val'] !== null ? (float) $a['from_val'] : '—' ?> → <b><?= (float) $a['to_val'] ?></b> — <?= e($a['reason']) ?> <span class="muted">(<?= e($a['by_name']) ?>, <?= fdt($a['at']) ?>)</span></p><?php endforeach; ?>
    <?php if (!$amends): ?><p class="muted small">None. Published results can only change here, with a reason that is kept in the audit trail.</p><?php endif; ?>
  </div>
</div>

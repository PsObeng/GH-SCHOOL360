<div class="page-h"><div><h1>End-of-year promotion</h1><p><?= e($cls['name'] ?? '') ?> → <?= $cls && $cls['is_final'] ? 'completes basic school (BECE)' : e($next['name'] ?? '—') ?> · Rules: average ≥ <?= (float) school('promo_min_average') ?>% and attendance ≥ <?= (float) school('promo_min_attendance') ?>% to promote; within <?= (float) school('promo_conditional_band') ?> points → conditional.</p></div>
<form class="filters" method="get" style="margin:0">
  <div class="field"><label for="py">Year</label><select id="py" name="year" data-autosubmit><?= opt($years, $yid) ?></select></div>
  <div class="field"><label for="pc">Class</label><select id="pc" name="class" data-autosubmit><?= opt($classes, $cid) ?></select></div>
</form></div>
<ol class="steps"><?php foreach (Results::PROMO_STEPS as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ol>
<?php if (!$nextYear): ?><div class="alert alert-info">Create the next academic year in Settings before the final “Applied” step (pupils are placed into next year’s classes).</div><?php endif; ?>
<?php if (can('pro.recommend')): ?><form method="post" class="row" style="margin-bottom:14px"><?= csrf_field() ?><input type="hidden" name="do" value="calculate"><button class="btn pri">Calculate recommendations</button><span class="small muted">Uses each term’s average and the year’s attendance. Pupils already calculated are skipped.</span></form><?php endif; ?>
<?php if ($list): ?>
<div class="row" style="margin-bottom:10px"><span class="small muted">Move the whole class one step:</span>
<?php foreach (['Teacher Recommended' => 'pro.recommend', 'Reviewed' => 'ass.review', 'Approved' => 'pro.decide', 'Applied' => 'pro.decide'] as $to => $perm): if (!can($perm)) continue; ?><form method="post" class="inline-form" data-confirm="Move every eligible pupil in this class to <?= e($to) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="bulk"><input type="hidden" name="to" value="<?= e($to) ?>"><button class="btn sm">→ <?= e($to) ?></button></form><?php endforeach; ?></div>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Pupil</th><th class="num">Year avg</th><th class="num">Attendance</th><th>System</th><th>Teacher</th><th>Decision</th><th>Status</th><th>Next step</th></tr></thead><tbody>
<?php foreach ($list as $r): $i = array_search($r['status'], Results::PROMO_STEPS, true); $nx = Results::PROMO_STEPS[$i + 1] ?? null; ?>
<tr><td><?= e($r['last_name'] . ', ' . $r['first_name']) ?></td><td class="num"><?= $r['average'] ?? '—' ?></td><td class="num"><?= $r['attendance'] !== null ? $r['attendance'] . '%' : '—' ?></td><td><?= pill($r['system_rec']) ?></td><td><?= $r['teacher_rec'] ? pill($r['teacher_rec']) : '—' ?></td><td><?= $r['decision'] ? pill($r['decision']) : '—' ?></td><td><?= pill($r['status']) ?></td>
<td><?php if ($nx): ?><form method="post" action="<?= url('app/promotion/' . $r['id'] . '?class=' . $cid . '&year=' . $yid) ?>" class="row" style="gap:4px"><?= csrf_field() ?><input type="hidden" name="do" value="step"><input type="hidden" name="to" value="<?= e($nx) ?>">
  <?php if (in_array($nx, ['Teacher Recommended', 'Approved'], true)): ?><select name="value" style="width:auto"><?= opt(Results::DECISIONS, $r['decision'] ?: ($r['teacher_rec'] ?: $r['system_rec'])) ?></select><?php endif; ?>
  <button class="btn sm"><?= e($nx) ?></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php else: ?><p class="empty card">No recommendations yet for this class and year.</p><?php endif; ?>

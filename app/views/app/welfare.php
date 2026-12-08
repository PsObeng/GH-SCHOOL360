<div class="page-h"><div><h1>Welfare & safeguarding</h1><p>Concerns about a child’s wellbeing. Safeguarding cases are visible only to the safeguarding lead, the reporter and the assigned officer.</p></div>
<button type="button" class="btn pri" data-dlg="dlg-new">＋ Report a concern</button></div>

<?php if (true): ?>
<div class="dlg" id="dlg-new" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-new-t" <?= $showNew ? 'data-open' : '' ?>><form class="box" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-new-t">Report a concern</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="report">
  
  <div class="alert alert-warn">If a child is in immediate danger, tell the headteacher or safeguarding lead in person now. Record facts — what you saw or heard, in the child’s words — not opinions. Do not promise the child secrecy.</div>
  <div class="grid g2">
    <div class="field"><label class="req">Pupil</label><?= pupil_select('pupil_id', $pid ?: '', 'wp') ?></div>
    <div class="field"><label class="req">Type</label><select name="type"><?= opt(['Welfare', 'Safeguarding', 'Discipline'], 'Welfare') ?></select></div>
    <div class="field"><label class="req">Category</label><select name="category"><?= opt(Welfare::CATEGORIES, $category) ?></select></div>
    <div class="field"><label class="req">Date it happened / was noticed</label><input type="date" name="occurred_on" value="<?= today() ?>" max="<?= today() ?>" required></div>
    <div class="field"><label>Initial risk</label><select name="risk"><?= opt(['Low', 'Medium', 'High'], 'Low') ?></select></div>
  </div>
  <div class="field"><label class="req">What happened</label><textarea name="concern" rows="5" required></textarea></div>
  <div class="row"><a class="btn" href="<?= url('app/welfare') ?>">Cancel</a></div></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Submit concern</button></div></form></div>
<?php endif; ?>

<form class="filters" method="get"><div class="field"><label for="ws">Show</label><select id="ws" name="status" data-autosubmit><?= opt(array_merge(['open' => 'Open cases', 'all' => 'All cases'], array_combine(Welfare::STEPS, Welfare::STEPS)), $st) ?></select></div></form>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Ref</th><th>Pupil</th><th>Type</th><th>Category</th><th>Date</th><th>Risk</th><th>Status</th></tr></thead><tbody>
<?php foreach ($list as $c): ?><tr><td class="mono"><?= can_any(['wel.view', 'saf.manage']) || (int) $c['reported_by'] === (int) current_user()['id'] || (int) $c['assigned_to'] === (int) current_user()['id'] ? '<a href="' . url('app/welfare/' . $c['id']) . '">' . e($c['ref']) . '</a>' : e($c['ref']) ?></td><td><?= e($c['first_name'] . ' ' . $c['last_name']) ?><br><span class="small muted"><?= e($c['class_name']) ?></span></td><td><?= $c['type'] === 'Safeguarding' ? '<span class="pill pill-bad">🛡 Safeguarding</span>' : e($c['type']) ?></td><td class="small"><?= e($c['category']) ?></td><td class="nowrap"><?= fdate($c['occurred_on']) ?></td><td><?= pill($c['risk']) ?></td><td><?= pill($c['status']) ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="7" class="empty">No cases to show.</td></tr><?php endif; ?></tbody></table></div></div>

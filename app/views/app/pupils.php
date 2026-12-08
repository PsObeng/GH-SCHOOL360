<div class="page-h"><div><h1>Pupils</h1><p><?= number_format($pg['total']) ?> <?= e(strtolower($st)) ?> pupil(s)<?= class_scope() !== null ? ' in your classes' : '' ?>.</p></div>
  <div class="row">
    <?php if (can('rep.export')): ?><a class="btn" href="?<?= e(http_build_query(array_merge($_GET, ['export' => 1]))) ?>">⬇ Export CSV</a><?php endif; ?>
    <?php if (can('pup.all')): ?><a class="btn" href="<?= url('app/idcards' . ($cls ? '?class=' . $cls : '')) ?>">🪪 ID cards</a><?php endif; ?>
    <?php if (can('pup.edit')): ?><button type="button" class="btn pri" data-dlg="dlg-new">＋ Add existing pupil</button><?php endif; ?>
  </div></div>

<?php if (can('pup.edit')): ?>
<div class="dlg" id="dlg-new" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-new-t" <?= $showNew ? 'data-open' : '' ?>><form class="box wide" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-new-t">Add an existing pupil</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="quickadd">
  <p class="small muted">For pupils already in the school when you start using GH-SCHOOL360. New children should come through <a href="<?= url('app/admissions') ?>">Admissions</a>.</p>
  <div class="grid g4">
    <div class="field"><label class="req">First name</label><input name="first_name" required></div><div class="field"><label>Other names</label><input name="other_names"></div>
    <div class="field"><label class="req">Surname</label><input name="last_name" required></div><div class="field"><label class="req">Date of birth</label><input type="date" name="dob" required></div>
    <div class="field"><label class="req">Sex</label><select name="sex"><?= opt(['M' => 'Male', 'F' => 'Female'], 'M') ?></select></div><div class="field"><label class="req">Class</label><select name="class_id"><?= opt($classes, '') ?></select></div>
    <div class="field"><label>Admitted on</label><input type="date" name="admitted_on"></div><div class="field"><label>Guardian title</label><select name="g_title"><?= opt(['Mr.', 'Mrs.', 'Ms.', 'Dr.', 'Alhaji', 'Hajia'], 'Mr.') ?></select></div>
    <div class="field"><label class="req">Guardian first name</label><input name="g_first_name" required></div><div class="field"><label class="req">Guardian surname</label><input name="g_last_name" required></div>
    <div class="field"><label class="req">Guardian phone</label><input name="g_phone" type="tel" required></div><div class="field"><label>Relationship</label><select name="g_relation"><?= opt(['Father', 'Mother', 'Guardian'], 'Father') ?></select></div>
  </div></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Add pupil</button></div></form></div>
<?php endif; ?>

<form class="filters" method="get">
  <div class="field"><label for="fq">Search</label><input id="fq" type="search" name="q" value="<?= e($q) ?>" placeholder="Name or pupil ID"></div>
  <div class="field"><label for="fc">Class</label><select id="fc" name="class" data-autosubmit><?= opt($classes, $cls, 'id', 'name', 'All classes') ?></select></div>
  <div class="field"><label for="fs">Status</label><select id="fs" name="status" data-autosubmit><?= opt(['Active', 'Completed', 'Transferred', 'Withdrawn', 'Suspended'], $st) ?></select></div>
  <button class="btn">Filter</button>
</form>
<div class="card flush"><div class="tablewrap"><table class="t">
  <thead><tr><th>Pupil</th><th>ID</th><th>Class</th><th>Age</th><th>House</th><th>Primary guardian</th><?php if (can('fin.view')): ?><th class="num">Balance</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($list as $p): $g = primary_guardian((int) $p['id']); ?>
    <tr><td><a class="who" href="<?= url('app/pupils/' . $p['id']) ?>"><?= pav($p['first_name'] . ' ' . $p['last_name'], $p['sex'], 'p' . $p['id']) ?><span><b><?= e($p['first_name'] . ' ' . $p['last_name']) ?></b><small><?= $p['sex'] === 'F' ? 'Girl' : 'Boy' ?></small></span></a></td>
      <td class="mono"><?= e($p['pupil_no']) ?></td><td><?= e($p['class_name']) ?></td><td><?= e(age_text($p['dob'])) ?></td><td class="small"><?= e($p['house']) ?></td>
      <td><?= $g ? e($g['title'] . ' ' . $g['last_name']) . '<br><span class="small muted">' . e(phone_fmt($g['phone'])) . '</span>' : '—' ?></td>
      <?php if (can('fin.view')): $b = Finance::balance((int) $p['id']); ?><td class="num"><?= $b > 0 ? '<b style="color:var(--bad)">' . ghs($b) . '</b>' : ($b < 0 ? '<span style="color:var(--ok)">CR ' . ghs(-$b) . '</span>' : '<span class="muted">0.00</span>') ?></td><?php endif; ?></tr>
  <?php endforeach; if (!$list): ?><tr><td colspan="7" class="empty">No pupils match.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?= pager($pg) ?>

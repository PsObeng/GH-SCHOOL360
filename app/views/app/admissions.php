<div class="page-h"><div><h1>Admissions</h1><p>Online and office applications, from submission to enrolment.</p></div>
<?php if (can('adm.edit')): ?><button type="button" class="btn pri" data-dlg="dlg-new">＋ New application</button><?php endif; ?></div>

<?php if (can('adm.edit')): ?>
<div class="dlg" id="dlg-new" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-new-t" <?= $showNew ? 'data-open' : '' ?>><form class="box wide" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-new-t">New application (office)</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="create">
  
  <div class="grid g4">
    <div class="field"><label class="req">First name</label><input name="first_name" required></div>
    <div class="field"><label>Other names</label><input name="other_names"></div>
    <div class="field"><label class="req">Surname</label><input name="last_name" required></div>
    <div class="field"><label class="req">Date of birth</label><input type="date" name="dob" max="<?= today() ?>" required></div>
    <div class="field"><label class="req">Sex</label><select name="sex" required><?= opt(['M' => 'Male', 'F' => 'Female'], '', 'id', 'name', 'Choose…') ?></select></div>
    <div class="field"><label class="req">Class applying for</label><select name="level_id" required><?= opt($levels, '', 'id', 'name', 'Choose…') ?></select></div>
    <div class="field"><label>Previous school</label><input name="prev_school"></div>
    <div class="field"><label>Allergies / medical</label><input name="allergies"></div>
    <div class="field"><label>Guardian title</label><select name="g_title"><?= opt(['Mr.', 'Mrs.', 'Ms.', 'Dr.', 'Rev.', 'Alhaji', 'Hajia', 'Nana'], 'Mr.') ?></select></div>
    <div class="field"><label class="req">Guardian first name</label><input name="g_first_name" required></div>
    <div class="field"><label class="req">Guardian surname</label><input name="g_last_name" required></div>
    <div class="field"><label class="req">Guardian phone</label><input name="g_phone" type="tel" required placeholder="024 123 4567"></div>
    <div class="field"><label>Relationship</label><select name="g_relation"><?= opt(['Father', 'Mother', 'Guardian', 'Grandparent', 'Uncle', 'Aunt'], 'Father') ?></select></div>
    <div class="field"><label>Guardian email</label><input name="g_email" type="email"></div>
    <div class="field" style="grid-column:span 2"><label>Address</label><input name="address"></div>
  </div>
  <fieldset><legend>Documents received</legend><div class="grid g3"><?php foreach (array_unique(array_merge(...array_values(Admissions::DOCS))) as $d): ?><label class="check"><input type="checkbox" name="docs[]" value="<?= e($d) ?>"> <?= e($d) ?></label><?php endforeach; ?></div></fieldset>
  <label class="check"><input type="checkbox" name="consent" value="1" checked> Guardian consented to data processing (Act 843)</label>
  <p> <a class="btn" href="<?= url('app/admissions') ?>">Cancel</a></p></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Create application</button></div></form></div>
<?php endif; ?>

<nav class="tabs" aria-label="Filter">
  <?php foreach (['open' => 'Open', 'Submitted' => 'Submitted', 'Under Review' => 'Under review', 'Interview Scheduled' => 'Interview', 'Offer Sent' => 'Offer sent', 'Offer Accepted' => 'Accepted', 'Waitlisted' => 'Waitlisted', 'Enrolled' => 'Enrolled', 'all' => 'All'] as $k => $l): ?>
    <a href="?status=<?= urlencode($k) ?>"<?= $st === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?><?= isset($counts[$k]) ? ' (' . $counts[$k] . ')' : '' ?></a>
  <?php endforeach; ?>
</nav>
<div class="card flush"><div class="tablewrap"><table class="t">
  <thead><tr><th>Ref</th><th>Child</th><th>Age</th><th>For</th><th>Guardian</th><th>Source</th><th>Docs</th><th>Status</th><th>Received</th></tr></thead>
  <tbody>
  <?php foreach ($list as $a): $miss = Admissions::missingDocs($a); ?>
    <tr><td><a href="<?= url('app/admissions/' . $a['id']) ?>"><b><?= e($a['ref']) ?></b></a></td><td><?= e($a['first_name'] . ' ' . $a['last_name']) ?></td><td><?= e(age_text($a['dob'])) ?></td><td><?= e($a['level_name']) ?></td>
      <td><?= e($a['g_first_name'] . ' ' . $a['g_last_name']) ?><br><span class="small muted"><?= e(phone_fmt($a['g_phone'])) ?></span></td><td><?= e($a['source']) ?></td>
      <td><?= $miss ? '<span class="pill pill-warn">! ' . count($miss) . ' missing</span>' : '<span class="pill pill-ok">✓ complete</span>' ?></td><td><?= pill($a['status']) ?></td><td class="small"><?= fdate($a['created_at']) ?></td></tr>
  <?php endforeach; if (!$list): ?><tr><td colspan="9" class="empty">No applications.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php $ed = can('staff.edit'); $dis = $ed ? '' : ' disabled'; $seeSalary = can('fin.approve') || current_user()['role'] === 'super'; ?>
<?= $s ? profile_head(['back' => 'app/staff', 'backLabel' => 'Staff & HR', 'initials' => initials($s['first_name'] . ' ' . $s['last_name']), 'pav' => avatar_uri($s['first_name'] . ' ' . $s['last_name'], $s['sex'], 's' . $s['id']), 'female' => $s['sex'] === 'F',
    'title' => staff_name($s), 'badges' => pill($s['status']), 'idpill' => implode(' · ', array_filter([$s['staff_no'], $s['job_title'], $s['dept'], $s['employment']])),
    'actions' => (can('staff.view') ? '<a class="btn" href="' . url('print/staffcards?staff=' . $s['id']) . '">🪪 ID card</a>' : '') . ($s['phone'] ? '<a class="btn" href="tel:' . e($s['phone']) . '">☎ ' . e(phone_fmt($s['phone'])) . '</a>' : '')])
  : '<p class="noprint backlink"><a href="' . url('app/staff') . '">← Staff & HR</a></p><div class="page-h"><div><h1>New staff member</h1><p>Onboard a teacher or member of support staff.</p></div></div>' ?>
<?php ob_start(); ?>
  <div class="grid g3">
    <div class="field"><label>Title</label><select name="title"<?= $dis ?>><?= opt(['Mr.', 'Mrs.', 'Ms.', 'Miss', 'Dr.', 'Rev.', 'Alhaji', 'Hajia'], $s['title'] ?? 'Mr.') ?></select></div>
    <div class="field"><label class="req">First name</label><input name="first_name" required value="<?= e($s['first_name'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label class="req">Surname</label><input name="last_name" required value="<?= e($s['last_name'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label class="req">Sex</label><select name="sex"<?= $dis ?>><?= opt(['M' => 'Male', 'F' => 'Female'], $s['sex'] ?? 'M') ?></select></div>
    <div class="field"><label>Date of birth</label><input type="date" name="dob" value="<?= e($s['dob'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>Phone</label><input type="tel" name="phone" value="<?= e($s['phone'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($s['email'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label class="req">Job title</label><input name="job_title" required value="<?= e($s['job_title'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>Department</label><input name="dept" value="<?= e($s['dept'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>Qualification</label><input name="qualification" value="<?= e($s['qualification'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>Employment</label><select name="employment"<?= $dis ?>><?= opt(['Permanent', 'Contract', 'Part-time', 'Volunteer', 'Owner'], $s['employment'] ?? 'Permanent') ?></select></div>
    <div class="field"><label>Hired on</label><input type="date" name="hired_on" value="<?= e($s['hired_on'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>NTC licence no.</label><input name="ntc_licence" value="<?= e($s['ntc_licence'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>Licence expiry</label><input type="date" name="licence_expiry" value="<?= e($s['licence_expiry'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>SSNIT no.</label><input name="ssnit_no" value="<?= e($s['ssnit_no'] ?? '') ?>"<?= $dis ?>></div>
    <div class="field"><label>Status</label><select name="status"<?= $dis ?>><?= opt(['Active', 'On Leave', 'Left'], $s['status'] ?? 'Active') ?></select></div>
    <?php if ($seeSalary): ?><div class="field"><label>Monthly salary (GHS)</label><input name="salary" inputmode="decimal" value="<?= $s ? number_format($s['salary_p'] / 100, 2, '.', '') : '' ?>"<?= $dis ?>></div><?php endif; ?>
    <div class="field" style="grid-column:1/-1"><label>Address</label><input name="address" value="<?= e($s['address'] ?? '') ?>"<?= $dis ?>></div>
  </div>
<?php $fields = ob_get_clean(); ?>
<div class="grid g2">
<?php if (!$s): ?>
<form class="card stack" method="post" action="<?= url('app/staff') ?>"><?= csrf_field() ?><input type="hidden" name="do" value="save">
<?= $fields ?>
  <?php if ($ed): ?><button class="btn pri">Save</button><?php endif; ?>
</form>
<?php else: $lexp = $s['licence_expiry'] ?? null; ?>
<div class="card"><div class="cardh"><h2>Staff details</h2><?= $ed ? edit_btn('dlg-staff') : '' ?></div>
  <?= kv_list(['Name' => e(staff_name($s)), 'Sex' => $s['sex'] === 'F' ? 'Female' : 'Male', 'Date of birth' => $s['dob'] ? fdate($s['dob']) : '', 'Status' => pill($s['status']),
    'Phone' => $s['phone'] ? e(phone_fmt($s['phone'])) : '', 'Email' => e($s['email']), 'Job title' => e($s['job_title']), 'Department' => e($s['dept']),
    'Qualification' => e($s['qualification']), 'Employment' => e($s['employment']), 'Hired on' => $s['hired_on'] ? fdate($s['hired_on']) : '', 'SSNIT no.' => $s['ssnit_no'] ? '<span class="mono">' . e($s['ssnit_no']) . '</span>' : '',
    'NTC licence' => $s['ntc_licence'] ? '<span class="mono">' . e($s['ntc_licence']) . '</span>' : '', 'Licence expiry' => $lexp ? fdate($lexp) . (strtotime($lexp) < time() ? ' ' . pill('Expired') : '') : '']
    + ($seeSalary ? ['Monthly salary' => ghs($s['salary_p'])] : []) + ['*Address' => e($s['address'])]) ?>
</div>
<?= $ed ? edit_dialog('dlg-staff', 'Edit staff details — ' . staff_name($s), '<input type="hidden" name="do" value="save">' . $fields, url('app/staff/' . $s['id'])) : '' ?>
<?php endif; ?>
<?php if ($s): ?><div class="stack">
  <div class="card"><h3>Teaching</h3><p>Class teacher: <b><?= $classes ? e(implode(', ', array_column($classes, 'name'))) : '—' ?></b></p>
    <?php if ($subjects): ?><ul class="plain small"><?php foreach ($subjects as $x): ?><li><?= e($x['name']) ?> — <?= e($x['class_name']) ?></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">No timetabled lessons.</p><?php endif; ?>
    <p><a class="btn sm" href="<?= url('app/timetable?view=teacher&staff=' . $s['id']) ?>">Timetable</a></p></div>
  <div class="card"><h3>Login</h3><?= $user ? '<p><span class="mono">' . e($user['username']) . '</span> · ' . e(role_name($user['role'])) . ' · ' . ($user['active'] ? 'active' : 'disabled') . '<br><span class="small muted">Last sign-in: ' . ($user['last_login'] ? fdt($user['last_login']) : 'never') . '</span></p>' : '<p class="small muted">No login account.' . (can('usr.manage') ? ' <a href="' . url('app/users') . '">Create one →</a>' : '') . '</p>' ?></div>
  <?php if (can('doc.view')): ?><div class="card flush"><div class="cardh" style="padding:12px 18px 0"><h3>Documents</h3><?= can('doc.edit') ? '<button type="button" class="btn sm" data-dlg="dlg-doc">＋ Add</button>' : '' ?></div><?= str_replace('<div class="card flush">', '<div>', doc_table(doc_rows('staff', (int) $s['id']), false)) ?></div>
  <?php if (can('doc.edit')) echo edit_dialog('dlg-doc', 'Add document — ' . staff_name($s), doc_dialog('staff', (int) $s['id']), url('app/documents'), 'Save document', '', 'enctype="multipart/form-data"'); ?><?php endif; ?>
  <div class="card flush"><h3>Leave</h3><table class="t"><tbody><?php foreach ($leave as $l): ?><tr><td><?= e($l['type']) ?></td><td class="small"><?= fdate($l['from_date'], 'j M') ?> – <?= fdate($l['to_date'], 'j M Y') ?></td><td><?= pill($l['status']) ?></td></tr><?php endforeach; ?><?php if (!$leave): ?><tr><td class="empty">No leave records.</td></tr><?php endif; ?></tbody></table></div>
</div><?php endif; ?>
</div>

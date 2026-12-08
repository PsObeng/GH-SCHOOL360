<?php
$tabs = ['profile' => 'Profile', 'guardians' => 'Guardians (' . count($guardians) . ')', 'attendance' => 'Attendance', 'results' => 'Results'];
if (can('fin.view')) $tabs['fees'] = 'Fees';
if (can('hlt.view')) $tabs['health'] = 'Health';
if (can_any(['wel.view', 'saf.manage'])) $tabs['welfare'] = 'Welfare';
if (can('doc.view')) $tabs['docs'] = 'Documents';
$base = 'app/pupils/' . $p['id'];
?>
<?php
$acts = '';
if (can('fin.collect') && $p['status'] === 'Active') $acts .= '<a class="btn pri" href="' . url('app/finance?tab=collect&pupil=' . $p['id']) . '">₵ Receive payment</a>';
if (can('pup.all')) $acts .= '<a class="btn" href="' . url('print/idcards?pupil=' . $p['id']) . '">🪪 ID card</a>';
if (can('fin.view')) $acts .= '<a class="btn" href="' . url('print/statement/' . $p['id']) . '">📄 Statement</a>';
if (can('exit.manage') && $p['status'] === 'Active') $acts .= '<a class="btn dan" href="' . url('app/exits?pupil=' . $p['id']) . '">Transfer / withdraw</a>';
if (can('com.send')) $acts .= '<a class="btn" href="' . url('app/communication?pupil=' . $p['id']) . '">✉ Message guardian</a>';
if (can_any(['wel.edit', 'saf.manage'])) $acts .= '<a class="btn" href="' . url('app/welfare?new=1&pupil=' . $p['id']) . '">⚑ Report a concern</a>';
$sib = '';
if ($siblings) {
    $sib = '<div class="phdr-sib"><div class="sibs">';
    foreach (array_slice($siblings, 0, 3) as $x) $sib .= '<a class="sib" href="' . url('app/pupils/' . $x['id']) . '"><img src="' . e(avatar_uri($x['first_name'] . ' ' . $x['last_name'], $x['sex'] ?? null, 'p' . $x['id'])) . '" alt=""><b>' . e($x['first_name']) . '</b><span>' . e($x['class_name']) . '</span></a>';
    $sib .= '</div><span class="sibttl">Siblings in school' . (count($siblings) > 1 ? ' · ' . count($siblings) : '') . '</span></div>';
}
$alert = (!empty($hp['allergies']) || !empty($hp['conditions'])) ? '<div class="alert alert-warn" role="note">⚕ <b>Medical alert:</b> ' . e(trim(($hp['allergies'] ? 'Allergies: ' . $hp['allergies'] . '. ' : '') . ($hp['conditions'] ? 'Condition: ' . $hp['conditions'] : ''))) . '</div>' : '';
echo profile_head(['back' => 'app/pupils', 'backLabel' => 'All pupils', 'initials' => initials($p['first_name'] . ' ' . $p['last_name']), 'pav' => avatar_uri($p['first_name'] . ' ' . $p['last_name'], $p['sex'], 'p' . $p['id']), 'female' => $p['sex'] === 'F',
    'title' => pupil_name($p), 'badges' => pill($p['status']),
    'idpill' => implode(' · ', array_filter([$p['pupil_no'], $p['class_name'] ?: '—', $p['sex'] === 'F' ? 'Female' : 'Male', age_text($p['dob']), $p['house'] ?? ''])),
    'actions' => $acts, 'side' => $sib, 'after' => $alert]);
echo kpi_row([
    ['green', 'Attendance this term', $att['pct'] !== null ? $att['pct'] . '%' : '—', $att['attended'] . '/' . $att['days'] . ' days · ' . $att['absent'] . ' absent · ' . $att['late'] . ' late'],
    $balance !== null ? [$balance > 0 ? 'red' : 'green', 'Fee balance', $balance < 0 ? 'CR ' . ghs(-$balance) : ghs($balance), $balance > 0 ? 'outstanding' : 'fully paid'] : null,
    ['gold', 'House', $p['house'] ?: '—', 'admitted ' . fdate($p['admitted_on'])],
    ['wine', 'Transport', $p['route_name'] ?: 'Own transport', $p['feeding'] ? 'on school feeding' : 'not on feeding'],
]);
?>
<nav class="tabs"><?php foreach ($tabs as $k => $l): ?><a href="<?= url($base . '?tab=' . $k) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'profile'):
  $nm = function (array $rows, $id) { foreach ($rows as $r) if ((string) $r['id'] === (string) $id) return $r['name']; return null; }; ?>
<div class="grid g2">
  <div class="card"><div class="cardh"><h2>Personal details</h2><?= can('pup.edit') ? edit_btn('dlg-profile') : '' ?></div>
    <?= kv_list([
      'First name' => e($p['first_name']), 'Other names' => e($p['other_names']), 'Surname' => e($p['last_name']), 'Sex' => $p['sex'] === 'F' ? 'Female' : 'Male',
      'Date of birth' => $p['dob'] ? fdate($p['dob']) . ' <span class="muted small">(' . age($p['dob']) . ' yrs)</span>' : '', 'Nationality' => e($p['nationality']),
      'Hometown' => e($p['hometown']), 'Religion' => e($p['religion']), 'Class' => e($nm($classes, $p['class_id'])), 'House' => e($nm($houses, $p['house_id'])),
      'Bus route' => e($nm($routes, $p['route_id']) ?? 'Own transport'), 'GhanaPost GPS' => $p['gps'] ? '<span class="mono">' . e($p['gps']) . '</span>' : '',
      'School feeding' => $p['feeding'] ? 'Yes' : 'No', 'Clubs' => e(implode(', ', array_column(array_filter($clubs ?? [], fn($k) => in_array((int) $k['id'], $myClubs ?? [], true)), 'name'))),
      'Previous school' => e($p['prev_school']), '*Address' => e($p['address']),
    ]) ?>
  </div>
  <?php if (can('pup.edit')) { ob_start(); ?><input type="hidden" name="do" value="save"><input type="hidden" name="tab" value="profile">
    <div class="grid g3">
      <div class="field"><label>First name</label><input name="first_name" value="<?= e($p['first_name']) ?>"></div><div class="field"><label>Other names</label><input name="other_names" value="<?= e($p['other_names']) ?>"></div><div class="field"><label>Surname</label><input name="last_name" value="<?= e($p['last_name']) ?>"></div>
      <div class="field"><label>Date of birth</label><input type="date" name="dob" value="<?= e($p['dob']) ?>"></div><div class="field"><label>Sex</label><select name="sex"><?= opt(['M' => 'Male', 'F' => 'Female'], $p['sex']) ?></select></div><div class="field"><label>Nationality</label><input name="nationality" value="<?= e($p['nationality']) ?>"></div>
      <div class="field"><label>Hometown</label><input name="hometown" value="<?= e($p['hometown']) ?>"></div><div class="field"><label>Religion <span class="hint">optional</span></label><input name="religion" value="<?= e($p['religion']) ?>"></div><div class="field"><label>GhanaPost GPS</label><input name="gps" value="<?= e($p['gps']) ?>"></div>
      <div class="field"><label>Class</label><select name="class_id"><?= opt($classes, $p['class_id']) ?></select></div><div class="field"><label>House</label><select name="house_id"><?= opt($houses, $p['house_id'], 'id', 'name', '—') ?></select></div><div class="field"><label>Bus route</label><select name="route_id"><?= opt($routes, $p['route_id'], 'id', 'name', 'Own transport') ?></select></div>
    </div>
    <div class="field"><label>Address</label><input name="address" value="<?= e($p['address']) ?>"></div>
    <div class="field"><label>Previous school</label><input name="prev_school" value="<?= e($p['prev_school']) ?>"></div>
    <label class="check"><input type="checkbox" name="feeding" value="1" <?= $p['feeding'] ? 'checked' : '' ?>> On the school feeding programme</label>
    <?php if (!empty($clubs)): ?><fieldset class="field" style="border:0;padding:0;margin:10px 0 0"><legend style="font-weight:700;font-size:12.5px;margin-bottom:4px">Clubs</legend><input type="hidden" name="clubs_sent" value="1">
      <div class="row" style="flex-wrap:wrap;gap:4px 16px"><?php foreach ($clubs as $k): ?><label class="check"><input type="checkbox" name="clubs[]" value="<?= (int) $k['id'] ?>" <?= in_array((int) $k['id'], $myClubs ?? [], true) ? 'checked' : '' ?>> <?= e($k['name']) ?></label><?php endforeach; ?></div></fieldset><?php endif; ?>
  <?php echo edit_dialog('dlg-profile', 'Edit personal details — ' . $p['first_name'] . ' ' . $p['last_name'], ob_get_clean()); } ?>
  <div class="stack">
    <div class="card"><h3>Enrolment history</h3><table class="t"><thead><tr><th>Year</th><th>Class</th><th>Status</th></tr></thead><tbody><?php foreach ($enrolments as $en): ?><tr><td><?= e($en['year_name']) ?></td><td><?= e($en['class_name']) ?><?= $en['conditional'] ? ' <span class="pill pill-warn">conditional</span>' : '' ?></td><td><?= pill($en['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <div class="card"><h3>Siblings in school</h3><?php foreach ($siblings as $s): ?><p style="margin:4px 0"><a href="<?= url('app/pupils/' . $s['id']) ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></a> <span class="muted small"><?= e($s['class_name']) ?></span></p><?php endforeach; if (!$siblings): ?><p class="muted">None recorded.</p><?php endif; ?></div>
  </div>
</div>

<?php elseif ($tab === 'guardians'): ?>
<div class="grid g2">
  <div class="stack"><?php if (can('grd.edit')): ?><div><button type="button" class="btn pri" data-dlg="dlg-link">＋ Add / link a guardian</button></div><?php endif; ?><?php foreach ($guardians as $g): ?>
    <div class="card">
      <div class="row between"><div><b><a href="<?= url('app/guardians/' . $g['id']) ?>"><?= e($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name']) ?></a></b> <span class="muted">· <?= e($g['relation']) ?></span></div>
        <div><?= $g['is_primary'] ? '<span class="pill pill-ok">✓ Primary</span>' : '' ?> <?= $g['restricted'] ? '<span class="pill pill-bad">✕ Restricted</span>' : '' ?></div></div>
      <p class="small" style="margin:6px 0">☎ <?= e(phone_fmt($g['phone'])) ?><?= $g['email'] ? ' · ' . e($g['email']) : '' ?> · <?= e($g['occupation']) ?> · prefers <?= e($g['prefers']) ?><br>Pick-up: <?= $g['can_pickup'] ? 'allowed' : '<b>not allowed</b>' ?> · Emergency contact: <?= $g['emergency'] ? 'yes' : 'no' ?></p>
      <?php if (can('grd.edit')): ?><div class="row">
        <?php if (!$g['is_primary']): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="primary"><input type="hidden" name="tab" value="guardians"><input type="hidden" name="gid" value="<?= $g['id'] ?>"><button class="btn sm">Make primary</button></form>
        <form method="post" class="inline-form" data-confirm="Unlink this guardian from the pupil?"><?= csrf_field() ?><input type="hidden" name="do" value="unlink"><input type="hidden" name="tab" value="guardians"><input type="hidden" name="gid" value="<?= $g['id'] ?>"><button class="btn sm bad">Unlink</button></form><?php endif; ?>
        <form method="post" class="inline-form" data-confirm="<?= $g['restricted'] ? 'Lift the access restriction?' : 'Restrict this person (no portal view, no pick-up)? Use for court orders or safeguarding.' ?>"><?= csrf_field() ?><input type="hidden" name="do" value="restrict"><input type="hidden" name="tab" value="guardians"><input type="hidden" name="gid" value="<?= $g['id'] ?>"><button class="btn sm"><?= $g['restricted'] ? 'Lift restriction' : 'Restrict access' ?></button></form>
      </div><?php endif; ?>
    </div>
  <?php endforeach; ?></div>
  <?php if (can('grd.edit')): ?>
  <div class="dlg" id="dlg-link" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-link-t"><form class="box" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-link-t">Add / link a guardian</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="link"><input type="hidden" name="tab" value="guardians">
    <p class="small muted">If the phone number already belongs to a guardian (e.g. a sibling’s parent) they are linked; otherwise a new guardian is created.</p>
    <div class="grid g2"><div class="field"><label class="req">Phone</label><input name="phone" type="tel" required></div><div class="field"><label>Relationship</label><select name="relation"><?= opt(['Mother', 'Father', 'Guardian', 'Grandparent', 'Uncle', 'Aunt', 'Sibling', 'Driver / helper'], 'Mother') ?></select></div>
      <div class="field"><label>Title</label><select name="title"><?= opt(['Mr.', 'Mrs.', 'Ms.', 'Dr.', 'Alhaji', 'Hajia', 'Madam'], 'Mrs.') ?></select></div><div class="field"><label>Email</label><input name="email" type="email"></div>
      <div class="field"><label>First name</label><input name="first_name"></div><div class="field"><label>Surname</label><input name="last_name"></div><div class="field"><label>Occupation</label><input name="occupation"></div></div>
    <label class="check"><input type="checkbox" name="can_pickup" value="1" checked> Allowed to pick up the child</label>
    <p></p></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Save guardian</button></div></form></div>
  <?php endif; ?>
</div>

<?php elseif ($tab === 'attendance'): ?>
<div class="card"><h2>Absences, lateness &amp; excused days this year</h2>
  <div class="tablewrap"><table class="t"><thead><tr><th>Date</th><th>Mark</th><th>Reason</th></tr></thead><tbody>
  <?php foreach ($absences as $a): ?><tr><td><?= fdate($a['rdate'], 'D j M Y') ?></td><td><?= pill(Attendance::CODES[$a['mark']]) ?></td><td><?= e($a['reason'] ?: '—') ?></td></tr><?php endforeach; if (!$absences): ?><tr><td colspan="3" class="empty">Perfect attendance 🎉</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php elseif ($tab === 'results'): ?>
<?php if ($current && !is_ecd($p['stage'])): ?>
<div class="card flush"><div class="card-h"><h2 style="margin:0">Current term — <?= e(term_name((int) current_term()['id'])) ?></h2><span>Average <b><?= $current['avg'] ?? '—' ?></b> · Position <b><?= ordinal($current['position']) ?></b></span></div>
  <div class="tablewrap"><table class="t"><thead><tr><th>Subject</th><th class="num">Class score</th><th class="num">Exam</th><th class="num">Total</th><th>Grade</th><th>Sheet status</th></tr></thead><tbody>
  <?php foreach ($subs as $s): $r = $current['per'][$s['id']]; ?><tr><td><?= e($s['name']) ?></td><td class="num"><?= $r['ca'] ?? '—' ?></td><td class="num"><?= $r['ex'] ?? '—' ?></td><td class="num"><b><?= $r['total'] ?? '—' ?></b></td><td><?= e($r['grade']['grade']) ?> <span class="small muted"><?= e($r['grade']['remark']) ?></span></td><td><?= pill($r['status']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
<?php endif; ?>
<div class="card" style="margin-top:16px"><h2>Report cards</h2>
  <?php foreach ($cards as $c): ?><div class="row between" style="padding:8px 0;border-bottom:1px solid var(--line)"><span><b><?= e(term_name((int) $c['term_id'])) ?></b> · <?= e($c['class_name']) ?> · avg <?= $c['average'] ?? '—' ?> · <?= ordinal($c['position'] ? (int) $c['position'] : null) ?> of <?= (int) $c['class_size'] ?></span><span><?= pill($c['status']) ?> <a class="btn sm" href="<?= url('print/report?term=' . $c['term_id'] . '&pupil=' . $p['id']) ?>">View / print</a></span></div><?php endforeach; ?>
  <?php if (!$cards): ?><p class="muted">No report cards yet.</p><?php endif; ?>
</div>

<?php elseif ($tab === 'fees'): ?>
<div class="grid g2">
  <div class="card flush"><h2>Invoices</h2><div class="tablewrap"><table class="t"><thead><tr><th>No.</th><th>Term</th><th class="num">Amount</th><th class="num">Paid</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($invoices as $i): ?><tr><td><a href="<?= url('print/invoice/' . $i['id']) ?>"><?= e($i['invoice_no']) ?></a></td><td class="small"><?= e(term_name((int) $i['term_id'])) ?></td><td class="num"><?= ghs(Finance::invoiceTotal((int) $i['id']), false) ?></td><td class="num"><?= ghs(Finance::paidOn((int) $i['id']), false) ?></td><td><?= pill(Finance::invStatus($i)) ?></td></tr><?php endforeach; ?>
    <?php if (!$invoices): ?><tr><td colspan="5" class="empty">No invoices.</td></tr><?php endif; ?></tbody></table></div>
    <?php if (can('fin.invoice') && current_term() && $p['status'] === 'Active'): ?><form method="post" action="<?= url('app/finance') ?>" style="padding:12px 18px"><?= csrf_field() ?><input type="hidden" name="do" value="invoice"><input type="hidden" name="pupil_id" value="<?= $p['id'] ?>"><button class="btn sm">Generate this term’s invoice</button></form><?php endif; ?>
  </div>
  <div class="card flush"><h2>Payments</h2><div class="tablewrap"><table class="t"><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th class="num">Amount</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($payments as $py): ?><tr><td><a href="<?= url('print/receipt/' . $py['id']) ?>"><?= e($py['receipt_no']) ?></a></td><td class="small"><?= fdate($py['pay_date']) ?></td><td class="small"><?= e($py['method']) ?><?= $py['kind'] === 'refund' ? ' (refund)' : '' ?></td><td class="num"><?= ghs($py['amount_p'], false) ?></td><td><?= pill($py['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="5" class="empty">No payments.</td></tr><?php endif; ?></tbody></table></div></div>
</div>
<?php if ($scholarships): ?><div class="card" style="margin-top:16px"><h3>Scholarships &amp; discounts</h3><?php foreach ($scholarships as $s): ?><p style="margin:4px 0"><?= e($s['name']) ?> — <?= $s['kind'] === 'Percent' ? (float) $s['value'] . '%' : ghs((int) round($s['value'] * 100)) ?> on <?= e($s['applies_to']) ?> <?= pill($s['status']) ?></p><?php endforeach; ?></div><?php endif; ?>

<?php elseif ($tab === 'health'): ?>
<div class="grid g2">
  <div class="card"><div class="cardh"><h2>Health profile</h2><?= can('hlt.edit') ? edit_btn('dlg-health') : '' ?></div>
    <?= kv_list(['Blood group' => e($hp['blood_group'] ?? ''), 'NHIS number' => !empty($hp['nhis_no']) ? '<span class="mono">' . e($hp['nhis_no']) . '</span>' : '',
      'NHIS expiry' => !empty($hp['nhis_expiry']) ? fdate($hp['nhis_expiry']) . (strtotime($hp['nhis_expiry']) < time() ? ' ' . pill('Expired') : '') : '',
      '*Allergies' => !empty($hp['allergies']) ? '<b style="color:var(--red)">' . e($hp['allergies']) . '</b>' : '', '*Conditions' => e($hp['conditions'] ?? ''), '*Emergency notes' => e($hp['emergency_notes'] ?? '')]) ?>
  </div>
  <?php if (can('hlt.edit')) { ob_start(); ?><input type="hidden" name="do" value="health"><input type="hidden" name="tab" value="health">
    <div class="grid g2"><div class="field"><label>Blood group</label><select name="blood_group"><?= opt(['', 'O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'], $hp['blood_group'] ?? '') ?></select></div>
      <div class="field"><label>NHIS number</label><input name="nhis_no" value="<?= e($hp['nhis_no'] ?? '') ?>"></div><div class="field"><label>NHIS expiry</label><input type="date" name="nhis_expiry" value="<?= e($hp['nhis_expiry'] ?? '') ?>"></div></div>
    <div class="field"><label>Allergies</label><input name="allergies" value="<?= e($hp['allergies'] ?? '') ?>"></div>
    <div class="field"><label>Conditions</label><input name="conditions" value="<?= e($hp['conditions'] ?? '') ?>"></div>
    <div class="field"><label>Emergency notes</label><input name="emergency_notes" value="<?= e($hp['emergency_notes'] ?? '') ?>"></div>
<?php echo edit_dialog('dlg-health', 'Edit health profile', ob_get_clean(), '', 'Save', 'slim'); } ?>
  <div class="card"><h2>Clinic visits</h2><?php foreach ($visits as $v): ?><div style="padding:6px 0;border-bottom:1px solid var(--line)"><b><?= fdt($v['vdate']) ?></b> — <?= e($v['complaint']) ?><br><span class="small"><?= e($v['action_taken']) ?><?= $v['medicine'] ? ' · ' . e($v['medicine']) : '' ?> · <?= e($v['outcome']) ?></span></div><?php endforeach; if (!$visits): ?><p class="muted">No visits.</p><?php endif; ?></div>
</div>

<?php elseif ($tab === 'welfare'): ?>
<div class="card flush"><div class="card-h"><h2 style="margin:0">Welfare, safeguarding &amp; discipline</h2><a class="btn sm pri" href="<?= url('app/welfare?pupil=' . $p['id']) ?>">Report a concern</a></div>
  <table class="t"><thead><tr><th>Ref</th><th>Type</th><th>Category</th><th>Risk</th><th>Status</th><th>Date</th></tr></thead><tbody>
  <?php foreach ($cases as $c): ?><tr><td><a href="<?= url('app/welfare/' . $c['id']) ?>"><?= e($c['ref']) ?></a></td><td><?= e($c['type']) ?></td><td><?= e($c['category']) ?></td><td><?= pill($c['risk']) ?></td><td><?= pill($c['status']) ?></td><td><?= fdate($c['occurred_on']) ?></td></tr><?php endforeach; ?>
  <?php if (!$cases): ?><tr><td colspan="6" class="empty">No cases visible to you.</td></tr><?php endif; ?></tbody></table></div>
<?php elseif ($tab === 'docs'): ?>
<?php if (can('doc.edit')): ?><p style="margin:0 0 10px"><button type="button" class="btn pri" data-dlg="dlg-doc">＋ Add document</button></p><?= edit_dialog('dlg-doc', 'Add document — ' . $p['first_name'] . ' ' . $p['last_name'], doc_dialog('pupil', (int) $p['id']), url('app/documents'), 'Save document', '', 'enctype="multipart/form-data"') ?><?php endif; ?>
<?= doc_table(doc_rows('pupil', (int) $p['id']), false) ?>
<?php endif; ?>

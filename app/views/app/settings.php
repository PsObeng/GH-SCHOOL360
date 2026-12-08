<?php $ed = can('set.edit'); $dis = $ed ? '' : ' disabled'; ?>
<div class="page-h"><div><h1>School settings</h1><p>School details, academic calendar, assessment and promotion rules.</p></div></div>
<nav class="tabs"><?php foreach (['school' => 'School details', 'calendar' => 'Years & terms', 'rules' => 'Rules', 'grading' => 'Grading scales'] as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'school'): ?>
<form class="card stack" method="post"<?= $ed ? ' data-live-school' : '' ?>><?= csrf_field() ?><input type="hidden" name="do" value="school">
  <?php if ($ed): ?><p class="small muted livehint">Changes show across the system as you type and are saved as soon as you leave each box. <span class="livestat" aria-live="polite"></span></p><?php endif; ?>
  <div class="grid g3">
  <?php foreach (['school_name' => 'School name', 'school_short' => 'Short name (SMS sender text)', 'motto' => 'Motto', 'address' => 'Postal address', 'region' => 'Region', 'district' => 'District', 'gps' => 'GhanaPost GPS', 'phone' => 'Phone', 'email' => 'Email', 'emis_code' => 'GES EMIS code', 'head_name' => 'Headteacher', 'proprietor_name' => 'Proprietor', 'momo_merchant' => 'MoMo merchant number'] as $k => $l): ?>
    <div class="field"><label for="s_<?= $k ?>"><?= e($l) ?></label><input id="s_<?= $k ?>" name="<?= $k ?>" value="<?= e(school($k)) ?>"<?= $dis ?>></div>
  <?php endforeach; ?>
    <div class="field" style="grid-column:1/-1"><label for="s_bank">Bank details (printed on invoices)</label><input id="s_bank" name="bank_details" value="<?= e(school('bank_details')) ?>"<?= $dis ?>></div>
  </div>
  <?php if ($ed): ?><button class="btn pri">Save</button><?php endif; ?>
</form>

<?php elseif ($tab === 'calendar'): ?>
<div class="grid g2 calgrid">
<div class="stack">
<div class="card flush"><h2>Academic years</h2><table class="t"><tbody><?php foreach ($years as $y): ?><tr><td><b><?= e($y['name']) ?></b><br><span class="small"><?= fdate($y['start_date']) ?> – <?= fdate($y['end_date']) ?></span></td><td><?= pill($y['status']) ?></td>
<td><?php if ($ed && $y['status'] === 'Planned'): ?><form method="post" data-confirm="Activate <?= e($y['name']) ?>? The current year closes and pupils move into the classes set by their applied promotions. This cannot be undone."><?= csrf_field() ?><input type="hidden" name="do" value="activate_year"><input type="hidden" name="year_id" value="<?= $y['id'] ?>"><button class="btn sm pri">Activate year</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="card flush"><h2>Terms</h2><table class="t"><tbody><?php foreach ($terms as $t): ?><tr><td><?= e($t['year_name'] . ' ' . $t['name']) ?></td><td class="small"><?= fdate($t['start_date']) ?> – <?= fdate($t['end_date']) ?><br>Fees due <?= fdate($t['fee_due']) ?><?= $t['mid_break_from'] ? ' · mid-term ' . fdate($t['mid_break_from'], 'j M') . '–' . fdate($t['mid_break_to'], 'j M') : '' ?></td><td><?= pill($t['status']) ?><?= (int) $t['id'] === (int) setting('current_term_id') ? ' <b>current</b>' : '' ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php if ($ed): ?><div class="stack">
<form class="card stack setrow" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="current_term"><h3>Change current term</h3><div class="row"><select name="term_id" style="width:auto"><?php foreach ($terms as $t): if ((int) $t['year_id'] !== current_year_id()) continue; ?><option value="<?= $t['id'] ?>"<?= (int) $t['id'] === (int) setting('current_term_id') ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select><button class="btn">Set current</button></div><p class="small muted">Do this at the start of each term, after report cards for the previous term are published.</p></form>
<div class="dlg" id="dlg-year" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-year-t" data-add="＋ New academic year"><form class="box" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-year-t">New academic year</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="year"><div class="grid g3"><div class="field"><label class="req">Name</label><input name="name" placeholder="2027/2028" required></div><div class="field"><label class="req">Starts</label><input type="date" name="start_date" required></div><div class="field"><label class="req">Ends</label><input type="date" name="end_date" required></div></div></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Create year</button></div></form></div>
<div class="dlg" id="dlg-term" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-term-t" data-add="＋ Add term"><form class="box" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-term-t">Add term</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="term"><div class="grid g3">
  <div class="field"><label>Year</label><select name="year_id"><?= opt($years, '') ?></select></div><div class="field"><label>Name</label><select name="name"><?= opt(['Term 1', 'Term 2', 'Term 3'], 'Term 1') ?></select></div><div class="field"><label>Fees due</label><input type="date" name="fee_due"></div>
  <div class="field"><label class="req">Starts</label><input type="date" name="start_date" required></div><div class="field"><label class="req">Ends</label><input type="date" name="end_date" required></div><div></div>
  <div class="field"><label>Mid-term from</label><input type="date" name="mid_break_from"></div><div class="field"><label>Mid-term to</label><input type="date" name="mid_break_to"></div></div></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Add term</button></div></form></div>
<form class="card stack setrow" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="holiday"><h3>Public holiday / closure</h3><div class="row"><input type="date" name="hdate" required aria-label="Date"><input name="name" placeholder="e.g. Independence Day" title="Holiday or closure name, e.g. Independence Day" required aria-label="Holiday name"><button class="btn">Add</button></div>
  <ul class="plain small"><?php foreach ($holidays as $h): ?><li><?= fdate($h['hdate']) ?> — <?= e($h['name']) ?></li><?php endforeach; ?></ul></form>
</div><?php endif; ?>
</div>

<?php elseif ($tab === 'rules'): ?>
<form class="card stack" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="rules">
  <h3>Assessment (GES Standards-Based Curriculum: CA + end-of-term exam)</h3>
  <div class="grid g4"><?php foreach (['ca_max' => 'CA marked out of', 'ca_weight' => 'CA weight %', 'ex_max' => 'Exam marked out of', 'ex_weight' => 'Exam weight %'] as $k => $l): ?><div class="field"><label><?= $l ?></label><input type="number" step="0.5" min="0" name="<?= $k ?>" value="<?= e(school($k)) ?>"<?= $dis ?>></div><?php endforeach; ?></div>
  <h3>Promotion & attendance</h3>
  <div class="grid g4"><?php foreach (['promo_min_average' => 'Min. year average % to promote', 'promo_min_attendance' => 'Min. attendance % to promote', 'promo_conditional_band' => 'Conditional band (points)', 'chronic_threshold_pct' => 'Chronic absence below %'] as $k => $l): ?><div class="field"><label><?= $l ?></label><input type="number" step="0.5" min="0" name="<?= $k ?>" value="<?= e(school($k)) ?>"<?= $dis ?>></div><?php endforeach; ?></div>
  <h3>Fees, messaging & library</h3>
  <div class="grid g4"><?php foreach (['sibling_discount_pct' => 'Sibling discount % (tuition)', 'mass_approval_threshold' => 'Bulk message approval above', 'library_loan_days' => 'Library loan days', 'library_max_loans' => 'Max. items per borrower'] as $k => $l): ?><div class="field"><label><?= $l ?></label><input type="number" step="1" min="0" name="<?= $k ?>" value="<?= e(school($k)) ?>"<?= $dis ?>></div><?php endforeach; ?></div>
  <div class="row"><?php foreach (['notify_absent' => 'SMS parents when a pupil is absent', 'notify_late' => 'SMS parents when a pupil is late', 'sms_receipts' => 'SMS a receipt for every payment', 'momo_needs_verification' => 'MoMo/bank payments need accountant verification'] as $k => $l): ?><label class="check"><input type="checkbox" name="<?= $k ?>" value="1" <?= school($k) === '1' ? 'checked' : '' ?><?= $dis ?>> <?= $l ?></label><?php endforeach; ?></div>
  <?php if ($ed): ?><button class="btn pri">Save rules</button><?php endif; ?>
</form>

<?php else: ?>
<div class="grid g2"><?php foreach (['JHS' => 'JHS (BECE-style 1–9)', 'BASIC' => 'Primary (A–F)'] as $sc => $l): ?>
<div class="card flush"><h2><?= e($l) ?></h2><table class="t nonum"><thead><tr><th>Score</th><th>Grade</th><th>Remark</th></tr></thead><tbody>
<?php foreach ($bands as $b): if ($b['scale'] !== $sc) continue; ?><tr><td><?= (float) $b['min_score'] ?> – <?= (float) $b['max_score'] ?></td><td><b><?= e($b['grade']) ?></b></td><td><?= e($b['remark']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endforeach; ?></div>
<p class="small muted">Creche, Nursery and KG are not graded with scores — teachers record developmental ratings (<?= e(implode(', ', json_decode(school('ecd_ratings', '[]'), true) ?: [])) ?>).</p>
<?php endif; ?>

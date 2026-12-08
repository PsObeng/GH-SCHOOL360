<?php $have = json_decode($a['docs'] ?: '[]', true) ?: []; $req = Admissions::requiredDocs((int) $a['level_id']); $miss = Admissions::missingDocs($a); ?>
<?= profile_head(['back' => 'app/admissions', 'backLabel' => 'Admissions', 'initials' => initials($a['first_name'] . ' ' . $a['last_name']), 'pav' => avatar_uri($a['first_name'] . ' ' . $a['last_name'], $a['sex'], 'a' . $a['id']), 'female' => $a['sex'] === 'F',
    'title' => $a['first_name'] . ' ' . ($a['other_names'] ? $a['other_names'] . ' ' : '') . $a['last_name'], 'badges' => pill($a['status']),
    'idpill' => $a['ref'] . ' · ' . $a['level_name'] . ' · ' . $a['source'] . ' application · ' . fdate($a['created_at'])]) ?>
<ol class="steps"><?php $i = array_search($a['status'], Admissions::STATES, true); foreach (Admissions::STATES as $k => $s): ?><li class="<?= $i !== false && $k < $i ? 'done' : ($k === $i ? 'now' : '') ?>"><?= e($s) ?></li><?php endforeach; ?></ol>
<div class="grid g3">
  <div class="card"><h3>Child</h3><dl class="kv">
    <dt>Date of birth</dt><dd><?= fdate($a['dob']) ?> (<?= e(age_text($a['dob'])) ?>)</dd><dt>Sex</dt><dd><?= $a['sex'] === 'F' ? 'Female' : 'Male' ?></dd>
    <dt>Applying for</dt><dd><?= e($a['level_name']) ?></dd><dt>Age guide</dt><dd><?= $hint ? e($hint['name']) . ($hint['id'] != $a['level_id'] ? ' <span class="pill pill-warn">! differs</span>' : ' ✓') : '—' ?></dd>
    <dt>Previous school</dt><dd><?= e($a['prev_school'] ?: '—') ?></dd><dt>Allergies</dt><dd><?= e($a['allergies'] ?: 'None stated') ?></dd><dt>Address</dt><dd><?= e($a['address'] ?: '—') ?><?= $a['gps'] ? ' · ' . e($a['gps']) : '' ?></dd></dl></div>
  <div class="card"><h3>Parent / guardian</h3><dl class="kv">
    <dt>Name</dt><dd><?= e($a['g_title'] . ' ' . $a['g_first_name'] . ' ' . $a['g_last_name']) ?></dd><dt>Relationship</dt><dd><?= e($a['g_relation']) ?></dd>
    <dt>Phone</dt><dd><?= e(phone_fmt($a['g_phone'])) ?><?= val('SELECT 1 FROM guardians WHERE phone=?', [$a['g_phone']]) ? ' <span class="pill pill-info">● existing parent — sibling link</span>' : '' ?></dd>
    <dt>Email</dt><dd><?= e($a['g_email'] ?: '—') ?></dd><dt>Occupation</dt><dd><?= e($a['g_occupation'] ?: '—') ?></dd><dt>Consent</dt><dd><?= $a['consent_at'] ? '✓ ' . fdate($a['consent_at']) : 'Not recorded' ?></dd></dl></div>
  <div class="card"><h3>Documents</h3>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="docs">
      <?php foreach (array_unique(array_merge($req, $have)) as $d): ?><label class="check"><input type="checkbox" name="docs[]" value="<?= e($d) ?>" <?= in_array($d, $have, true) ? 'checked' : '' ?> <?= can('adm.edit') ? '' : 'disabled' ?>> <?= e($d) ?><?= in_array($d, $req, true) ? '' : ' <span class="hint">(extra)</span>' ?></label><?php endforeach; ?>
      <?php if (can('adm.edit') && $a['status'] !== 'Enrolled'): ?><button class="btn sm" style="margin-top:8px">Save documents</button><?php endif; ?>
    </form>
    <?php if ($miss): ?><p class="small" style="margin-top:8px;color:var(--warn)">! Missing: <?= e(implode(', ', $miss)) ?></p><?php endif; ?>
  </div>
</div>

<div class="grid g2" style="margin-top:16px">
  <?php if ($a['status'] !== 'Enrolled' && can('adm.edit')): ?>
  <div class="card"><h3>Move to next step</h3>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="do" value="move">
      <div class="grid g2">
        <div class="field"><label>New status</label><select name="status"><?php foreach (array_merge(array_slice(Admissions::STATES, 0, 5), Admissions::OTHER) as $s): if ($s === $a['status']) continue; if (in_array($s, Admissions::DECISIVE, true) && !can('adm.decide')) continue; ?><option><?= e($s) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Interview date/time <span class="hint">for "Interview Scheduled"</span></label><input type="datetime-local" name="interview_at"></div>
      </div>
      <div class="field"><label>Note (sent to history, not SMS)</label><input name="note"></div>
      <?php if ($miss): ?><label class="check"><input type="checkbox" name="override" value="1"> Send offer despite missing documents (recorded in audit)</label><?php endif; ?>
      <button class="btn pri">Update status</button>
      <p class="small muted">Offers, rejections, waitlisting and interview dates are sent to the parent by SMS automatically.</p>
    </form>
  </div>
  <?php endif; ?>
  <?php if ($a['status'] === 'Offer Accepted' && can('adm.enrol')): ?>
  <div class="card" style="border-color:var(--ok)"><h3>Enrol pupil</h3>
    <form method="post" data-confirm="Enrol this child now? This creates the pupil record, parent login and first invoice."><?= csrf_field() ?><input type="hidden" name="do" value="enrol">
      <div class="field"><label>Class</label><select name="class_id" required><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?> — <?= $c['size'] ?>/<?= $c['capacity'] ?></option><?php endforeach; ?></select></div>
      <button class="btn green">Enrol now</button>
    </form>
    <p class="small muted" style="margin-top:8px">Creates: pupil ID, guardian (re-used by phone for siblings), current-year enrolment, health profile, parent portal login (temporary password by SMS) and the term invoice including admission charges.</p>
  </div>
  <?php elseif ($a['status'] === 'Enrolled' && $a['pupil_id']): ?>
  <div class="card"><h3>Enrolled</h3><p><a class="btn pri" href="<?= url('app/pupils/' . $a['pupil_id']) ?>">Open pupil record →</a></p></div>
  <?php endif; ?>
  <div class="card"><h3>History</h3><ul class="timeline"><?php foreach ($hist as $h): ?><li><b><?= e($h['status']) ?></b> <span class="small muted"><?= fdt($h['at']) ?> · <?= e($h['by_name']) ?></span><?= $h['note'] ? '<br><span class="small">' . e($h['note']) . '</span>' : '' ?></li><?php endforeach; ?></ul></div>
</div>

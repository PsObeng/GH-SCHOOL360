<?php $canAct = can($c['type'] === 'Safeguarding' ? 'saf.manage' : 'wel.edit') && $c['status'] !== 'Closed'; ?>
<?= profile_head(['back' => 'app/welfare', 'backLabel' => 'Welfare & safeguarding', 'initials' => initials($c['first_name'] . ' ' . $c['last_name']),
    'title' => $c['ref'] . ' · ' . $c['first_name'] . ' ' . $c['last_name'], 'badges' => pill($c['risk']) . ' ' . pill($c['status']),
    'idpill' => $c['type'] . ' · ' . $c['category'] . ' · ' . $c['class_name'] . ' · reported by ' . $c['reporter'] . ' on ' . fdt($c['created_at']),
    'actions' => '<a class="btn" href="' . url('app/pupils/' . $c['pupil_id']) . '">🧒 Pupil record</a>']) ?>
<?php if ($c['type'] === 'Safeguarding'): ?><div class="alert alert-warn">🛡 Confidential safeguarding record. Every view is logged in the audit trail. Share only on a need-to-know basis (DSW, police, health services).</div><?php endif; ?>
<ol class="steps"><?php $i = array_search($c['status'], Welfare::STEPS, true); foreach (Welfare::STEPS as $k => $s): ?><li class="<?= $k < $i ? 'done' : ($k === $i ? 'now' : '') ?>"><?= e($s) ?></li><?php endforeach; ?></ol>
<div class="grid g2">
<div class="stack">
  <div class="card"><h3>Concern</h3><p class="small muted">Occurred <?= fdate($c['occurred_on']) ?></p><p><?= nl2br(e($c['concern'])) ?></p><p class="small">Assigned to: <b><?= e($c['assignee'] ?? 'not yet assigned') ?></b> · <a href="<?= url('app/pupils/' . $c['pid']) ?>">pupil record</a></p></div>
  <?php if ($canAct): ?><form class="card stack" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="act"><h3>Record an action</h3>
    <div class="field"><label class="req">Action taken</label><textarea name="action_text" rows="3" required></textarea></div>
    <div class="grid g2">
      <div class="field"><label>Move to</label><select name="status"><?= opt(Welfare::STEPS, $c['status']) ?></select></div>
      <div class="field"><label>Risk</label><select name="risk"><?= opt(['Low', 'Medium', 'High'], $c['risk']) ?></select></div>
      <div class="field"><label>Assign to</label><select name="assigned_to"><?= opt($staffUsers, $c['assigned_to'], 'id', 'name', '—') ?></select></div>
      <div class="field"><label>Referral</label><select name="referral"><?= opt(['' => 'None', 'Department of Social Welfare' => 'Department of Social Welfare', 'DOVVSU (Police)' => 'DOVVSU (Police)', 'Health facility' => 'Health facility', 'School counsellor' => 'School counsellor', 'GES Guidance & Counselling' => 'GES Guidance & Counselling', 'CHRAJ' => 'CHRAJ'], '') ?></select></div>
    </div>
    <label class="check"><input type="checkbox" name="guardian_notified" value="1"> Parent/guardian informed (only when safe for the child)</label>
    <button class="btn pri">Save action</button></form><?php endif; ?>
</div>
<div class="card"><h3>Case log</h3><ul class="timeline">
  <li><b>Reported</b> <span class="small muted"><?= fdt($c['created_at']) ?> · <?= e($c['reporter']) ?></span></li>
  <?php foreach ($actions as $a): ?><li><b><?= e($a['status_after']) ?></b> <span class="small muted"><?= fdt($a['at']) ?> · <?= e($a['by_name']) ?></span><br><?= nl2br(e($a['action_text'])) ?><?= $a['referral'] ? '<br><span class="pill pill-info">→ ' . e($a['referral']) . '</span>' : '' ?><?= $a['guardian_notified'] ? ' <span class="small">· parent informed</span>' : '' ?></li><?php endforeach; ?>
</ul></div>
</div>

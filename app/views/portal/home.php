<?php /* Parent portal — the specification's Pages.portal: welcome head, the children as chips, then each child's figures. */ ?>
<div class="phead"><h1>Parent portal</h1><p class="sub">Welcome, <?= e($u['name']) ?>. You can only see children linked to your account · <?= e(term_name((int) (current_term()['id'] ?? 0))) ?></p></div>
<?php if ($kids): ?>
<div class="kidchips"><?php foreach ($kids as $k): ?><a class="card kidchip" href="<?= url('portal/child/' . $k['id']) ?>"><?= pav($k['first_name'] . ' ' . $k['last_name'], $k['sex'], 'p' . $k['id']) ?><span><b><?= e($k['first_name']) ?></b><small><?= e($k['class_name']) ?></small></span></a><?php endforeach; ?></div>
<div class="grid g2">
<?php foreach ($kids as $k): ?>
  <div class="card"><h3><?= e($k['first_name'] . ' ' . $k['last_name']) ?> · <?= e($k['class_name']) ?></h3>
    <div class="mtiles c4">
      <a class="mtile ihead" style="--kc:var(--green)" href="<?= url('portal/child/' . $k['id'] . '?tab=attendance') ?>"><span class="mchip">Attendance</span><b class="mbig"><?= $k['att']['pct'] !== null ? $k['att']['pct'] . '%' : '—' ?></b><b class="mttl"><?= (int) $k['att']['absent'] ?> absent this term</b></a>
      <a class="mtile ihead" style="--kc:var(--wine)" href="<?= url('portal/child/' . $k['id'] . '?tab=results') ?>"><span class="mchip">Report</span><b class="mbig"><?= $k['card'] && $k['card']['average'] !== null ? e($k['card']['average']) . '%' : '—' ?></b><b class="mttl"><?= $k['card'] ? e($k['card']['year'] . ' ' . $k['card']['term']) . ($k['card']['position'] ? ' · ' . ordinal($k['card']['position']) : '') : 'Not yet published' ?></b></a>
      <a class="mtile ihead" style="--kc:var(--info)" href="<?= url('portal/child/' . $k['id'] . '?tab=homework') ?>"><span class="mchip">Homework</span><b class="mbig"><?= (int) $k['homework'] ?></b><b class="mttl">still due</b></a>
      <?php if ($u['role'] === 'parent'): ?><a class="mtile ihead" style="--kc:<?= $k['balance'] > 0 ? 'var(--red)' : 'var(--green)' ?>" href="<?= url('portal/child/' . $k['id'] . '?tab=fees') ?>"><span class="mchip">Fees</span><b class="mbig"><?= $k['balance'] > 0 ? e(ghs($k['balance'])) : '✓' ?></b><b class="mttl"><?= $k['balance'] > 0 ? 'balance — pay by MoMo' : 'paid up' ?></b></a><?php endif; ?>
    </div>
    <p style="margin:12px 0 0"><a class="btn pri sm" href="<?= url('portal/child/' . $k['id']) ?>">Open <?= e($k['first_name']) ?>’s page →</a></p>
  </div>
<?php endforeach; ?>
</div>
<?php else: ?><div class="card"><p class="empty">No children are linked to your account yet. Please contact the school office.</p></div><?php endif; ?>
<div class="grid g2" style="margin-top:16px">
  <div class="card"><h3>✉ Messages from school</h3><?php if ($notes): ?><ul class="list pills"><?php foreach ($notes as $n): ?><li><span><?= e($n['text']) ?></span><span class="sp"></span><small class="muted"><?= ago($n['created_at']) ?></small></li><?php endforeach; ?></ul><?php else: ?><p class="empty">No messages.</p><?php endif; ?>
    <small style="color:var(--muted);display:block;margin-top:8px">SMS alerts go to <?= e(phone_fmt($u['username'])) ?>. To change your number, contact the office.</small></div>
  <div class="card"><h3>🎉 Coming up</h3><?php foreach ($events as $ev): ?><div class="cal-item"><div class="cal-date"><b><?= fdate($ev['start_date'], 'j') ?></b><small><?= fdate($ev['start_date'], 'M') ?></small></div><div><b><?= e($ev['title']) ?></b><div class="small muted"><?= e($ev['venue'] ?? '') ?><?= $ev['start_time'] ? ' · ' . e(substr($ev['start_time'], 0, 5)) : '' ?></div></div></div><?php endforeach; ?>
    <?php if (!$events): ?><p class="empty">Nothing scheduled.</p><?php endif; ?></div>
</div>

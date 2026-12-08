<div class="page-h"><div><h1>Messages & SMS</h1><p>Broadcasts to parents and staff. Sends to more than <?= (int) school('mass_approval_threshold', 20) ?> people need the headteacher’s approval.</p></div></div>
<nav class="tabs"><?php foreach (['compose' => 'Compose', 'history' => 'Sent & approvals', 'outbox' => 'Outbox', 'templates' => 'Templates'] as $k => $l): ?><a href="?tab=<?= $k ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'compose'): ?>
<?php if (!can('com.send')): ?><p class="empty card">You can view messages but not send them.</p><?php else: ?>
<div class="grid g2">
<form class="card stack" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="send">
  <div class="grid g2">
    <div class="field"><label for="ch">Channel</label><select id="ch" name="channel"><?= opt(['SMS', 'WhatsApp', 'Email', 'Portal'], 'SMS') ?></select></div>
    <div class="field"><label for="cat">Category</label><select id="cat" name="category"><?= opt(['General', 'Fees', 'Academic', 'Event', 'Emergency', 'PTA', 'Health'], 'General') ?></select></div>
    <div class="field"><label for="au">Audience</label><select id="au" name="audience"><?= opt(['all' => 'All parents', 'class' => 'Parents of a class', 'level' => 'Parents of a level', 'pupil' => 'One pupil’s parent', 'debtors' => 'Parents with balances', 'staff' => 'All staff'], $pupil ? 'pupil' : 'all') ?></select></div>
    <div class="field"><label for="cl">Class <span class="hint">if “class”</span></label><select id="cl" name="class_id"><?= opt($classes, '', 'id', 'name', '—') ?></select></div>
    <div class="field"><label for="lv">Level <span class="hint">if “level”</span></label><select id="lv" name="level_id"><?= opt($levels, '', 'id', 'name', '—') ?></select></div>
    <div class="field"><label>Pupil <span class="hint">if “one pupil”</span></label><?= pupil_select('pupil_id', $pupil ?: '', 'cp', false) ?></div>
  </div>
  <div class="field"><label for="sj">Subject <span class="hint">email / portal</span></label><input id="sj" name="subject"></div>
  <div class="field"><label class="req" for="bd">Message</label><textarea id="bd" name="body" rows="5" maxlength="459" required><?= e($tplBody) ?></textarea><span class="hint">SMS: up to 3 parts (459 characters). Placeholders like {name} are only filled in automatic messages.</span></div>
  <button class="btn pri">✉ Send</button>
</form>
<div class="card"><h3>Start from a template</h3><ul class="plain"><?php foreach ($templates as $t): ?><li><a href="?tab=compose&tpl=<?= e($t['tkey']) ?>"><?= e($t['name']) ?></a></li><?php endforeach; ?></ul></div>
</div>
<?php endif; ?>

<?php elseif ($tab === 'history'): ?>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Date</th><th>Channel</th><th>Audience</th><th>Message</th><th class="num">Recipients</th><th>By</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $m): ?><tr><td class="nowrap small"><?= fdt($m['created_at']) ?></td><td><?= e($m['channel']) ?></td><td class="small"><?= e($m['audience']) ?><?= $m['audience_ref'] ? ' #' . e($m['audience_ref']) : '' ?></td><td style="max-width:380px"><?= $m['subject'] ? '<b>' . e($m['subject']) . '</b><br>' : '' ?><span class="small"><?= e(mb_strimwidth($m['body'], 0, 160, '…')) ?></span></td><td class="num"><?= (int) $m['recipients'] ?></td><td class="small"><?= e($m['author'] ?? 'system') ?><?= $m['approver'] ? '<br>✓ ' . e($m['approver']) : '' ?></td><td><?= pill($m['status']) ?></td>
<td class="nowrap"><?php if ($m['status'] === 'Awaiting Approval' && can('com.approve')): ?><form method="post" action="<?= url('app/communication/' . $m['id']) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="approve"><input type="hidden" name="ok" value="1"><button class="btn sm green">Approve & send</button></form> <form method="post" action="<?= url('app/communication/' . $m['id']) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="approve"><input type="hidden" name="ok" value="0"><button class="btn sm bad">Reject</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="8" class="empty">No broadcasts yet.</td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'outbox'): ?>
<div class="alert alert-info">SMS driver: <b><?= e($driver) ?></b><?= $driver === 'log' ? ' — messages are kept here and marked Sent without contacting any provider. Set the Arkesel or Hubtel keys in config.local.php to deliver for real.' : '' ?> · Sent <?= (int) ($stats['Sent'] ?? 0) ?> · Queued <?= (int) ($stats['Queued'] ?? 0) ?> · Failed <?= (int) ($stats['Failed'] ?? 0) ?></div>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>When</th><th>Channel</th><th>To</th><th>Message</th><th>Status</th></tr></thead><tbody>
<?php foreach ($list as $o): ?><tr><td class="nowrap small"><?= fdt($o['created_at']) ?></td><td><?= e($o['channel']) ?></td><td class="small"><?= e($o['name'] ?? '') ?><br><span class="mono"><?= e($o['channel'] === 'Email' ? $o['recipient'] : phone_fmt($o['recipient'])) ?></span></td><td class="small" style="max-width:460px"><?= e($o['body']) ?></td><td><?= pill($o['status']) ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="5" class="empty">Outbox is empty.</td></tr><?php endif; ?></tbody></table></div></div>
<?= pager($pg) ?>

<?php else: ?>
<p class="muted">Automatic messages (absence alerts, receipts, admissions, results) use these templates. Placeholders in {braces} are filled in per recipient.</p>
<div class="grid g2"><?php foreach ($templates as $t): ?>
<form class="card stack" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="template"><input type="hidden" name="tkey" value="<?= e($t['tkey']) ?>">
  <h3 style="margin:0"><?= e($t['name']) ?> <span class="small muted mono"><?= e($t['tkey']) ?></span></h3>
  <textarea name="body" rows="3" aria-label="<?= e($t['name']) ?>" <?= can('com.approve') ? '' : 'readonly' ?>><?= e($t['body']) ?></textarea>
  <?php if (can('com.approve')): ?><button class="btn sm">Save</button><?php endif; ?></form>
<?php endforeach; ?></div>
<?php endif; ?>

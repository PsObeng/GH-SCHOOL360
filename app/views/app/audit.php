<div class="page-h"><div><h1>Audit trail</h1><p><?= number_format($total) ?> event(s). Every change is chained with SHA-256, so editing or deleting a past record breaks the chain.</p></div>
<a class="btn" href="?verify=1">🔒 Verify chain integrity</a></div>
<?php if ($chain): ?><?= $chain[0] ? '<div class="alert alert-ok">✓ Chain intact — ' . number_format($chain[1]) . ' events verified.</div>' : '<div class="alert alert-error">✕ Chain broken at event #' . (int) $chain[2] . ' (after ' . number_format($chain[1]) . ' valid events). Records may have been altered outside the application — investigate.</div>' ?><?php endif; ?>
<form class="filters" method="get">
  <div class="field"><label for="aq">Search</label><input id="aq" type="search" name="q" value="<?= e($q) ?>" placeholder="User, record id or reason"></div>
  <div class="field"><label for="ae">Record type</label><select id="ae" name="entity" data-autosubmit><?= opt($entities, $ent, 'id', 'name', 'All') ?></select></div>
  <div class="field"><label for="aa">Action</label><select id="aa" name="action" data-autosubmit><?= opt($actions, $act, 'id', 'name', 'All') ?></select></div>
  <button class="btn">Filter</button>
</form>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>#</th><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Change</th><th>Reason</th></tr></thead><tbody>
<?php foreach ($list as $a): ?><tr><td class="mono small"><?= (int) $a['id'] ?></td><td class="nowrap small"><?= fdt($a['occurred_at']) ?></td><td class="small"><?= e($a['actor']) ?></td><td><span class="pill pill-neutral"><?= e($a['action']) ?></span></td><td class="small"><?= e($a['entity']) ?><?= $a['entity_id'] !== null ? ' #' . e($a['entity_id']) : '' ?></td>
<td class="small mono" style="max-width:380px;word-break:break-word"><?= $a['before_json'] ? '<span style="color:var(--bad)">− ' . e(mb_strimwidth($a['before_json'], 0, 160, '…')) . '</span><br>' : '' ?><?= $a['after_json'] ? '<span style="color:var(--ok)">+ ' . e(mb_strimwidth($a['after_json'], 0, 160, '…')) . '</span>' : '' ?></td><td class="small"><?= e($a['reason'] ?? '') ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="7" class="empty">No events match.</td></tr><?php endif; ?></tbody></table></div></div>
<?= pager($pg) ?>

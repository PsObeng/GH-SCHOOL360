<div class="page-h"><div><h1>Parents &amp; guardians</h1><p><?= number_format($pg['total']) ?> guardian(s). Matched by phone number, so siblings share one parent record and one portal login.</p></div></div>
<form class="filters" method="get"><div class="field"><label for="gq2">Search</label><input id="gq2" type="search" name="q" value="<?= e($q) ?>" placeholder="Name or phone"></div><button class="btn">Search</button></form>
<div class="card flush"><div class="tablewrap"><table class="t">
<thead><tr><th>Guardian</th><th>Phone</th><th>Occupation</th><th>Children</th><th>Prefers</th><th>Portal</th></tr></thead><tbody>
<?php foreach ($list as $g): ?><tr><td><a href="<?= url('app/guardians/' . $g['id']) ?>"><b><?= e($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name']) ?></b></a></td><td class="nowrap"><?= e(phone_fmt($g['phone'])) ?></td><td><?= e($g['occupation']) ?></td><td><?= (int) $g['kids'] ?> <span class="small muted"><?= e($g['names']) ?></span></td><td><?= e($g['prefers']) ?></td><td><?= $g['has_portal'] ? pill('Active') : '<span class="muted small">none</span>' ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="6" class="empty">No guardians found.</td></tr><?php endif; ?>
</tbody></table></div></div><?= pager($pg) ?>

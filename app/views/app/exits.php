<div class="page-h"><div><h1>Transfers &amp; exits</h1><p>Every exit goes through four clearances (academic, finance, library, school property) before the headteacher approves.</p></div></div>
<div class="dlg" id="dlg-exit" hidden role="dialog" aria-modal="true" aria-labelledby="dlg-exit-t" data-add="＋ Open exit request" <?= input('pupil') ? 'data-open' : '' ?>><form class="box" method="post"><?= csrf_field() ?><div class="mh"><b id="dlg-exit-t">Open an exit request</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div><div class="mb"><input type="hidden" name="do" value="create">
  <div class="grid g4">
    <div class="field" style="grid-column:span 2"><label class="req">Pupil</label><select name="pupil_id" required><?= opt($pupils, input('pupil'), 'id', 'name', 'Choose pupil…') ?></select></div>
    <div class="field"><label>Type</label><select name="type"><?= opt(['Transfer', 'Withdrawal'], 'Transfer') ?></select></div>
    <div class="field"><label>Leaving date</label><input type="date" name="exit_date" value="<?= today() ?>"></div>
    <div class="field" style="grid-column:span 2"><label class="req">Reason</label><input name="reason" required placeholder="e.g. family relocating to Kumasi"></div>
    <div class="field" style="grid-column:span 2"><label>Destination school</label><input name="destination"></div>
  </div></div><div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">Open request</button></div></form></div>
<div class="card flush"><div class="tablewrap"><table class="t"><thead><tr><th>Pupil</th><th>Type</th><th>Date</th><th>Clearances</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $e): ?><tr>
  <td><a href="<?= url('app/pupils/' . $e['pupil_id']) ?>"><b><?= e($e['first_name'] . ' ' . $e['last_name']) ?></b></a><br><span class="small muted"><?= e($e['pupil_no'] . ' · ' . $e['class_name']) ?></span></td>
  <td><?= e($e['type']) ?><br><span class="small muted"><?= e($e['reason']) ?><?= $e['destination'] ? ' → ' . e($e['destination']) : '' ?></span></td><td><?= fdate($e['exit_date']) ?></td>
  <td><?php foreach (['academic', 'finance', 'library', 'assets'] as $k): ?>
    <?php if ($e['clr_' . $k]): ?><span class="pill pill-ok">✓ <?= $k ?></span>
    <?php elseif ($e['status'] === 'Clearance'): ?><form method="post" action="<?= url('app/exits/' . $e['id']) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="clear"><input type="hidden" name="key" value="<?= $k ?>">
      <?php if ($k === 'finance' && $e['checks']['balance'] > 0): ?><span class="small" style="color:var(--bad)">owes <?= ghs($e['checks']['balance']) ?></span><?php if (can('fin.approve')): ?> <label class="check small" style="display:inline-flex"><input type="checkbox" name="waive" value="1"> waive</label><?php endif; endif; ?>
      <?php if ($k === 'library' && $e['checks']['loans']): ?><span class="small" style="color:var(--bad)"><?= $e['checks']['loans'] ?> book(s) out</span><?php endif; ?>
      <button class="btn sm">Clear <?= $k ?></button></form>
    <?php else: ?><span class="pill pill-neutral">• <?= $k ?></span><?php endif; ?>
  <?php endforeach; ?></td>
  <td><?= pill($e['status']) ?><?= $e['cert_no'] ? '<br><span class="small mono">' . e($e['cert_no']) . '</span>' : '' ?></td>
  <td class="nowrap"><?php if ($e['status'] === 'Clearance'): ?>
    <?php if (can('pro.decide')): ?><form method="post" action="<?= url('app/exits/' . $e['id']) ?>" class="inline-form" data-confirm="Approve this exit? The pupil becomes <?= $e['type'] === 'Transfer' ? 'Transferred' : 'Withdrawn' ?> and portal access closes."><?= csrf_field() ?><input type="hidden" name="do" value="approve"><button class="btn sm green">Approve</button></form><?php endif; ?>
    <form method="post" action="<?= url('app/exits/' . $e['id']) ?>" class="inline-form" data-confirm="Cancel this exit request?"><?= csrf_field() ?><input type="hidden" name="do" value="cancel"><button class="btn sm ghost">Cancel</button></form>
  <?php elseif ($e['status'] === 'Completed'): ?><a class="btn sm" href="<?= url('print/transfer/' . $e['id']) ?>">Certificate</a><?php endif; ?></td>
</tr><?php endforeach; if (!$list): ?><tr><td colspan="6" class="empty">No exit requests.</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="doc">
  <?php $docTitle = 'Statement of Account'; require __DIR__ . '/_head.php'; ?>
  <div class="grid-2" style="margin-bottom:10px">
    <div>Pupil: <b><?= e(pupil_name($p)) ?></b> (<?= e($p['pupil_no']) ?>)</div><div>Class: <b><?= e($p['class_name'] ?? '') ?></b></div>
    <div>Parent/guardian: <b><?= $g ? e($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name']) : '—' ?></b></div><div>Date: <b><?= fdate(today()) ?></b></div>
  </div>
  <table class="t" style="width:100%"><thead><tr><th>Date</th><th>Reference</th><th>Details</th><th style="text-align:right">Charges</th><th style="text-align:right">Payments</th><th style="text-align:right">Balance</th></tr></thead><tbody>
  <?php $bal = 0; foreach ($lines as $l): $bal += $l['dr'] - $l['cr']; ?><tr><td class="nowrap"><?= fdate($l['date']) ?></td><td class="mono"><?= e($l['ref']) ?></td><td><?= e($l['desc']) ?></td><td style="text-align:right"><?= $l['dr'] ? number_format($l['dr'] / 100, 2) : '' ?></td><td style="text-align:right"><?= $l['cr'] ? number_format($l['cr'] / 100, 2) : '' ?></td><td style="text-align:right"><?= number_format($bal / 100, 2) ?></td></tr><?php endforeach; ?>
  <?php if (!$lines): ?><tr><td colspan="6">No transactions.</td></tr><?php endif; ?>
  <tr><th colspan="5" style="text-align:right"><?= $bal >= 0 ? 'Balance due' : 'Credit balance' ?></th><th style="text-align:right">GH₵ <?= number_format(abs($bal) / 100, 2) ?></th></tr></tbody></table>
  <p class="small" style="margin-top:12px">Pending MoMo/bank payments appear once verified. Queries: <?= e(school('phone')) ?>.</p>
</div>

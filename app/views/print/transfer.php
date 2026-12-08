<div class="doc">
  <?php $docTitle = $e['type'] === 'Transfer' ? 'Transfer Certificate' : 'Leaving Certificate'; require __DIR__ . '/_head.php'; ?>
  <p style="text-align:right">Certificate no.: <b class="mono"><?= e($e['cert_no']) ?></b></p>
  <p style="line-height:2">This is to certify that <b><?= e(pupil_name($e)) ?></b> (<?= $e['sex'] === 'F' ? 'female' : 'male' ?>), Pupil ID <b><?= e($e['pupil_no']) ?></b>, born on <b><?= fdate($e['dob']) ?></b>, was a pupil of this school from <b><?= fdate($e['admitted_on']) ?></b> to <b><?= fdate($e['exit_date']) ?></b>, and was last in <b><?= e($e['class_name'] ?? '') ?></b>.</p>
  <div class="grid-2">
    <div>Reason for leaving: <b><?= e($e['reason']) ?></b></div><div><?= $e['destination'] ? 'Transferring to: <b>' . e($e['destination']) . '</b>' : '' ?></div>
    <div>Attendance record: <b><?= $att['pct'] !== null ? $att['pct'] . '%' : '—' ?></b></div><div>Last report: <b><?= $last ? e($last['year'] . ' ' . $last['term']) . ' — average ' . e($last['average'] ?? '—') . '%' : '—' ?></b></div>
    <div>Conduct: <b><?= e($last['conduct'] ?? 'Good') ?></b></div><div>Fees: <b><?= $e['balance_waived'] ? 'Balance waived' : 'Cleared' ?></b></div>
  </div>
  <p style="margin-top:14px">All clearances (academic, finance, library and school property) have been completed. We wish the pupil every success.</p>
  <div class="sign"><div><?= e(school('head_name')) ?><br>Headteacher</div><div>School stamp &amp; date</div></div>
</div>

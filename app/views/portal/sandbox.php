<div class="phead"><h1>Confirm payment</h1><p class="sub">Mobile Money · ref <?= e($p['reference']) ?></p></div>
<div class="card stack center" style="max-width:520px">
  <h3>📱 Mobile Money</h3>
  <?php if ($p['status'] === 'Pending'): ?>
  <div class="alert alert-info">Sandbox — this screen stands in for the approval prompt your network sends to <b><?= e(phone_fmt($p['payer_phone'] ?? '')) ?></b>. No money moves in demonstration mode.</div>
  <p style="font-size:1.6rem;margin:6px 0"><b><?= ghs($p['amount_p']) ?></b></p>
  <p><?= e(school('school_name')) ?> · school fees for <?= e($p['first_name']) ?><br><span class="small muted">via <?= e($p['method']) ?> · ref <?= e($p['reference']) ?></span></p>
  <form method="post" class="row" style="justify-content:center"><?= csrf_field() ?>
    <button class="btn green" name="decision" value="approve">✓ Approve payment</button>
    <button class="btn bad" name="decision" value="decline">✕ Decline</button>
  </form>
  <?php else: ?>
  <p>This payment is <?= pill($p['status']) ?>.</p>
  <p><a class="btn pri" href="<?= url('portal/child/' . $p['pupil_id'] . '?tab=fees') ?>">Back to fees</a></p>
  <?php endif; ?>
</div>

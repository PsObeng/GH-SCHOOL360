<div class="doc" style="max-width:560px">
  <?php $docTitle = $p['kind'] === 'refund' ? 'Refund Voucher' : 'Official Receipt'; require __DIR__ . '/_head.php'; ?>
  <?php if (!in_array($p['status'], Finance::OK, true)): ?><p style="text-align:center;color:#a00;font-weight:800;font-size:16px"><?= e(strtoupper($p['status'])) ?><?= $p['status'] === 'Pending' ? ' — awaiting verification' : '' ?></p><?php endif; ?>
  <div class="grid-2">
    <div>Receipt no.: <b class="mono"><?= e($p['receipt_no']) ?></b></div><div>Date: <b><?= fdate($p['pay_date']) ?></b></div>
    <div>Pupil: <b><?= e(pupil_name($p)) ?></b></div><div>Pupil ID: <b><?= e($p['pupil_no']) ?></b></div>
    <div>Class: <b><?= e($p['class_name'] ?? '') ?></b></div><div>Invoice: <b><?= e($p['invoice_no'] ?? '—') ?></b></div>
    <div>Received from: <b><?= e($p['payer'] ?: '—') ?></b></div><div>Method: <b><?= e($p['method']) ?></b></div>
    <?php if ($p['reference']): ?><div>Reference: <b class="mono"><?= e($p['reference']) ?></b></div><div></div><?php endif; ?>
  </div>
  <p style="font-size:22px;text-align:center;margin:18px 0;border:2px solid #6b1226;padding:10px"><?= $p['kind'] === 'refund' ? 'Refunded' : 'Amount received' ?>: <b><?= ghs($p['amount_p']) ?></b></p>
  <p style="text-align:center">Balance outstanding after this payment: <b><?= $balance > 0 ? ghs($balance) : ($balance < 0 ? 'CR ' . ghs(-$balance) : 'GH₵ 0.00 — fully paid') ?></b></p>
  <div class="sign"><div><?= $p['channel'] === 'Portal' ? 'Online — parent portal (' . e($p['method']) . ')' : e($p['cashier'] ?? '') ?><br>Received by</div><div>Bursar’s stamp</div></div>
  <p class="small" style="text-align:center;margin-top:14px">Keep this receipt. Fees once paid are not refundable except as set out in the school’s fee policy.</p>
</div>

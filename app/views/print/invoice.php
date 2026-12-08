<div class="doc">
  <?php $docTitle = 'Fee Invoice — ' . $term; require __DIR__ . '/_head.php'; ?>
  <?php if ($i['status'] === 'Cancelled'): ?><p style="text-align:center;color:#a00;font-weight:800">CANCELLED — <?= e($i['cancel_reason']) ?></p><?php endif; ?>
  <div class="grid-2" style="margin-bottom:10px">
    <div>Invoice no.: <b class="mono"><?= e($i['invoice_no']) ?></b></div><div>Issued: <b><?= fdate($i['issued_on']) ?></b> · Due: <b><?= fdate($i['due_on']) ?></b></div>
    <div>Pupil: <b><?= e(pupil_name($i)) ?></b> (<?= e($i['pupil_no']) ?>)</div><div>Class: <b><?= e($i['class_name'] ?? '') ?></b></div>
    <div>Bill to: <b><?= $g ? e($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name']) : '—' ?></b></div><div>Phone: <b><?= e(phone_fmt($g['phone'] ?? '')) ?></b></div>
  </div>
  <table class="t" style="width:100%"><thead><tr><th>#</th><th>Item</th><th>Category</th><th style="text-align:right">Amount (GH₵)</th></tr></thead><tbody>
  <?php foreach ($items as $k => $it): ?><tr><td><?= $k + 1 ?></td><td><?= e($it['description']) ?></td><td><?= e($it['category']) ?></td><td style="text-align:right"><?= number_format($it['amount_p'] / 100, 2) ?></td></tr><?php endforeach; ?>
  <?php if ($i['discount_p']): ?><tr><td></td><td colspan="2">Less: scholarship / sibling discount</td><td style="text-align:right">(<?= number_format($i['discount_p'] / 100, 2) ?>)</td></tr><?php endif; ?>
  <tr><th colspan="3" style="text-align:right">Total</th><th style="text-align:right"><?= number_format($total / 100, 2) ?></th></tr>
  <tr><td colspan="3" style="text-align:right">Paid to date</td><td style="text-align:right"><?= number_format($paid / 100, 2) ?></td></tr>
  <tr><th colspan="3" style="text-align:right">Balance due</th><th style="text-align:right"><?= number_format(($total - $paid) / 100, 2) ?></th></tr>
  </tbody></table>
  <h3 style="margin-top:16px">How to pay</h3>
  <ul><li><b>Mobile Money:</b> <?= e(school('momo_merchant')) ?> — use reference <b class="mono"><?= e($i['pupil_no']) ?></b>, or pay on the parent portal.</li><li><b>Bank:</b> <?= e(school('bank_details')) ?> — write the pupil ID on the slip.</li><li><b>Cash:</b> at the bursary, Monday–Friday, 7:30 am – 3:00 pm. Always collect an official receipt.</li></ul>
</div>

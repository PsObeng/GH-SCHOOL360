<section class="page-hero"><div class="wrap"><h1>School fees</h1><p><?= $term ? e($term['year_name'] . ' · ' . $term['name']) : '' ?> — termly fees in Ghana cedis (GH₵).</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap">
  <?php if (!$table): ?><p class="muted">The fee schedule will be published soon.</p><?php else: ?>
  <div class="card flush"><div class="tablewrap"><table class="t">
    <thead><tr><th>Class</th><th>What is included</th><th class="num">Term fees</th></tr></thead>
    <tbody>
    <?php foreach ($table as $r): if (!$r['items']) continue; ?>
      <tr><td><b><?= e($r['level']['name']) ?></b></td>
        <td class="small"><?= e(implode(' · ', array_map(fn($i) => $i['name'] . ' ' . ghs($i['amount_p'], false), array_filter($r['items'], fn($i) => !$i['optional'])))) ?></td>
        <td class="num"><b><?= ghs($r['core']) ?></b></td></tr>
    <?php endforeach; ?>
    </tbody></table></div></div>
  <div class="grid g2" style="margin-top:16px">
    <div class="card"><h3>Optional / one-time charges</h3><ul>
      <?php $seen = []; foreach ($table as $r) foreach ($r['items'] as $i) if ($i['optional'] && !isset($seen[$i['name']])) { $seen[$i['name']] = 1; echo '<li>' . e($i['name']) . ' — ' . ($i['category'] === 'Transport' ? 'from ' . ghs((int) val('SELECT MIN(fee_p) FROM routes WHERE active=1') ?: $i['amount_p']) : ghs($i['amount_p'])) . '</li>'; } ?>
    </ul><p class="small muted">Sibling discount: <?= (float) school('sibling_discount_pct', 5) ?>% off tuition for the second and later children.</p></div>
    <div class="card"><h3>How to pay</h3>
      <ul><li><b>Mobile Money</b> — pay from the parent portal (MTN MoMo, Telecel Cash, AT Money); receipt by SMS.</li>
      <li><b>At the bursary</b> — cash, cheque or bank-deposit slip, Mon–Fri 7:30am–3:30pm.</li>
      <li><b>Bank</b> — <?= e(school('bank_details')) ?>. Quote the pupil ID as reference.</li></ul>
      <p class="small muted">Fees for this term are due by <?= $term ? fdate($term['fee_due']) : '—' ?>. Always collect an official receipt.</p></div>
  </div>
  <?php endif; ?>
</div></section>

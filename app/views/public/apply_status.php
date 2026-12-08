<section class="page-hero"><div class="wrap"><h1>Application status</h1><p>Enter your reference (e.g. ADM/<?= date('Y') ?>/0012) and the phone number used on the form.</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap" style="max-width:760px">
  <?php if (!$a): ?>
  <form class="card" method="get">
    <?php if ($err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endif; ?>
    <div class="grid g2">
      <div class="field"><label for="ref">Reference number</label><input id="ref" name="ref" value="<?= e($ref) ?>" required></div>
      <div class="field"><label for="phone">Parent phone</label><input id="phone" name="phone" type="tel" required></div>
    </div>
    <button class="btn pri">Check status</button>
  </form>
  <?php else: ?>
  <?php if (($_SESSION['applied'] ?? '') === $a['ref']): ?><div class="alert alert-ok" role="status">Application received. Keep your reference <b><?= e($a['ref']) ?></b> — an SMS confirmation has been sent to <?= e(phone_fmt($a['g_phone'])) ?>.</div><?php endif; ?>
  <div class="card">
    <div class="row between"><h2 style="margin:0"><?= e($a['first_name'] . ' ' . $a['last_name']) ?></h2><?= pill($a['status']) ?></div>
    <p class="muted">Reference <b><?= e($a['ref']) ?></b> · applying for <?= e($a['level_name']) ?> · submitted <?= fdate($a['created_at']) ?></p>
    <ol class="steps"><?php $i = array_search($a['status'], Admissions::STATES, true); foreach (Admissions::STATES as $k => $s): ?><li class="<?= $i !== false && $k < $i ? 'done' : ($k === $i ? 'now' : '') ?>"><?= e($s) ?></li><?php endforeach; ?></ol>
    <?php if ($a['interview_at'] && $a['status'] === 'Interview Scheduled'): ?><div class="alert alert-info">Assessment/interview: <b><?= fdt($a['interview_at']) ?></b> at the school office. Bring the original documents.</div><?php endif; ?>
    <?php if ($miss = Admissions::missingDocs($a)): ?><p><b>Documents still needed:</b> <?= e(implode(', ', $miss)) ?></p><?php endif; ?>
    <h3>History</h3>
    <ul class="timeline"><?php foreach ($hist as $h): ?><li><b><?= e($h['status']) ?></b> <span class="small muted"><?= fdt($h['at']) ?></span><?php if ($h['note'] && $h['status'] !== 'Submitted'): ?><br><span class="small"><?= e($h['note']) ?></span><?php endif; ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>
</div></section>

<section class="page-hero"><div class="wrap"><h1>Verify a report card</h1><p>Every report card issued by <?= e(school('school_short')) ?> carries a 10-character verification code.</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap" style="max-width:640px">
  <form class="card" method="get">
    <div class="field"><label for="code">Verification code</label><input id="code" name="code" value="<?= e($code) ?>" maxlength="12" autocomplete="off" style="text-transform:uppercase;letter-spacing:.15em" required></div>
    <button class="btn pri">Verify</button>
  </form>
  <?php if ($tried && $card): ?>
    <div class="card" style="margin-top:16px;border-color:var(--ok)"><p><?= pill('Valid') ?></p>
      <dl class="kv"><dt>Pupil</dt><dd><?= e($card['first_name'] . ' ' . mb_substr($card['last_name'], 0, 1) . '.') ?> (<?= e($card['pupil_no']) ?>)</dd><dt>Class</dt><dd><?= e($card['class_name']) ?></dd><dt>Term</dt><dd><?= e(term_name((int) $card['term_id'])) ?></dd><dt>Average</dt><dd><?= $card['average'] !== null ? e($card['average']) : '—' ?></dd><dt>Issued</dt><dd><?= fdate($card['published_at']) ?></dd></dl>
      <p class="small muted" style="margin:10px 0 0">Compare these details with the paper card. Any difference means the card was altered.</p></div>
  <?php elseif ($tried): ?>
    <div class="alert alert-error" role="alert" style="margin-top:16px">No published report card matches that code. Check the code or contact the school office.</div>
  <?php endif; ?>
</div></section>

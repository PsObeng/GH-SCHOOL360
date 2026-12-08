<section class="page-hero"><div class="wrap"><h1>News &amp; notices</h1><p>Announcements from the school office.</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap">
  <div class="grid g3">
  <?php foreach ($posts as $p): ?>
    <a class="post-card" href="<?= url('news/' . $p['slug']) ?>"><time><?= fdate($p['published_at']) ?> · <?= e($p['category']) ?></time><h3 style="margin:6px 0"><?= e($p['title']) ?></h3><p class="muted" style="margin:0"><?= e($p['summary']) ?></p></a>
  <?php endforeach; ?>
  </div>
  <?php if (!$posts): ?><p class="muted">No news yet.</p><?php endif; ?>
  <?= pager($pg) ?>
</div></section>

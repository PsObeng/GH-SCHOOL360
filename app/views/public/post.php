<section class="page-hero"><div class="wrap"><p class="small"><a href="<?= url('news') ?>" style="color:#fff">← News</a></p><h1><?= e($p['title']) ?></h1><p><?= fdate($p['published_at']) ?> · <?= e($p['category']) ?></p></div><div class="kente"></div></section>
<section class="section"><div class="wrap" style="max-width:760px">
  <article class="card" style="font-size:1.03rem"><?php foreach (preg_split('/\R{2,}/', trim($p['body'])) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></article>
</div></section>

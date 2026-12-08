<div class="doc-h">
  <img class="crest" src="<?= asset('img/crest.svg') ?>" alt="">
  <div class="sch"><b><?= e(school('school_name')) ?></b><?= e(school('address')) ?> · <?= e(school('district')) ?>, <?= e(school('region')) ?><br>Tel: <?= e(school('phone')) ?> · <?= e(school('email')) ?><?= school('gps') ? ' · GPS: ' . e(school('gps')) : '' ?><br><i><?= e(school('motto')) ?></i></div>
  <div style="width:64px"></div>
</div>
<h1 style="text-align:center;letter-spacing:.06em;margin-bottom:10px"><?= e($docTitle) ?></h1>

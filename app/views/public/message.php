<div class="wrap" style="max-width:640px;padding:50px 20px"><div class="card center">
  <h1><?= e($title) ?></h1><p class="muted"><?= e($msg) ?></p>
  <?php if (!empty($detail)): ?><pre class="small" style="text-align:left;white-space:pre-wrap;background:var(--panel-2);padding:10px;border-radius:8px"><?= e($detail) ?></pre><?php endif; ?>
  <p><a class="btn pri" href="<?= url('') ?>">Go to the home page</a></p>
</div></div>

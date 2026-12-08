<div class="phead"><h1>Change password</h1><p class="sub">Your account · <?= e(current_user()['name'] ?? '') ?></p></div>
<div class="card" style="max-width:520px">
  <h3>🔑 New password</h3>
  <?php if ($must): ?><div class="alert alert-info">For your security, please replace the temporary password you were given.</div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="current">Current password</label><input id="current" name="current" type="password" autocomplete="current-password" required></div>
    <div class="field"><label for="new">New password <span class="hint">at least 8 characters, letters and numbers</span></label><input id="new" name="new" type="password" autocomplete="new-password" minlength="8" required></div>
    <div class="field"><label for="confirm">Confirm new password</label><input id="confirm" name="confirm" type="password" autocomplete="new-password" required></div>
    <button class="btn pri">Save password</button>
  </form>
</div>

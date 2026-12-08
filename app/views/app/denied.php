<div class="card center" style="max-width:560px;margin:40px auto">
  <h1>Access denied</h1>
  <p class="muted">Your role does not include this permission (<code><?= e($perm) ?></code>). The attempt has been recorded. If you need access, ask the headteacher or system administrator.</p>
  <a class="btn pri" href="<?= url(is_staff_role(current_user()['role']) ? 'app' : 'portal') ?>">Back to start</a>
</div>

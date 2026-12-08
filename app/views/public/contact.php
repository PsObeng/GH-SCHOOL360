<section class="page-hero"><div class="wrap"><h1>Contact us</h1><p>We reply within one working day.</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap grid g2">
  <form class="card" method="post" novalidate>
    <?= csrf_field() ?>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
    <div class="sr"><label for="website">Leave blank</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
    <div class="field"><label class="req" for="name">Your name</label><input id="name" name="name" value="<?= e($v['name'] ?? '') ?>" required></div>
    <div class="grid g2"><div class="field"><label for="phone">Phone</label><input id="phone" name="phone" type="tel" value="<?= e($v['phone'] ?? '') ?>"></div><div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= e($v['email'] ?? '') ?>"></div></div>
    <div class="field"><label for="topic">Topic</label><select id="topic" name="topic"><?= opt(['Admissions', 'Fees & payments', 'Academics', 'Transport', 'Visit the school', 'Other'], $v['topic'] ?? 'Admissions') ?></select></div>
    <div class="field"><label class="req" for="message">Message</label><textarea id="message" name="message" required><?= e($v['message'] ?? '') ?></textarea></div>
    <button class="btn pri">Send message</button>
  </form>
  <div class="card"><h3>Visit or call</h3>
    <dl class="kv"><dt>Address</dt><dd><?= e(school('address')) ?></dd><dt>GhanaPost GPS</dt><dd><?= e(school('gps')) ?></dd><dt>Phone</dt><dd><?= e(school('phone')) ?></dd><dt>Email</dt><dd><?= e(school('email')) ?></dd><dt>Office hours</dt><dd>Mon–Fri, 7:00am – 4:30pm</dd></dl>
    <p class="small muted" style="margin-top:14px">For urgent matters about a pupil during school hours, call the office directly.</p>
  </div>
</div></section>

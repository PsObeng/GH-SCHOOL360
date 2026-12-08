<?php $f = fn($k, $d = '') => e($v[$k] ?? $d); ?>
<section class="page-hero"><div class="wrap"><h1>Online application</h1><p>Fields marked * are required. It takes about 10 minutes.</p></div><div class="kente"></div></section>
<section class="section"><div class="wrap" style="max-width:900px">
  <?php if ($errors): ?><div class="alert alert-error" role="alert"><b>Please fix the following:</b><ul style="margin:6px 0 0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="sr"><label for="website">Leave blank</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
    <fieldset><legend>About the child</legend>
      <div class="grid g3">
        <div class="field"><label class="req" for="first_name">First name</label><input id="first_name" name="first_name" value="<?= $f('first_name') ?>" required autocomplete="off"></div>
        <div class="field"><label for="other_names">Other names</label><input id="other_names" name="other_names" value="<?= $f('other_names') ?>"></div>
        <div class="field"><label class="req" for="last_name">Surname</label><input id="last_name" name="last_name" value="<?= $f('last_name') ?>" required></div>
        <div class="field"><label class="req" for="dob">Date of birth</label><input type="date" id="dob" name="dob" value="<?= $f('dob') ?>" max="<?= today() ?>" required></div>
        <div class="field"><label class="req" for="sex">Sex</label><select id="sex" name="sex" required><?= opt(['M' => 'Male', 'F' => 'Female'], $v['sex'] ?? '', 'id', 'name', 'Choose…') ?></select></div>
        <div class="field"><label class="req" for="level_id">Class applying for</label><select id="level_id" name="level_id" required><?= opt($levels, $v['level_id'] ?? '', 'id', 'name', 'Choose…') ?></select></div>
        <div class="field"><label for="prev_school">Previous school</label><input id="prev_school" name="prev_school" value="<?= $f('prev_school') ?>"></div>
        <div class="field"><label for="allergies">Allergies / medical needs</label><input id="allergies" name="allergies" value="<?= $f('allergies') ?>"></div>
        <div class="field"><label for="gps">GhanaPost GPS <span class="hint">e.g. BT-0045-1234</span></label><input id="gps" name="gps" value="<?= $f('gps') ?>"></div>
      </div>
      <div class="field"><label for="address">Residential address</label><input id="address" name="address" value="<?= $f('address') ?>"></div>
    </fieldset>
    <fieldset><legend>Parent / guardian</legend>
      <div class="grid g3">
        <div class="field"><label for="g_title">Title</label><select id="g_title" name="g_title"><?= opt(['Mr.', 'Mrs.', 'Ms.', 'Dr.', 'Rev.', 'Alhaji', 'Hajia', 'Nana'], $v['g_title'] ?? 'Mr.') ?></select></div>
        <div class="field"><label class="req" for="g_first_name">First name</label><input id="g_first_name" name="g_first_name" value="<?= $f('g_first_name') ?>" required></div>
        <div class="field"><label class="req" for="g_last_name">Surname</label><input id="g_last_name" name="g_last_name" value="<?= $f('g_last_name') ?>" required></div>
        <div class="field"><label class="req" for="g_phone">Mobile number <span class="hint">MoMo-registered preferred</span></label><input type="tel" id="g_phone" name="g_phone" value="<?= $f('g_phone') ?>" inputmode="tel" placeholder="024 123 4567" required></div>
        <div class="field"><label for="g_email">Email</label><input type="email" id="g_email" name="g_email" value="<?= $f('g_email') ?>"></div>
        <div class="field"><label for="g_relation">Relationship</label><select id="g_relation" name="g_relation"><?= opt(['Father', 'Mother', 'Guardian', 'Grandparent', 'Uncle', 'Aunt', 'Sibling'], $v['g_relation'] ?? 'Father') ?></select></div>
        <div class="field"><label for="g_occupation">Occupation</label><input id="g_occupation" name="g_occupation" value="<?= $f('g_occupation') ?>"></div>
      </div>
    </fieldset>
    <fieldset><legend>Documents you will bring</legend>
      <p class="small muted">Tick what you already have. Originals are checked at the office.</p>
      <?php foreach (array_unique(array_merge(...array_values(Admissions::DOCS))) as $d): ?>
        <label class="check"><input type="checkbox" name="docs[]" value="<?= e($d) ?>" <?= in_array($d, (array) ($v['docs'] ?? []), true) ? 'checked' : '' ?>> <?= e($d) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <label class="check"><input type="checkbox" name="consent" value="1" <?= !empty($v['consent']) ? 'checked' : '' ?> required> <span>I confirm the information is true, and I consent to the school processing this data for admission purposes under the Data Protection Act, 2012 (Act 843). See the <a href="<?= url('privacy') ?>">privacy notice</a>.</span></label>
    <p style="margin-top:16px"><button class="btn pri">Submit application</button></p>
  </form>
</div></section>

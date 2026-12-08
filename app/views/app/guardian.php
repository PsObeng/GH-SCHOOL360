<?= profile_head(['back' => 'app/guardians', 'backLabel' => 'Parents & guardians', 'initials' => initials($g['first_name'] . ' ' . $g['last_name']), 'pav' => avatar_uri($g['first_name'] . ' ' . $g['last_name'], $g['sex'] ?? null, 'g' . $g['id']), 'female' => ($g['sex'] ?? '') === 'F',
    'title' => trim($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name']), 'badges' => $portal ? pill('Active') . ' ' : '',
    'idpill' => '☎ ' . phone_fmt($g['phone']) . ' · ' . count($kids) . ' child' . (count($kids) === 1 ? '' : 'ren') . ' · prefers ' . $g['prefers'],
    'actions' => can('grd.edit') ? '<form method="post" data-confirm="Send portal login details to ' . e(phone_fmt($g['phone'])) . ' by SMS? Any existing password is replaced.">' . csrf_field() . '<input type="hidden" name="do" value="portal"><button class="btn">' . ($portal ? '🔑 Reset portal password' : '🔑 Create portal access') . '</button></form>' : '']) ?>
<div class="grid g2">
  <div class="card"><div class="cardh"><h2>Details</h2><?= can('grd.edit') ? edit_btn('dlg-guardian') : '' ?></div>
    <?= kv_list(['Name' => e(trim($g['title'] . ' ' . $g['first_name'] . ' ' . $g['last_name'])), 'Prefers' => e($g['prefers']), 'Phone' => '<a href="tel:' . e($g['phone']) . '">' . e(phone_fmt($g['phone'])) . '</a>',
      'Alt. phone' => $g['alt_phone'] ? e(phone_fmt($g['alt_phone'])) : '', 'Email' => e($g['email']), 'Occupation' => e($g['occupation']), 'Date of birth' => !empty($g['dob']) ? fdate($g['dob']) : '', '*Address' => e($g['address'])]) ?>
  </div>
  <?php if (can('grd.edit')) { ob_start(); ?><input type="hidden" name="do" value="save">
    <div class="grid g3">
      <div class="field"><label>Title</label><select name="title"><?= opt(['Mr.', 'Mrs.', 'Ms.', 'Dr.', 'Rev.', 'Alhaji', 'Hajia', 'Nana', 'Madam'], $g['title']) ?></select></div>
      <div class="field"><label>First name</label><input name="first_name" value="<?= e($g['first_name']) ?>"></div><div class="field"><label>Surname</label><input name="last_name" value="<?= e($g['last_name']) ?>"></div>
      <div class="field"><label>Phone</label><input name="phone" value="<?= e($g['phone']) ?>"></div><div class="field"><label>Alt. phone</label><input name="alt_phone" value="<?= e($g['alt_phone']) ?>"></div><div class="field"><label>Email</label><input name="email" value="<?= e($g['email']) ?>"></div>
      <div class="field"><label>Occupation</label><input name="occupation" value="<?= e($g['occupation']) ?>"></div><div class="field"><label>Prefers</label><select name="prefers"><?= opt(['SMS', 'WhatsApp', 'Email'], $g['prefers']) ?></select></div><div class="field"><label>Date of birth <span class="hint">for birthday wishes</span></label><input type="date" name="dob" max="<?= today() ?>" value="<?= e($g['dob'] ?? '') ?>"></div></div>
      <div class="field"><label>Address</label><input name="address" value="<?= e($g['address']) ?>"></div>
<?php echo edit_dialog('dlg-guardian', 'Edit guardian details', ob_get_clean()); } ?>
  <div class="stack">
    <div class="card"><h2>Children</h2><?php foreach ($kids as $k): ?><div class="row between" style="padding:6px 0;border-bottom:1px solid var(--line)"><a href="<?= url('app/pupils/' . $k['id']) ?>"><?= e($k['first_name'] . ' ' . $k['last_name']) ?></a><span class="small muted"><?= e($k['class_name']) ?> · <?= e($k['relation']) ?><?= $k['is_primary'] ? ' · primary' : '' ?></span><?php if (can('fin.view')): ?><span class="small"><?= ghs(Finance::balance((int) $k['id'])) ?></span><?php endif; ?></div><?php endforeach; ?></div>
    <div class="card"><h2>Portal account</h2><?php if ($portal): ?><dl class="kv"><dt>Username</dt><dd><?= e($portal['username']) ?></dd><dt>Status</dt><dd><?= pill($portal['active'] ? 'Active' : 'Suspended') ?></dd><dt>Last login</dt><dd><?= fdt($portal['last_login']) ?></dd><dt>Must change password</dt><dd><?= $portal['must_change'] ? 'Yes' : 'No' ?></dd></dl><?php else: ?><p class="muted">No portal account yet.</p><?php endif; ?></div>
  </div>
</div>

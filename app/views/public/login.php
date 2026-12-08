<?php
/* Sign-in — the specification's #login screen: black-to-green hero with the gold 3D school name,
   and the sign-in card. In demo mode the role buttons fill the form (assets/js/app.js). */
$demo = [['admin', 'Super Admin'], ['proprietor', 'Proprietor'], ['head', 'Headteacher'], ['coordinator', 'Academic Coordinator'], ['office', 'School Administrator'], ['teacher', 'Class Teacher (Primary 4)'], ['maths', 'Subject Teacher (Maths)'], ['bursar', 'Bursar'], ['accountant', 'Accountant'], ['nurse', 'School Nurse'], ['welfare', 'Welfare / Safeguarding'], ['librarian', 'Librarian'], ['transport', 'Transport Officer'], ['auditor', 'Auditor (read-only)'], ['0244000001', 'Parent', 'parent123'], ['pupil', 'Pupil (JHS)', 'pupil123']];
?><!DOCTYPE html>
<html lang="en-GH">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · <?= e(school('school_name')) ?> · GH-SCHOOL360</title>
<meta name="robots" content="noindex"><meta name="theme-color" content="#7a142a">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<script src="<?= asset('js/theme.js') ?>"></script>
<link rel="stylesheet" href="<?= asset('css/spec.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div id="login">
  <section class="hero">
    <a href="<?= url('') ?>"><img class="crestbig" src="<?= asset('img/crest.svg') ?>" alt="School crest — back to the website"></a>
    <div class="school3d"><?= e(school('school_name')) ?></div>
    <p style="font-style:italic;color:var(--gold);margin:6px 0 18px">“<?= e(school('motto')) ?>”</p>
    <p><b style="color:#fff">GH-SCHOOL360</b> — one place for admissions, pupil records, attendance, assessment, report cards, school fees in Ghana cedis, parent communication, health and welfare for Creche through JHS 3.</p>
    <div class="lvl"><?php foreach (['Creche', 'Nursery 1–2', 'KG 1–2', 'Primary 1–6', 'JHS 1–3'] as $x): ?><span><?= $x ?></span><?php endforeach; ?></div>
    <p style="margin-top:26px;font-size:12px;color:#9b978a"><?= e(school('address')) ?>, <?= e(school('region')) ?> · <?= e(school('phone')) ?></p>
    <div class="kente" style="position:absolute;left:0;right:0;bottom:0"></div>
  </section>
  <section class="formside"><div class="lcard card">
    <h2 style="margin:0 0 4px">Sign in</h2><p class="sub">Use your school account — staff, parents and JHS pupils.</p>
    <?php foreach (take_flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div><?php endforeach; ?>
    <?php if ($err): ?><div class="alert alert-error" role="alert"><?= e($err) ?></div><?php endif; ?>
    <form method="post" id="lf">
      <?= csrf_field() ?>
      <div class="fld"><label for="username">Username or phone</label><input class="inp" id="username" name="username" autocomplete="username" required autofocus value="<?= e(input('username', '')) ?>"></div>
      <div class="fld" style="margin-top:10px"><label for="password">Password</label><input class="inp" id="password" name="password" type="password" autocomplete="current-password" required></div>
      <button class="btn pri" style="width:100%;justify-content:center;margin-top:14px">Sign in</button>
    </form>
    <p class="small muted" style="margin-top:12px">Parents: your username is the phone number the school has on file. Forgotten password? Call the school office to reset it.</p>
    <?php if (cfg('demo_mode')): ?>
    <details style="margin-top:16px" open><summary style="cursor:pointer;font-weight:600">Demo accounts (password: <code>school123</code>)</summary>
      <div class="demo-roles"><?php foreach ($demo as $d): ?><button type="button" data-demo-u="<?= e($d[0]) ?>" data-demo-p="<?= e($d[2] ?? 'school123') ?>"><b><?= e($d[1]) ?></b><br><small style="color:var(--muted)"><?= e($d[0]) ?><?= isset($d[2]) ? ' · ' . e($d[2]) : '' ?></small></button><?php endforeach; ?></div>
    </details>
    <?php endif; ?>
    <div class="row" style="margin-top:14px;font-size:12px"><a href="<?= url('verify') ?>">Verify a report card</a><span class="sp"></span><a href="<?= url('') ?>">← School website</a></div>
  </div></section>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

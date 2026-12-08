<?php
/* Public website frame — the specification's header cylinder (.hbar) carrying the crest, the
   gold 3D school name and pill navigation; black kente footer. */
$u = current_user();
$here = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), strlen(cfg('base_path'))), '/');
$nav = ['/' => 'Home', '/about' => 'About', '/academics' => 'Academics', '/admissions' => 'Admissions', '/fees' => 'Fees', '/news' => 'News', '/calendar' => 'Calendar', '/contact' => 'Contact'];
?><!DOCTYPE html>
<html lang="en-GH">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? '') ? $title . ' · ' : '') ?><?= e(school('school_name', 'GH-SCHOOL360')) ?></title>
<meta name="description" content="<?= e($meta ?? school('school_name') . ' — ' . school('motto') . '. Creche to JHS in ' . school('district') . ', ' . school('region') . '.') ?>">
<meta name="theme-color" content="#7a142a">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<script src="<?= asset('js/theme.js') ?>"></script>
<link rel="stylesheet" href="<?= asset('css/spec.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="site">
<a class="skip" href="#main">Skip to content</a>
<header class="site-top" id="top"><div class="kente"></div><div class="bar"><div class="hbar">
  <a class="site-brand" href="<?= url('') ?>"><img src="<?= asset('img/crest.svg') ?>" alt="School crest"><span><span class="school3d"><?= e(school('school_name')) ?></span><small>“<?= e(school('motto')) ?>”</small></span></a>
  <button class="hpill round nav-toggle" type="button" data-toggle="#site-nav" aria-expanded="false" aria-controls="site-nav" aria-label="Menu">☰</button>
  <nav class="site-nav" id="site-nav" aria-label="Main">
    <?php foreach ($nav as $p => $l): ?><a href="<?= url(ltrim($p, '/')) ?>"<?= $here === $p || ($p !== '/' && str_starts_with($here, $p)) ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
    <?php if ($u): ?>
      <a class="btn pri" href="<?= url(is_staff_role($u['role']) ? 'app' : 'portal') ?>"><?= is_staff_role($u['role']) ? 'Staff app' : 'My portal' ?></a>
    <?php else: ?>
      <a class="btn pri" href="<?= url('login') ?>">Portal login</a>
    <?php endif; ?>
  </nav>
</div></div>
<?php if (cfg('demo_mode')): ?><div class="demo-strip">🧪 Demonstration site — all pupils, parents, staff and payments are fictitious.</div><?php endif; ?>
</header>
<main id="main">
<?php $fl = take_flashes(); if ($fl): ?><div class="wrap" style="padding-top:16px"><?php foreach ($fl as $f): ?><div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['msg']) ?></div><?php endforeach; ?></div><?php endif; ?>
<?= $content ?>
</main>
<footer class="site-f"><div class="kente"></div>
  <div class="wrap grid g4">
    <div><h4><?= e(school('school_short')) ?></h4><p><?= e(school('address')) ?><br><?= e(school('district')) ?>, <?= e(school('region')) ?><br>GhanaPost GPS: <?= e(school('gps')) ?></p></div>
    <div><h4>Contact</h4><ul><li>☎ <?= e(school('phone')) ?></li><li>✉ <a href="mailto:<?= e(school('email')) ?>"><?= e(school('email')) ?></a></li><li>Mon–Fri, 7:00am – 4:30pm</li></ul></div>
    <div><h4>Parents</h4><ul><li><a href="<?= url('apply') ?>">Apply online</a></li><li><a href="<?= url('apply/status') ?>">Track an application</a></li><li><a href="<?= url('login') ?>">Parent portal</a></li><li><a href="<?= url('verify') ?>">Verify a report card</a></li></ul></div>
    <div><h4>School</h4><ul><li><a href="<?= url('about') ?>">About us</a></li><li><a href="<?= url('calendar') ?>">Term calendar</a></li><li><a href="<?= url('privacy') ?>">Privacy notice</a></li><li><a href="<?= url('login') ?>">Staff login</a></li></ul></div>
  </div>
  <div class="wrap small" style="margin-top:24px;border-top:1px solid #333;padding-top:14px">© <?= date('Y') ?> <?= e(school('school_name')) ?> · Powered by <b style="color:var(--gold)">GH-SCHOOL360</b> · Personal data handled under Ghana’s Data Protection Act, 2012 (Act 843).</div>
</footer>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

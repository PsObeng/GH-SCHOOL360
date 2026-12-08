<?php
/* Staff app shell — markup follows the specification's App.render(): sidebar with brand and
   pill navigation, a header "cylinder" with term pill, LCD clock, school name, channel lights,
   appearance, presence, bell and account menu. */
$u = current_user();
$here = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), strlen(cfg('base_path'))), '/');
$t = current_term();
$portal = isset($portalNav);           // the parent / pupil portal uses this same shell with its own menu
$badges = $portal ? [] : app_badges();
$unread = $portal ? 0 : ($badges['app/notifications'] ?? 0);
$online = presence($u);
$smsToday = (int) val("SELECT COUNT(*) FROM outbox WHERE channel='SMS' AND DATE(created_at)=CURDATE()");
$waToday = (int) val("SELECT COUNT(*) FROM outbox WHERE channel='WhatsApp' AND DATE(created_at)=CURDATE()");
$smsWait = can('com.view') ? (int) val("SELECT COUNT(*) FROM messages WHERE channel='SMS' AND status='Awaiting Approval'") : 0;
// each module page opens with the specification's row of KPI cylinders, under its title
// only on a page the user was allowed to open (a refusal is served as 403); a tab that leads with its own
// stat rows replaces them (the specification's statsFirst), so the view sets $GLOBALS['skip_page_kpis']
if (http_response_code() === 200 && preg_match('#^/app/([a-z]+)$#', $here, $km)) $content = after_page_head($content, empty($GLOBALS['skip_page_kpis']) ? page_kpis($km[1]) : '', in_array($km[1], RANGE_PAGES, true) ? range_card() : '');
if (http_response_code() === 200) $content = add_dialog_buttons($content);
$years = $t ? rows('SELECT y.id, y.name, (SELECT GROUP_CONCAT(CONCAT_WS("|", tm.name, tm.start_date, tm.end_date, tm.id) ORDER BY tm.start_date SEPARATOR ";") FROM terms tm WHERE tm.year_id=y.id) terms FROM academic_years y ORDER BY y.start_date DESC LIMIT 3') : [];
?><!DOCTYPE html>
<html lang="en-GH">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title ?? 'Dashboard') ?> · <?= e(school('school_short')) ?> · GH-SCHOOL360</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#7a142a">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<script src="<?= asset('js/theme.js') ?>"></script>
<link rel="stylesheet" href="<?= asset('css/spec.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<a class="skip" href="#view">Skip to content</a>
<div id="app"><aside id="side" aria-label="Main navigation">
  <div class="brand"><a href="<?= url($portal ? 'portal' : 'app') ?>"><img class="logo" src="<?= asset('img/crest.svg') ?>" alt="School crest"></a><div><b class="bname" data-sv="school_name"><?= e(school('school_name')) ?></b><small class="proj">GH-SCHOOL360</small></div>
    <button class="sideclose" id="sideX" type="button" aria-label="Close menu" title="Close menu">✕</button></div>
  <nav id="nav">
    <?php foreach ($portal ? $portalNav : app_nav() as $group => $items): if (!$items) continue; ?>
      <div class="grp"><?= e($group) ?></div>
      <?php foreach ($items as [$path, $label, $icon]): $cur = $here === '/' . $path || (!in_array($path, ['app', 'portal'], true) && str_starts_with($here, '/' . $path . '/')); ?>
        <a href="<?= url($path) ?>"<?= $cur ? ' class="on" aria-current="page"' : '' ?>><span class="ic" aria-hidden="true"><?= $icon ?></span><span class="lb"><?= e($label) ?></span><?php if (!empty($badges[$path])): ?><span class="cnt"><?= (int) $badges[$path] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="foot">Server-hosted · shared securely with your staff<br>v1.0 · <?= e($t ? $t['year_name'] . ' ' . $t['name'] : 'No current term') ?></div>
</aside>
<div id="main"><header id="top"><div class="kente"></div><div class="bar"><div class="hbar">
  <div class="side-l">
    <button class="hpill round menu" id="menuBtn" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="side">☰</button>
    <div class="termwrap">
      <button class="termpill" id="termBtn" type="button" aria-haspopup="true" aria-expanded="false" title="Academic year and term"><span class="dot"></span><span class="tp-txt"><b><?= e($t['name'] ?? 'No term') ?></b><small><?= e($t['year_name'] ?? '') ?></small></span><span class="cv">▾</span></button>
      <div class="termmenu" id="termMenu" hidden>
        <?php foreach ($years as $y): ?><div class="ty"><?= e($y['name']) ?><?= $t && (int) $y['id'] === (int) $t['year_id'] ? ' <span class="badge b-ok">current year</span>' : '' ?></div>
          <?php foreach (array_filter(explode(';', (string) $y['terms'])) as $tr): [$tn, $ts, $te, $tid] = array_pad(explode('|', $tr), 4, ''); ?>
          <div class="ti<?= $t && (int) $tid === (int) $t['id'] ? ' on' : '' ?>"><span><b><?= e($tn) ?></b><small><?= fdate($ts) ?> – <?= fdate($te) ?></small></span><span><?= $t && (int) $tid === (int) $t['id'] ? '<span class="badge b-ok">current</span>' : '' ?></span></div>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <div class="tf"><small>Registers, marks and payments are always saved to the current term.</small><?php if (can('set.edit')): ?><a class="btn sm" href="<?= url('app/settings?tab=calendar') ?>">Manage terms</a><?php endif; ?></div>
      </div>
    </div>
    <div class="hpill clock lcd" aria-live="off"><span class="lcdw"><span class="ghost" aria-hidden="true">88:88:88</span><b id="clkT"><?= date('H') ?><i>:</i><?= date('i') ?><i>:</i><?= date('s') ?></b></span><small id="clkD"><?= date('l, j F Y') ?></small></div>
  </div>
  <div class="titleblock hpill name lcd"><div class="school3d"><span class="full" data-sv="school_name"><?= e(school('school_name')) ?></span><span class="short" data-sv="school_short"><?= e(school('school_short')) ?></span></div><div class="motto">“<span data-sv="motto"><?= e(school('motto')) ?></span>” · <span data-sv="address"><?= e(school('address')) ?></span></div></div>
  <div class="side-r">
    <?php if (can('com.view')): ?>
    <div class="wrap-ch"><a class="hpill chpill sms" href="<?= url('app/communication') ?>" title="SMS — <?= $smsToday ?> today<?= $smsWait ? ", $smsWait awaiting approval" : '' ?>"><span class="chico">✉</span><span class="un"><b><?= $smsToday ?></b><small>SMS</small></span><?php if ($smsWait): ?><i class="chbad"><?= $smsWait > 9 ? '9+' : $smsWait ?></i><?php endif; ?></a></div>
    <div class="wrap-ch"><a class="hpill chpill wa<?= $waToday ? '' : ' offline' ?>" href="<?= url('app/communication') ?>" title="WhatsApp — <?= $waToday ?> today"><span class="chico">🟢</span><span class="un"><b><?= $waToday ?></b><small>WhatsApp</small></span></a></div>
    <?php endif; ?>
    <button class="hpill round" id="skinBtn" type="button" title="Appearance" aria-label="Appearance" data-appearance>🎨</button>
    <?php if (!$portal): ?><div class="wrap-on"><span class="hpill who onpill flat" title="People on the system in the last 5 minutes"><span class="dotl"></span><span class="un"><b><?= $online ?></b><small>online</small></span></span></div><?php endif; ?>
    <?php if (!$portal): ?><a class="hpill round<?= $unread ? ' ringing' : '' ?>" id="bellBtn" href="<?= url('app/notifications') ?>" title="Notifications" aria-label="Notifications (<?= $unread ?> unread)"><span class="bellic" aria-hidden="true">📣</span><span id="bellCnt"><?= $unread ? '<span class="badge b-bad">' . $unread . '</span>' : '' ?></span></a><?php endif; ?>
    <div class="userwrap">
      <button class="hpill who" id="userBtn" type="button" aria-haspopup="true" aria-expanded="false" title="<?= e($u['name'] . ' · ' . role_name($u['role'])) ?>" aria-label="Account: <?= e($u['name']) ?>"><img class="av" src="<?= e(avatar_uri($u['name'], null, 'u' . $u['id'])) ?>" alt=""><span class="un"><?= two_lines($u['name']) ?></span><span class="cv">▾</span></button>
      <div class="usermenu" id="userMenu" hidden>
        <div class="uhead"><b><?= e($u['name']) ?></b><small><?= e(role_name($u['role'])) ?></small></div>
        <button class="ua" type="button" data-appearance>◐ Appearance</button>
        <a class="ua" href="<?= url('account/password') ?>">🔑 Change password</a>
        <a class="ua" href="<?= url('') ?>">🌐 School website</a>
        <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="ua">⎋ Log out</button></form>
      </div>
    </div>
  </div>
</div></div>
<?php if (cfg('demo_mode')): ?><div class="termbanner noprint">🧪 <b>Demo data</b> — <?= $portal ? 'payments use the MoMo sandbox; no money moves' : 'SMS go to the outbox only · MoMo uses the sandbox' ?> · all names and numbers are fictitious.</div><?php endif; ?>
</header><main id="view" tabindex="-1">
  <?php foreach (take_flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"<?= $f['type'] === 'ok' ? ' data-auto' : '' ?>><?= e($f['msg']) ?></div><?php endforeach; ?>
  <?= $content ?>
</main></div></div>
<?php require __DIR__ . '/_appearance.php'; ?>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/tables.js') ?>"></script>
</body>
</html>

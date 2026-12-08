<?php
/* Parent / pupil portal — the specification gives families the same shell as staff (sidebar,
   header cylinder, term pill, LCD clock, account menu) with a short menu of their own. */
$pu = current_user();
$isPupil = $pu && $pu['role'] === 'pupil';
$kidsNav = [];
foreach ($pu ? portal_pupils($pu) : [] as $k) $kidsNav[] = ['portal/child/' . $k['id'], $k['first_name'] . ' ' . $k['last_name'], $k['sex'] === 'F' ? '👧' : '👦'];
$portalNav = [
    'Overview' => $isPupil ? array_map(fn($k) => [$k[0], 'My learning', '🎒'], $kidsNav) : array_merge([['portal', 'My children', '👨‍👩‍👧']], $kidsNav),
    'School' => [['calendar', 'Term calendar', '🗓'], ['news', 'News & notices', '📰'], ['', 'School website', '🌐']],
    'Account' => [['account/password', 'Change password', '🔑']],
];
require __DIR__ . '/app.php';

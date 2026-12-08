<?php
/* Identity cards — the specification's IDCard: drawn in millimetres at CR80 size (85.6 × 54 mm),
   front and back. Pupils: wine portrait panel, flag rule, cream record. Staff: green spine,
   light header, photo on the right. No photographs are stored, so the frame shows initials. */
$bars = function (string $n): string {
    $h = 7; $out = '';
    foreach (str_split($n) as $ch) { $c = ord($ch); for ($k = 0; $k < 3; $k++) { $h = ($h * 31 + $c + $k) % 97; $out .= '<i style="width:' . ((1 + ($h % 3)) * .18) . 'mm"></i><i class="sp" style="width:' . ((1 + (($h >> 2) % 2)) * .18) . 'mm"></i>'; } }
    return '<div class="pvc-bar">' . $out . '</div><div class="pvc-barn">' . e($n) . '</div>';
};
$sec = fn($l) => '<div class="pvc-sec">' . e($l) . '</div>';
$people = fn(array $l) => '<ul class="pvc-gl' . (count($l) < 2 ? ' one' : '') . '">' . implode('', array_map(fn($p) => '<li><b>' . e($p[0]) . '</b><span>' . e($p[1]) . '</span><em>' . e($p[2] ?: '—') . '</em></li>', array_slice($l, 0, 2))) . '</ul>';
$kv = fn(array $l) => '<ul class="pvc-kv">' . implode('', array_map(fn($r) => '<li><span>' . e($r[0]) . '</span><b>' . e($r[1] ?: '—') . '</b></li>', $l)) . '</ul>';
$rules = fn(array $l) => '<ol class="pvc-ol">' . implode('', array_map(fn($r) => '<li>' . e($r) . '</li>', $l)) . '</ol>';
$sign = fn($a, $b) => '<div class="pvc-sign"><div><i></i><span>' . e($a) . '</span></div><div><i></i><span>' . e($b) . '</span></div></div>';
$crest = asset('img/crest.svg');
$sname = school('school_name'); $addr = school('address'); $motto = school('motto') ? '“' . school('motto') . '”' : '';
?>
<p class="noprint" style="text-align:center;color:#555;margin:0 0 6px"><?= count($list) ?> card<?= count($list) === 1 ? '' : 's' ?> · <?= e($year) ?> · each side prints on its own card-sized page</p>
<div class="pvcwrap pvcpage">
<?php foreach ($list as $x): $name = trim(($kind === 'staff' ? ($x['title'] ? $x['title'] . ' ' : '') : '') . $x['first_name'] . ' ' . $x['last_name']); $ini = initials($x['first_name'] . ' ' . $x['last_name']); $ph = avatar_uri($x['first_name'] . ' ' . $x['last_name'], $x['sex'] ?? null, ($kind === 'staff' ? 's' : 'p') . $x['id']); ?>
<?php if ($kind === 'staff'):
    $role = preg_replace('/^Subject\s+Teacher\s*[—–-]\s*/iu', 'Teacher — ', (string) ($x['job_title'] ?: 'Staff'));
    $rows = [['Staff no.', $x['staff_no']], ['Dept', $x['dept']], ['NTC licence', $x['ntc_licence'] ?: 'Not held'], ['Valid', $year]];
    $cardBack = $sec('In an emergency') . $people([['Emergency contact', 'Kept by HR', phone_fmt(school('phone'))], [$name, 'Bearer', phone_fmt($x['phone'] ?? '')]])
        . $sec('Professional') . $kv([['Role', $x['job_title']], ['NTC licence', $x['ntc_licence'] ? $x['ntc_licence'] . ' · exp ' . fdate($x['licence_expiry']) : 'Not held'], ['SSNIT', $x['ssnit_no'] ? 'Registered' : 'Not recorded'], ['Employment', $x['employment'] . ($x['classes'] ? ' · ' . $x['classes'] : '')]])
        . $sec('Conditions of use') . $rules(['Property of the school; must be worn on the premises and produced on request.', 'Valid for ' . $year . ' while the bearer is in service. Not transferable.', 'Report loss to the School Administrator at once; return it on exit.'])
        . $sign('Headteacher', 'Bearer'); ?>
  <div class="pvcbox"><span class="pvcside">Front</span><div class="pvc stf">
    <div class="stf-body"><div class="stf-spine"><b>Staff</b><i></i></div>
    <div class="stf-main">
      <div class="stf-top"><div class="stf-col">
        <div class="pvc-flag"></div>
        <div class="stf-h"><img src="<?= $crest ?>" alt=""><div class="stf-ht"><div class="stf-nm pvc-nm"><?= e($sname) ?></div><div class="stf-ad"><?= e($addr) ?></div></div></div>
        <div class="stf-b">
          <div class="stf-pn"><?= e($name) ?></div>
          <div class="stf-row">
            <div class="stf-f"><span class="stf-role"><?= e($role) ?></span>
              <dl class="pvc-dl"><?php foreach ($rows as [$k, $v]): ?><dt><?= e($k) ?></dt><dd><?= e($v ?: '—') ?></dd><?php endforeach; ?></dl></div>
            <img class="stf-ph" src="<?= e($ph) ?>" alt="">
          </div>
        </div>
      </div></div>
      <div class="stf-ft"><div class="stf-bc"><?= $bars($x['staff_no']) ?></div><span class="stf-mot"><?= e($motto) ?></span></div>
    </div><div class="stf-edge"></div></div></div></div>
  <div class="pvcbox"><span class="pvcside">Back</span><div class="pvc stf">
    <div class="pvc-h pvc-h2"><img src="<?= $crest ?>" alt=""><span class="pvc-tag">Staff identity card</span></div>
    <div class="pvc-bk"><?= $cardBack ?></div></div></div>
<?php else:
    $blood = $x['blood_group'] ?? '';
    $alert = implode(' · ', array_filter([$x['conditions'] ?? '', ($x['allergies'] ?? '') ? 'Allergy: ' . $x['allergies'] : '']));
    $rows = [['Pupil no.', $x['pupil_no']], ['House', $x['house'] ?: '—'], ['Valid', $year]];
    $gs = array_map(fn($g) => [trim(($g['title'] ? $g['title'] . ' ' : '') . $g['first_name'] . ' ' . $g['last_name']), $g['relation'] . ($g['is_primary'] ? ' · primary' : ''), phone_fmt($g['phone'])], $x['guardians']);
    $cardBack = $sec('Emergency contacts') . ($gs ? $people($gs) : '<p style="font-size:2.2mm;margin:0">No guardian contact on record.</p>')
        . $sec('School') . $kv([['Phone', school('phone')], ['Email', school('email')], ['GhanaPost', school('gps')], ['Transport', $x['route'] ? trim(explode('—', $x['route'])[0]) : 'Not on school bus']])
        . $sec('Conditions of use') . $rules(['Property of the school; must be produced on request and is not transferable.', 'Valid for the ' . $year . ' academic year only.', 'Report loss to the school office at once; if found, please return it there.'])
        . $sign('Headteacher', 'Pupil / guardian'); ?>
  <div class="pvcbox"><span class="pvcside">Front</span><div class="pvc pup">
    <div class="pup-side"><img class="crest" src="<?= $crest ?>" alt="">
      <div class="pup-pw"><img class="pup-ph" src="<?= e($ph) ?>" alt=""><span class="pup-cls"><?= e($x['class_name']) ?></span><?php if ($blood): ?><span class="pup-blood"><?= e($blood) ?></span><?php endif; ?></div>
      <span class="pup-tag">PUPIL</span></div>
    <div class="pup-rule"></div>
    <div class="pup-main">
      <div class="pup-head"><div class="pup-nm"><?= e($sname) ?></div><div class="pup-ad"><?= e($addr) ?></div></div>
      <div class="pup-pn pvc-pn"><?= e($name) ?></div>
      <dl class="pvc-dl"><?php foreach ($rows as [$k, $v]): ?><dt><?= e($k) ?></dt><dd><?= e($v ?: '—') ?></dd><?php endforeach; ?></dl>
      <?php if ($alert): ?><div class="pup-alert"><b>⚠ Alert</b><span><?= e($alert) ?></span></div><?php else: ?><div class="pup-alert ok"><b>✔ Health</b><span>No known allergies</span></div><?php endif; ?>
      <div class="pup-bw"><?= $bars($x['pupil_no']) ?><div class="pup-mot"><?= e($motto) ?></div></div>
    </div></div></div>
  <div class="pvcbox"><span class="pvcside">Back</span><div class="pvc pup bk">
    <div class="pvc-h pvc-h2"><img src="<?= $crest ?>" alt=""><span class="pvc-tag">Pupil identity card</span></div>
    <div class="pvc-flag"></div>
    <div class="pvc-bk"><?= $cardBack ?></div></div></div>
<?php endif; ?>
<?php endforeach; ?>
<?php if (!$list): ?><p>No records.</p><?php endif; ?>
</div>

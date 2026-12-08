<?php
/* Dashboard — the specification's Pages.dashboard: a greeting, eight stat cylinders (the rest folded
   under "Show N more indicators"), the page window, a strip of today's facts, one flow of cards the
   browser balances into columns (.dash) — each card with a window of its own and its numbers one
   click away — and, last, the tickers of new pupils, money received and who still owes. */
$h = (int) date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
$WL = fn($w) => dash_wl($w);
$pn = fn($r) => e($r['first_name'] . ' ' . $r['last_name']);

$side = []; $main = [];

/* ---------- side: what is waiting, who is celebrating, a teacher's own day ---------- */
$side['wait'] = dash_card('⏳ Waiting on you',
    dash_tiles(array_map(fn($a) => ['chip' => e($a[3]), 'big' => (string) $a[0], 'title' => e($a[1]), 'href' => url($a[2]), 'color' => 'var(--red)'], $appr), ['cols' => 4, 'inline' => true, 'empty' => 'Nothing raised in this window is waiting on you.']),
    ['rng' => 'approvals', 'note' => 'Raised ' . e($WL($wA)) . '.', 'id' => 'waiting']);

if (isset($bdays)) {
    $side['bday'] = dash_card('🎂 Birthdays',
        dash_tiles(array_map(fn($r) => ['chip' => $r['days'] === 0 ? 'today' : e(fdate($r['on'], 'd M Y')), 'chipCls' => $r['days'] === 0 ? 'b-warn' : 'b-info', 'title' => e($r['name']), 'meta' => e((string) $r['where']) . ' · turns ' . $r['turns'], 'href' => url('app/birthdays')], array_slice($bdays, 0, 12)), ['empty' => 'No birthdays in this window.']),
        ['rng' => 'bdays', 'note' => ($wB['own'] ? e($WL($wB)) : 'The next 7 days') . ' · ' . count($bdays) . ' in all. <a href="' . url('app/birthdays') . '">Open Birthdays</a>']);
}

if (isset($tt)) {
    $side['tt'] = dash_card('📅 My timetable',
        $tt['rows'] ? '<ul class="list pills">' . implode('', array_map(fn($l) => '<li><span class="badge">' . e($l['period']) . '</span><b>' . e($l['subject']) . '</b><span class="sp"></span>' . e($l['class_name']) . '</li>', $tt['rows'])) . '</ul>' : dash_empty('No lessons scheduled that day.'),
        ['rng' => 'myTT', 'note' => fdate($tt['day'], 'D') . ' ' . fdate($tt['day'], 'd M Y') . ' — the window’s end date picks the day shown.']);
    $side['cls'] = dash_card('✅ My classes',
        '<ul class="list pills">' . (implode('', array_map(fn($c) => '<li><b>' . e($c['name']) . '</b>' . ((int) $c['teacher_id'] === (int) $u['staff_id'] ? ' <span class="badge b-info">Class teacher</span>' : '') . '<span class="sp"></span>' . $c['size'] . ' pupils '
            . (is_school_day($myCls['day']) ? ($c['reg'] ? '<span class="badge b-ok">Register taken</span>' : ($myCls['day'] === today() ? '<a class="btn sm pri" href="' . url('app/attendance?class=' . $c['id']) . '">Take register</a>' : '<span class="badge b-bad">No register</span>')) : '<span class="badge">Not a school day</span>') . '</li>', $myCls['rows'])) ?: '<li>No classes assigned.</li>') . '</ul>',
        ['rng' => 'myCls', 'note' => 'Register status on ' . fdate($myCls['day'], 'd M Y') . '.']);
    $side['hw'] = dash_card('📝 Homework due',
        $hw['rows'] ? '<ul class="list pills">' . implode('', array_map(fn($x) => '<li><b>' . e($x['title']) . '</b><span class="sp"></span>' . e($x['class_name']) . ' · due ' . fdate($x['due_on'], 'd M Y') . '</li>', $hw['rows'])) . '</ul><a href="' . url('app/lessons') . '" class="btn sm">Lesson plans &amp; homework</a>' : dash_empty('No homework due in this window.'),
        ['rng' => 'myHw', 'note' => $hw['w']['own'] ? 'Due ' . e($WL($hw['w'])) . '.' : 'Everything still to come.']);
}

/* ---------- main: the charts ---------- */
if (isset($trend)) {
    $tw = $trend['w']; $tr = $trend['rows'];
    $vals = array_map(fn($r) => (float) $r['pct'], $tr);
    $last = $vals ? end($vals) : null;
    $avg = $vals ? round(array_sum($vals) / count($vals), 1) : null;
    $mine = $scope !== null;
    $main[] = dash_card($mine ? 'My classes — trend' : 'Attendance trend',
        '<div class="hero"><span class="hv">' . ($last === null ? '—' : $last . '%') . '</span><span class="hs">' . ($mine ? 'latest register across your classes' : 'latest register · ' . ($avg === null ? '—' : $avg . '%') . ' average over these ' . count($tr) . ' school days') . '</span></div>'
        . (count($tr) > 1 ? dash_line([['Attendance', $vals, 'var(--c1)']], array_map(fn($r) => substr($r['rdate'], 5), $tr), ['max' => 100, 'min' => max(0, floor((min(100, ...$vals) - 4) / 5) * 5), 'suffix' => '%', 'dec' => 1]) : dash_empty('No submitted registers in this window.')),
        ['rng' => $tw['id'], 'note' => ($mine ? 'From the registers you have submitted' : 'Share of marked pupils present or late, from submitted registers') . ' · ' . e($WL($tw)) . '.',
         'drill' => [['Date', '#Attendance'], array_map(fn($r) => [fdate($r['rdate'], 'd M Y'), $r['pct'] . '%'], array_reverse($tr))]]);

    $cw = $classAtt['w']; $cr = $classAtt['rows'];
    $main[] = dash_card($mine ? 'My classes' : 'Class attendance',
        $cr ? dash_meter(array_map(fn($x) => [$x['name'], (float) $x['pct'], $x['pct'] . '%', (float) $x['pct'] < $th ? 'var(--c5)' : 'var(--c1)'], $cr), $th) : dash_empty('No submitted registers in this window.'),
        ['rng' => $cw['id'], 'note' => $mine ? e($WL($cw)) . ' · the marker sits at the school\'s ' . $th . '% concern line.' : 'Weakest first, ' . e($WL($cw)) . '. The marker sits at the school\'s ' . $th . '% concern line; classes below it are shown in red and named on the row.',
         'drill' => [['Class', 'Class teacher', '#Marks', '#Attendance'], array_map(fn($x) => [e($x['name']), e($x['teacher']), $x['n'], $x['pct'] . '%'], $cr)]]);
}

if (isset($mix)) {
    $tot = array_sum($mix['rows']);
    $mr = []; foreach (DASH_STAGES as $st) if (!empty($mix['rows'][$st])) $mr[] = [$st, (int) $mix['rows'][$st], dash_stage_color($st)];
    $sx = array_column(rows("SELECT p.sex, COUNT(*) n FROM pupils p WHERE p.status='Active' GROUP BY p.sex"), 'n', 'sex');
    $sexes = '<p class="dash-sexes">👦 <b>' . (int) ($sx['M'] ?? 0) . '</b> boys · 👧 <b>' . (int) ($sx['F'] ?? 0) . '</b> girls</p>';
    $enrolMix = dash_card('Enrolment mix', $sexes . dash_donut($mr, number_format($tot), 'pupils'),
        ['rng' => 'enrolMix', 'note' => 'Share of the roll in each stage as at ' . fdate($mix['w']['to'], 'd M Y') . '.',
         'drill' => [['Stage', '#Pupils', '#Share'], array_map(fn($x) => [e($x[0]), $x[1], pct($x[1], $tot) . '%'], $mr)]]);

    $legend = '<div class="legend">' . implode('', array_map(fn($st) => '<span><i style="background:' . dash_stage_color($st) . '"></i>' . $st . '</span>', DASH_STAGES)) . '</div>';
    array_unshift($main, $enrolMix, dash_card('Pupils by level', dash_bar($levels['rows']) . $legend,
        ['rng' => 'enrolLevel', 'note' => 'The roll as at ' . fdate($levels['w']['to'], 'd M Y') . ' · KG = K1–K2 · B1–B6 = Primary 1–6 · B7–B9 = JHS 1–3. Every bar carries its count, so the stage colour is a grouping cue, not the only one.',
         'drill' => [['Level', '#Pupils'], array_map(fn($x) => [e($x[0]), $x[1]], $levels['rows'])]]));

    $yr = array_map(fn($y) => [$y['name'], (int) $y['n']], $years['rows']);
    $main[] = dash_card('Enrolment years', $yr ? dash_bar($yr, ['color' => 'var(--c4)']) : dash_empty('No academic year falls in this window.'),
        ['rng' => 'enrolYears', 'note' => 'Enrolment records per academic year, including pupils who later left' . ($years['w']['own'] ? ' · years overlapping ' . e($WL($years['w'])) : '') . '.',
         'drill' => [['Year', '#Enrolments'], array_map(fn($x) => [e($x[0]), $x[1]], $yr)]]);
}

if (isset($fee)) {
    $fb = array_sum(array_column($fee['rows'], 'b')); $fc = array_sum(array_column($fee['rows'], 'c'));
    $rate = pct($fc, $fb);
    $due = $fee['due'] === null ? '' : ($fee['due'] >= 0 ? ' · term fees due in ' . $fee['due'] . ' day(s)' : ' · term due date passed ' . (-$fee['due']) . ' day(s) ago');
    $sr = array_values(array_filter($fee['rows'], fn($x) => (int) $x['b'] > 0));
    $main[] = dash_card('Fee collection',
        '<div class="hero"><span class="hv">' . $rate . '%</span><span class="hs">' . e(ghs($fc)) . ' of ' . e(ghs($fb)) . ' billed' . $due . '</span></div>'
        . ($sr ? dash_meter(array_map(fn($x) => [$x['stage'], pct($x['c'], $x['b']), pct($x['c'], $x['b']) . '% of ₵' . number_format($x['b'] / 100, 2), dash_stage_color($x['stage'])], $sr), $rate) : dash_empty('No invoices dated in this window.')),
        ['rng' => 'feeColl', 'note' => 'Invoices dated ' . e($WL($fee['w'])) . ', each stage against what it was billed. The marker is the overall rate, so a stage behind the school shows at a glance.',
         'drill' => [['Stage', '#Billed', '#Collected', '#Rate'], array_map(fn($x) => [e($x['stage']), e(ghs($x['b'])), e(ghs($x['c'])), pct($x['c'], $x['b']) . '%'], $sr)]]);

    $main[] = dash_card('Money in and out',
        dash_line([['Fees received', $cash['inc'], 'var(--c1)'], ['Expenses', $cash['exp'], 'var(--c5)']], array_map(fn($m) => substr($m, 2), $cash['months']), ['money' => true]),
        ['rng' => 'cash', 'note' => '12 months to ' . fdate($cash['w']['to'], 'd M Y') . ' · both lines are Ghana cedis on one scale — receipts by payment date, expenses as recorded by finance. The window’s end date sets the last month shown.',
         'drill' => [['Month', '#Fees received', '#Expenses', '#Net'], array_reverse(array_map(fn($m, $i, $x) => [$m, e(ghs((int) round($i * 100))), e(ghs((int) round($x * 100))), e(ghs((int) round(($i - $x) * 100)))], $cash['months'], $cash['inc'], $cash['exp']))]]);

    if ($arrears['rows']) $main[] = dash_card('Arrears ageing', dash_bar(array_map(fn($b) => [$b[0], round($b[1] / 100), $b[3]], $arrears['rows']), ['money' => true]),
        ['rng' => 'arrears', 'note' => 'Outstanding cedis by the age of each pupil’s oldest unpaid invoice, aged as at ' . fdate($arrears['w']['to'], 'd M Y') . '. Older money is harder to collect.',
         'drill' => [['Age', '#Pupils', '#Outstanding'], array_map(fn($b) => [e($b[0]), $b[2], e(ghs($b[1]))], $arrears['rows'])]]);
}

/* ---------- side, continued: what is coming, and what is not clean ---------- */
if (isset($events)) {
    $ew = $events['w'];
    $side['events'] = dash_card($ew['own'] ? '🗓 Events' : '🗓 Upcoming events',
        dash_tiles(array_map(fn($ev) => ['chip' => e(fdate($ev['start_date'], 'd M Y')), 'chipCls' => $ev['kind'] === 'Holiday' ? 'b-bad' : 'b-info', 'title' => e($ev['title']), 'meta' => e($ev['venue'] ?: $ev['kind']), 'href' => url('app/events')], $events['rows']), ['empty' => $ew['own'] ? 'No events in this window.' : 'No upcoming events']),
        ['rng' => 'events', 'note' => $ew['own'] ? e($WL($ew)) : 'Everything still to come.']);
}
if (isset($dq)) {
    $qw = $dq['w'];
    $show = $dq['phone'] ? dash_drill('Pupils without a usable guardian number', ['Pupil', 'Class', 'Primary contact'], array_map(fn($p) => ['<a href="' . url('app/pupils/' . $p['id']) . '">' . $pn($p) . '</a> <small>' . e($p['pupil_no']) . '</small>', e((string) $p['class_name']), $p['g'] ? e(trim($p['g']['title'] . ' ' . $p['g']['first_name'] . ' ' . $p['g']['last_name']) . ' · ' . $p['g']['phone']) : '—'], $dq['phone']), 'wide') : '';
    $side['dq'] = dash_card('⚠ Data quality',
        ($dq['phone'] || $dq['gps'] || $dq['dob']) ? '<ul class="list pills">'
            . ($dq['phone'] ? '<li><b>' . count($dq['phone']) . '</b><span>pupils whose guardian has no usable number — SMS will fail</span><span class="sp"></span><button type="button" class="btn sm" data-dlg="' . $show . '">Show</button></li>' : '')
            . ($dq['gps'] ? '<li><b>' . $dq['gps'] . '</b><span>pupils with no GhanaPost GPS address</span></li>' : '')
            . ($dq['dob'] ? '<li><b>' . $dq['dob'] . '</b><span>records with no date of birth — no birthday greeting</span><span class="sp"></span><a class="btn sm" href="' . url('app/birthdays') . '">Open</a></li>' : '')
            . '</ul>' : dash_empty($qw['own'] ? 'Nothing missing among pupils admitted in this window.' : 'Every record is complete.'),
        ['rng' => 'dq', 'note' => $qw['own'] ? 'Pupils admitted ' . e($WL($qw)) . ' · ' . $dq['n'] . ' record(s).' : 'Every pupil on the roll.']);
}

/* the action lists, most important first, stand in the left of the top box beside the tickers; the charts flow below */
$flow = $main;

/* ---------- the tickers ---------- */
$cap = 24;
$more = fn(int $n, string $how = 'latest') => $n > $cap ? ' · showing the ' . $how . ' ' . $cap : '';
$ph = fn($r) => avatar_uri($r['first_name'] . ' ' . $r['last_name'], (string) ($r['sex'] ?? ''), 'p' . $r['id']);
$clsName = array_column(all_classes(false), 'name', 'id');
$bands = [];
if (isset($ticks['fresh'])) {
    $fr = $ticks['fresh'];
    $bands[] = dash_band('🎒 New pupils this term', count($fr) . ' admitted since ' . fdate($t['start_date'], 'd M Y') . $more(count($fr)), 'right',
        array_map(fn($p) => dash_tchip(['href' => url('app/pupils/' . $p['id']), 'photo' => $ph($p), 'name' => $p['first_name'] . ' ' . $p['last_name'], 'sub' => $p['class_name'] . ' · ' . $p['pupil_no'], 'val' => 'Admitted ' . e(fdate($p['admitted_on'], 'd M Y')), 'cls' => 'new', 'title' => $p['first_name'] . ' ' . $p['last_name'] . ' — open record']), array_slice($fr, 0, $cap)));
}
if (isset($ticks['week'])) {
    $band = fn(string $title, array $rows, string $dir, string $note, string $empty = 'Nothing to show yet') => dash_band($title,
        count($rows) . ' receipts · ' . dash_money(array_sum(array_column($rows, 'amount_p'))) . ($note ? ' · ' . $note : '') . $more(count($rows)), $dir,
        array_map(fn($r) => dash_tchip(['href' => url('app/pupils/' . $r['id']), 'photo' => $ph($r), 'name' => $r['first_name'] . ' ' . $r['last_name'], 'sub' => $r['receipt_no'] . ' · ' . $r['method'], 'val' => '<i class="pd">' . e(dash_money($r['amount_p'])) . '</i> <em>' . e(fdate($r['pay_date'], 'd M Y')) . '</em>', 'cls' => 'paid']), array_slice($rows, 0, $cap)), $empty);
    $mon = date('Y-m-d', strtotime('monday this week', strtotime(today())));
    $bands[] = $band('💵 Fees paid this week', $ticks['week'], 'left', 'since Monday', 'No payments recorded since Monday ' . fdate($mon, 'd M Y'));
    $bands[] = $band('📆 Fees paid this month', $ticks['month'], 'right', '');
    $bands[] = $band('📚 Fees paid this term', $ticks['term'], 'left', term_name((int) $t['id']));
    $ow = $ticks['owe'];
    $bands[] = dash_band('⏳ Owing fees this term', count($ow) . ' pupils · ' . dash_money(array_sum(array_column($ow, 'balance'))) . ' outstanding' . $more(count($ow), 'highest'), 'right',
        array_map(fn($x) => dash_tchip(['href' => url('app/pupils/' . $x['id']), 'photo' => $ph($x), 'name' => $x['first_name'] . ' ' . $x['last_name'], 'sub' => ($clsName[$x['class_id']] ?? '') . ' · ' . $x['pupil_no'], 'val' => '<i class="od">' . e(dash_money($x['balance'])) . '</i> <em>outstanding</em>', 'cls' => 'owing']), array_slice($ow, 0, $cap)));
}

/* every box in one list, most important first: Waiting on you, the tickers (kept whole), Upcoming events,
   the other action lists, the charts, Birthdays. app.js lays them into columns, each box into the shorter
   column, and stretches the last box of each column so the columns end level — no holes between boxes. */
$items = [];
if (isset($side['wait'])) $items[] = $side['wait'];
if ($bands) $items[] = '<div class="ticks dash-ticks">' . implode('', $bands) . '</div>';
foreach (['events', 'cls', 'tt', 'hw', 'dq'] as $k) if (isset($side[$k])) $items[] = $side[$k];
$items = array_merge($items, $flow);
if (isset($side['bday'])) $items[] = $side['bday'];
$hero = array_slice($cards, 0, 8); $rest = array_slice($cards, 8);
?>
<div class="phead"><h1 class="pg"><?= e($greet) ?>, <?= e(implode(' ', array_slice(explode(' ', $u['name']), 0, 2))) ?></h1><span class="sub"><?= e($t ? term_name((int) $t['id']) : 'No current term') ?> · <?= e(school('school_name')) ?> · data shown within your access scope</span><span class="sp"></span><div class="row noprint"></div></div>

<?= kpi_row($hero, 'kgrid krow k8 stickrow') ?>

<?= dash_picker() ?>

<div class="tstrip noprint"><?php foreach ($strip as [$p, $i, $txt]): ?><span class="ti <?= $p ?>"><i><?= $i ?></i><?= $txt ?></span><?php endforeach; ?></div>

<?php if ($rest): ?><details style="margin:-2px 0 16px"><summary style="cursor:pointer;font-weight:600;color:var(--muted)">Show <?= count($rest) ?> more indicator<?= count($rest) === 1 ? '' : 's' ?></summary><?= kpi_row($rest, 'kgrid', 99, 'margin-top:10px') ?></details><?php endif; ?>

<div class="dash" data-masonry><?= implode('', $items) ?></div>


<?= dash_dialogs() ?>

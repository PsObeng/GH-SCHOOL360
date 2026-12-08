<?php
declare(strict_types=1);

/* The dashboard's date windows and chart pieces, ported from the specification's Pages.dashboard
   and UI.bar / UI.line / UI.meter / UI.donut / UI.tiles / UI.chartCard / UI.cardRng.

   One page window (the picker under the stat cards, "This term" by default) and, on each card, a
   window of its own ("Page" by default) so one card can be asked a different question without
   disturbing the rest. Both are remembered for the session. Facts that are only true right now
   (registers today, who is at post) stay pinned to today. */

const DASH_STAGES = ['Creche', 'Nursery', 'KG', 'Primary', 'JHS'];

function dash_stage_color(string $st): string
{
    $i = array_search($st, DASH_STAGES, true);
    return 'var(--c' . (($i === false ? 0 : $i) + 1) . ')';
}

/** key => [label, from, to]; every window ends no later than today, as in the specification. */
function dash_presets(): array
{
    static $p = null;
    if ($p !== null) return $p;
    $t = today(); $add = fn(int $n) => date('Y-m-d', strtotime("$t $n days"));
    $term = current_term();
    $ts = $term['start_date'] ?? $t; $te = $term['end_date'] ?? $t;
    $yr = row('SELECT start_date FROM academic_years WHERE id=?', [current_year_id()]);
    $m0 = date('Y-m-01', strtotime($t)); $pm = date('Y-m-01', strtotime("$m0 -1 month"));
    return $p = [
        'term' => ['This term', $ts, $t < $te ? $t : $te],
        'today' => ['Today', $t, $t],
        'last7' => ['Last 7 days', $add(-6), $t],
        'last14' => ['Last 14 days', $add(-13), $t],
        'last30' => ['Last 30 days', $add(-29), $t],
        'thism' => ['This month', $m0, $t],
        'lastm' => ['Last month', $pm, date('Y-m-t', strtotime($pm))],
        'year' => ['This academic year', $yr['start_date'] ?? $ts, $t],
    ];
}

/** Read a preset / custom pair into a stored window, or null when it says nothing usable. */
function dash_read(string $q, $f, $t): ?array
{
    if ($q === 'custom') {
        if (!rng_date_ok($f) && !rng_date_ok($t)) return null;
        if (!rng_date_ok($f)) $f = $t;
        if (!rng_date_ok($t)) $t = $f;
        if ($f > $t) [$f, $t] = [$t, $f];
        return ['q' => 'custom', 'from' => $f, 'to' => $t];
    }
    return isset(dash_presets()[$q]) ? ['q' => $q] : null;
}

function dash_resolve(array $s): array
{
    $p = dash_presets();
    if (($s['q'] ?? '') === 'custom' && rng_date_ok($s['from'] ?? null) && rng_date_ok($s['to'] ?? null)) return $s;
    $q = isset($p[$s['q'] ?? '']) ? $s['q'] : 'term';
    return ['q' => $q, 'from' => $p[$q][1], 'to' => $p[$q][2]];
}

/** The page window: GET dq / df / dt change it. */
function dash_page(): array
{
    static $w = null;
    if ($w !== null) return $w;
    if (isset($_GET['dq'])) {
        $s = dash_read((string) $_GET['dq'], $_GET['df'] ?? '', $_GET['dt'] ?? '');
        if ($s) $_SESSION['dwin'] = $s;
    }
    return $w = dash_resolve($_SESSION['dwin'] ?? ['q' => 'term']);
}

/** One card's window: GET cw=<card> with cq / cf / ct change it; "page" hands it back to the page. */
function dash_win(string $id): array
{
    if (isset($_GET['cw']) && $_GET['cw'] === $id && isset($_GET['cq'])) {
        $q = (string) $_GET['cq'];
        if ($q === 'page') unset($_SESSION['dcw'][$id]);
        elseif ($s = dash_read($q, $_GET['cf'] ?? '', $_GET['ct'] ?? '')) $_SESSION['dcw'][$id] = $s;
    }
    if (isset($_SESSION['dcw'][$id])) return ['id' => $id, 'own' => true] + dash_resolve($_SESSION['dcw'][$id]);
    $p = dash_page();
    return ['id' => $id, 'own' => false, 'q' => 'page', 'from' => $p['from'], 'to' => $p['to']];
}

/** "07 Dec 2026" or "01 Sep 2026 → 07 Dec 2026". */
function dash_wl(array $w): string
{
    return $w['from'] === $w['to'] ? fdate($w['from'], 'd M Y') : fdate($w['from'], 'd M Y') . ' → ' . fdate($w['to'], 'd M Y');
}

/** SQL condition: a DATE / DATETIME column inside a window (dates are validated). */
function dash_in(string $col, array $w): string
{
    return "($col >= '{$w['from']}' AND $col < '" . date('Y-m-d', strtotime($w['to'] . ' +1 day')) . "')";
}

function dash_days(string $a, string $b): int
{
    return (int) (new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->format('%r%a');
}

/** Cedis for a stat cylinder: no space after the sign, as the specification writes it there. */
function dash_money($p): string { return str_replace("GH₵\u{00A0}", 'GH₵', ghs($p)); }

/** The page picker, directly beneath the stat cards (the specification's pickerHtml). */
function dash_picker(): string
{
    $w = dash_page();
    $opts = '';
    foreach (dash_presets() as $k => $p) $opts .= '<option value="' . $k . '"' . ($k === $w['q'] ? ' selected' : '') . '>' . e($p[0]) . '</option>';
    $opts .= '<option value="custom"' . ($w['q'] === 'custom' ? ' selected' : '') . '>Custom range…</option>';
    return '<form method="get" class="card rngcard noprint" aria-label="Date window">'
        . '<div class="row fsrow rngbar">'
        . '<div class="fld"><label for="dsQ">Show</label><select class="inp" id="dsQ" name="dq" data-autosubmit>' . $opts . '</select></div>'
        . '<div class="fld"><label for="dsF">From</label><input type="date" class="inp" id="dsF" name="df" value="' . e($w['from']) . '" data-custom="dsQ"></div>'
        . '<div class="fld"><label for="dsT">To</label><input type="date" class="inp" id="dsT" name="dt" value="' . e($w['to']) . '" data-custom="dsQ"></div>'
        . '<span class="sp"></span><span class="selnote">Showing ' . e(dash_wl($w)) . '</span>'
        . '<noscript><button class="btn sm">Apply</button></noscript>'
        . '</div></form>';
}

/** A card's own window, carried on its heading line (UI.cardRng). */
function dash_card_rng(string $id): string
{
    $w = dash_win($id);
    $short = ['This term' => 'Term', 'Last 7 days' => '7 days', 'Last 14 days' => '14 days', 'Last 30 days' => '30 days', 'This academic year' => 'Year'];
    $sid = 'cq-' . $id;
    $opts = '<option value="page"' . ($w['q'] === 'page' ? ' selected' : '') . '>Page</option>';
    foreach (dash_presets() as $k => $p) $opts .= '<option value="' . $k . '"' . ($k === $w['q'] ? ' selected' : '') . '>' . e($short[$p[0]] ?? $p[0]) . '</option>';
    $opts .= '<option value="custom"' . ($w['q'] === 'custom' ? ' selected' : '') . '>Custom…</option>';
    return '<form method="get" class="cardrng" data-cr="' . e($id) . '"><input type="hidden" name="cw" value="' . e($id) . '">'
        . '<select class="inp" name="cq" id="' . $sid . '" data-autosubmit title="Date window for this card" aria-label="Date window for this card">' . $opts . '</select>'
        . '<input type="date" class="inp" name="cf" value="' . e($w['from']) . '" data-custom="' . $sid . '" title="From" aria-label="From">'
        . '<span class="dash">–</span>'
        . '<input type="date" class="inp" name="ct" value="' . e($w['to']) . '" data-custom="' . $sid . '" title="To" aria-label="To">'
        . '<noscript><button class="btn sm">Go</button></noscript></form>';
}

/* ---------- "the numbers behind this chart": one dialog per card, written out at the end ---------- */

function dash_drill(string $title, array $cols, array $rows, string $size = ''): string
{
    static $n = 0;
    $id = 'dd' . (++$n);
    $h = '<table class="t"><thead><tr>';
    foreach ($cols as $c) $h .= '<th' . (str_starts_with($c, '#') ? ' class="n"' : '') . '>' . e(ltrim($c, '#')) . '</th>';
    $h .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr>';
        foreach (array_values($r) as $i => $v) $h .= '<td' . (str_starts_with($cols[$i] ?? '', '#') ? ' class="n"' : '') . '>' . $v . '</td>';
        $h .= '</tr>';
    }
    if (!$rows) $h .= '<tr><td colspan="' . count($cols) . '" class="empty">Nothing to show.</td></tr>';
    $h .= '</tbody></table>';
    $GLOBALS['dash_dlgs'][] = '<div class="dlg" id="' . $id . '" hidden role="dialog" aria-modal="true" aria-labelledby="' . $id . '-t">'
        . '<div class="box' . ($size ? ' ' . $size : '') . '"><div class="mh"><b id="' . $id . '-t">' . e($title) . '</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div>'
        . '<div class="mb">' . $h . '</div>'
        . '<div class="mf"><button type="button" class="btn" data-print-dlg>🖨 Print</button><button type="button" class="btn pri" data-dlg-close>Close</button></div></div></div>';
    return $id;
}

function dash_dialogs(): string { return implode('', $GLOBALS['dash_dlgs'] ?? []); }

/**
 * A chart in a card (UI.chartCard). $o: rng => card id (puts the window on the heading),
 * note => small print under the body (HTML), drill => [cols, rows] for the ▦ numbers button, id => element id.
 */
function dash_card(string $title, string $body, array $o = []): string
{
    $btn = '';
    if (!empty($o['drill'])) {
        $did = dash_drill(strip_tags($title), $o['drill'][0], $o['drill'][1], $o['drill'][2] ?? '');
        $btn = '<button type="button" class="btn sm ghost numsbtn" data-dlg="' . $did . '" title="See the numbers behind this chart" aria-label="See the numbers behind this chart">' . (!empty($o['rng']) ? '▦' : 'numbers') . '</button>';
    }
    $head = !empty($o['rng'])
        ? '<h3 class="hasrng plain" data-pilled="1"><span class="h3pill bar"><span class="h3t">' . $title . '</span><span class="sp"></span>' . dash_card_rng($o['rng']) . $btn . '</span></h3>'
        : '<h3>' . $title . ($btn ? '<span class="sp"></span>' . $btn : '') . '</h3>';
    return '<div class="card"' . (!empty($o['id']) ? ' id="' . e($o['id']) . '"' : '') . '>' . $head . $body
        . (!empty($o['note']) ? '<small style="color:var(--muted);display:block;margin-top:8px">' . $o['note'] . '</small>' : '') . '</div>';
}

function dash_empty(string $msg): string { return '<div class="empty">' . $msg . '</div>'; }

function dash_num($v, int $d = 0): string { return number_format((float) $v, $d); }

/** Small cards for a short list (UI.tiles). Items: chip, chipCls, big, title, meta, href, color — all HTML. */
function dash_tiles(array $items, array $o = []): string
{
    if (!$items) return dash_empty($o['empty'] ?? 'Nothing to show.');
    $h = '<div class="mtiles' . (!empty($o['wide']) ? ' w' : '') . (!empty($o['cols']) ? ' c' . $o['cols'] : '') . '">';
    foreach ($items as $t) {
        $in = (!empty($t['chip']) ? '<span class="mchip ' . ($t['chipCls'] ?? '') . '">' . $t['chip'] . '</span>' : '')
            . (!empty($t['big']) ? '<b class="mbig">' . $t['big'] . '</b>' : '')
            . '<b class="mttl">' . $t['title'] . '</b>' . (!empty($t['meta']) ? '<small>' . $t['meta'] . '</small>' : '');
        $sty = !empty($t['color']) ? ' style="--kc:' . $t['color'] . '"' : '';
        $cls = 'mtile' . (!empty($o['inline']) ? ' ihead' : '');
        $h .= !empty($t['href']) ? '<a class="' . $cls . '"' . $sty . ' href="' . e($t['href']) . '">' . $in . '</a>' : '<div class="' . $cls . '"' . $sty . '>' . $in . '</div>';
    }
    return $h . '</div>';
}

/** Vertical bars, each carrying its figure (UI.bar). $data: [label, value, color?]; money values in cedis. */
function dash_bar(array $data, array $o = []): string
{
    if (!$data) return dash_empty('No data');
    $W = 600; $h = $o['h'] ?? 220; $pad = 34; $money = $o['money'] ?? false;
    $bw = ($W - $pad * 2) / count($data);
    $max = max(1, ...array_map(fn($d) => (float) $d[1], $data));
    $s = '<div class="chart"><svg viewBox="0 0 ' . $W . ' ' . $h . '" role="img">';
    foreach ([0, .25, .5, .75, 1] as $t) {
        $y = $h - 30 - $t * ($h - 50);
        $s .= '<line x1="' . $pad . '" x2="' . ($W - 8) . '" y1="' . $y . '" y2="' . $y . '" stroke="currentColor" opacity=".08"/><text x="' . ($pad - 4) . '" y="' . ($y + 3) . '" font-size="9" text-anchor="end" fill="currentColor" opacity=".55">' . ($money ? dash_num($max * $t / 1000) . 'k' : dash_num($max * $t)) . '</text>';
    }
    foreach ($data as $i => $d) {
        $v = (float) $d[1]; $bh = $v / $max * ($h - 50); $x = $pad + $i * $bw + $bw * .15;
        $col = $d[2] ?? ($o['color'] ?? 'var(--c1)');
        $s .= '<g><title>' . e($d[0]) . ': ' . ($money ? e(ghs((int) round($v * 100))) : dash_num($v)) . '</title>'
            . '<rect x="' . round($x, 2) . '" y="' . round($h - 30 - $bh, 2) . '" width="' . round($bw * .7, 2) . '" height="' . round(max(0, $bh), 2) . '" rx="3" fill="' . $col . '"/>'
            . '<text x="' . round($x + $bw * .35, 2) . '" y="' . ($h - 14) . '" font-size="' . (count($data) > 10 ? 8 : 10) . '" text-anchor="middle" fill="currentColor" opacity=".75">' . e($d[0]) . '</text>'
            . '<text x="' . round($x + $bw * .35, 2) . '" y="' . round($h - 34 - $bh, 2) . '" font-size="9" text-anchor="middle" fill="currentColor" opacity=".8">' . ($money ? dash_num($v / 1000, 1) . 'k' : dash_num($v)) . '</text></g>';
    }
    return $s . '</svg></div>';
}

/** Lines over time (UI.line). $series: [name, values[], color]; $o: h, max, min, suffix, money, dec. */
function dash_line(array $series, array $labels, array $o = []): string
{
    if (!$labels) return dash_empty('No data');
    $W = 600; $h = $o['h'] ?? 220; $pl = 38; $pr = 12; $top = 12; $bot = 30;
    $money = $o['money'] ?? false; $suffix = $o['suffix'] ?? ''; $dec = $o['dec'] ?? 0;
    $all = []; foreach ($series as $s) foreach ($s[1] as $v) if ($v !== null) $all[] = (float) $v;
    $mx = $o['max'] ?? max(1, ...($all ?: [1]));
    $mn = min($o['min'] ?? 0, $mx - 1);
    $n = count($labels);
    $X = fn($i) => $pl + ($n === 1 ? ($W - $pl - $pr) / 2 : $i * ($W - $pl - $pr) / ($n - 1));
    $Y = fn($v) => $top + (1 - ($v - $mn) / ($mx - $mn)) * ($h - $top - $bot);
    $at = fn($t) => $mn + ($mx - $mn) * $t;
    $tick = fn($t) => $money ? dash_num($at($t) / 1000) . 'k' : dash_num($at($t), ($mx - $mn) < 10 ? 1 : 0);
    $fmt = fn($v) => $v === null ? '—' : ($money ? ghs((int) round($v * 100)) : dash_num($v, $dec) . $suffix);
    $step = (int) ceil($n / 10);
    $name = implode(' and ', array_column($series, 0));
    $s = '<div class="chart"><svg viewBox="0 0 ' . $W . ' ' . $h . '" role="img" aria-label="' . e($name) . ' over time">';
    foreach ([0, .5, 1] as $t) {
        $y = round($Y($at($t)), 2);
        $s .= '<line x1="' . $pl . '" x2="' . ($W - $pr) . '" y1="' . $y . '" y2="' . $y . '" stroke="var(--cgrid)" stroke-width="1"/><text x="' . ($pl - 5) . '" y="' . ($y + 3) . '" font-size="9" text-anchor="end" fill="currentColor" opacity=".6">' . $tick($t) . e($suffix) . '</text>';
    }
    foreach ($labels as $i => $l) if ($i % $step === 0) $s .= '<text x="' . round($X($i), 2) . '" y="' . ($h - 11) . '" font-size="9" text-anchor="middle" fill="currentColor" opacity=".65">' . e($l) . '</text>';
    foreach ($series as $sr) {
        $pts = [];
        foreach ($sr[1] as $i => $v) if ($v !== null) $pts[] = number_format($X($i), 1, '.', '') . ',' . number_format($Y((float) $v), 1, '.', '');
        $s .= '<polyline fill="none" stroke="' . $sr[2] . '" stroke-width="2" stroke-linejoin="round" points="' . implode(' ', $pts) . '"/>';
    }
    $cw = ($W - $pl - $pr) / max(1, $n);
    foreach ($labels as $i => $l) {
        $tip = $l; foreach ($series as $sr) $tip .= ' · ' . $sr[0] . ': ' . $fmt($sr[1][$i] ?? null);
        $s .= '<rect x="' . number_format($X($i) - $cw / 2, 1, '.', '') . '" y="' . $top . '" width="' . number_format($cw, 1, '.', '') . '" height="' . ($h - $top - $bot) . '" fill="transparent"><title>' . e($tip) . '</title></rect>';
    }
    $s .= '</svg>';
    if (count($series) > 1) {
        $s .= '<div class="legend">';
        foreach ($series as $sr) $s .= '<span><i style="background:' . $sr[2] . '"></i>' . e($sr[0]) . '</span>';
        $s .= '</div>';
    }
    return $s . '</div>';
}

/** Labelled progress meters (UI.meter). Rows: [label, pct, text, color]; $markAt draws the concern line. */
function dash_meter(array $rows, ?float $markAt = null): string
{
    if (!$rows) return dash_empty('No data');
    $h = '';
    foreach ($rows as $i => [$label, $pct, $text, $col]) {
        $p = max(0, min(100, (float) $pct));
        $h .= '<div class="meter"><span title="' . e($label) . '">' . e($label) . '</span>'
            . '<div class="track" title="' . e($label) . ': ' . $p . '%"><div class="fill" style="width:' . $p . '%;background:' . $col . '"></div>'
            . ($markAt !== null ? '<i class="mk" style="left:' . max(0, min(100, $markAt)) . '%"></i>' : '') . '</div>'
            . '<b>' . e($text) . '</b></div>';
    }
    return $h;
}

/** Part-to-whole ring with a legend beside it (UI.donut). $data: [label, value, color]. */
function dash_donut(array $data, string $center = '', string $sub = ''): string
{
    $rows = array_values(array_filter($data, fn($d) => $d[1] > 0));
    usort($rows, fn($a, $b) => $b[1] <=> $a[1]);
    $tot = array_sum(array_column($rows, 1));
    if (!$tot) return dash_empty('No data');
    $r = 60; $cx = 80; $cy = 80; $gap = 2 / $r; $a = -M_PI / 2; $arcs = '';
    foreach ($rows as $d) {
        $ang = $d[1] / $tot * M_PI * 2;
        if (count($rows) === 1) { $arcs .= '<circle cx="80" cy="80" r="60" fill="none" stroke="' . $d[2] . '" stroke-width="20"/>'; break; }
        $a0 = $a + $gap / 2; $a1 = $a + $ang - $gap / 2; $a += $ang;
        $arcs .= '<path d="M' . number_format($cx + $r * cos($a0), 2, '.', '') . ' ' . number_format($cy + $r * sin($a0), 2, '.', '') . ' A60 60 0 ' . (($a1 - $a0) > M_PI ? 1 : 0) . ' 1 ' . number_format($cx + $r * cos($a1), 2, '.', '') . ' ' . number_format($cy + $r * sin($a1), 2, '.', '')
            . '" fill="none" stroke="' . $d[2] . '" stroke-width="20" stroke-linecap="butt"><title>' . e($d[0]) . ': ' . dash_num($d[1]) . ' (' . pct($d[1], $tot, 0) . '%)</title></path>';
    }
    $h = '<div class="row" style="gap:16px;align-items:center;flex-wrap:wrap"><svg viewBox="0 0 160 160" width="170" height="170" role="img" aria-label="' . e($center ?: 'Breakdown') . '">' . $arcs
        . '<text x="80" y="' . ($sub ? 80 : 85) . '" text-anchor="middle" font-size="19" font-weight="800" fill="currentColor">' . e($center ?: dash_num($tot)) . '</text>'
        . ($sub ? '<text x="80" y="95" text-anchor="middle" font-size="9" fill="currentColor" opacity=".6">' . e($sub) . '</text>' : '') . '</svg>'
        . '<div class="legend" style="flex-direction:column;gap:5px;align-items:flex-start">';
    foreach ($rows as $d) $h .= '<span><i style="background:' . $d[2] . '"></i>' . e($d[0]) . ' — <b>' . dash_num($d[1]) . '</b> (' . pct($d[1], $tot, 0) . '%)</span>';
    return $h . '</div></div>';
}

/* ---------- the tickers under the cards (DashTick): photo chips gliding across ---------- */

function dash_tchip(array $o): string
{
    return '<a class="tchip' . (!empty($o['cls']) ? ' ' . $o['cls'] : '') . '" href="' . e($o['href']) . '" title="' . e($o['title'] ?? $o['name']) . '">'
        . '<span class="tchip-ph"><img src="' . $o['photo'] . '" alt="" loading="lazy"></span>'
        . '<span class="tchip-b"><b>' . e($o['name']) . '</b><small>' . e($o['sub']) . '</small>'
        . '<span class="tchip-v">' . $o['val'] . '</span></span></a>';
}

/** One band: title, its note, a direction and the chips (already capped). */
function dash_band(string $title, string $note, string $dir, array $chips, string $empty = 'Nothing to show yet'): string
{
    $head = fn($n) => '<div class="mqh bar"><span class="h3t">' . e($title) . '</span><span class="sp"></span><small class="mqnote">' . e($n) . '</small></div>';
    if (!$chips) return '<section class="mq quiet">' . $head($empty) . '</section>';
    $run = implode('', $chips);
    // the run is written twice so the loop never shows a seam; pace follows its length (≈48px a second)
    $secs = max(20, min(900, (int) round(count($chips) * 247 / 48)));
    return '<section class="mq go" data-dir="' . $dir . '">' . $head($note) . '<div class="mqv"><div class="mqt" style="--d:' . $secs . 's">' . $run . $run . '</div></div></section>';
}

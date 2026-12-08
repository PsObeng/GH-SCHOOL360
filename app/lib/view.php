<?php
/** Minimal view renderer with layouts, plus accessible SVG charts. */
function render(string $view, array $data = [], string $layout = 'public'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $view . '.php';
    $content = ob_get_clean();
    if ($layout === 'none') { echo $content; return; }
    require APP . '/views/layouts/' . $layout . '.php';
}

function not_found(string $msg = 'The page you are looking for does not exist or has moved.'): void
{
    http_response_code(404);
    $u = current_user();
    render('public/message', ['title' => 'Page not found', 'msg' => $msg], $u && is_staff_role($u['role']) ? 'app' : 'public');
    exit;
}

/** Run a service call; on DomainError flash the message and go back. */
function attempt(callable $fn, string $okMsg = '', string $fallback = 'app')
{
    try {
        $r = $fn();
        if ($okMsg) flash('ok', $okMsg);
        return $r;
    } catch (DomainError $e) {
        flash('error', $e->getMessage());
        back($fallback);
    }
}

const CHART_COLORS = ['#0a7d4a', '#d4a90a', '#a8367f', '#2f6fb0', '#CE1126'];

/** Bar chart (grouped). $series = [['name'=>..,'data'=>[..]]]. Includes a data-table fallback. */
function svg_bars(array $labels, array $series, array $opt = []): string
{
    $w = $opt['width'] ?? 640; $h = $opt['height'] ?? 220; $pl = 44; $pb = 30; $pt = 10;
    $money = $opt['money'] ?? false;
    $max = 0; foreach ($series as $s) foreach ($s['data'] as $v) $max = max($max, (float) $v);
    $max = $max <= 0 ? 1 : $max * 1.12;
    $n = max(1, count($labels)); $gw = ($w - $pl - 8) / $n; $k = max(1, count($series)); $bw = max(3, ($gw * 0.7) / $k);
    $fmt = fn($v) => $money ? ($v >= 100000 ? round($v / 1000) . 'k' : number_format($v)) : number_format($v, $v < 10 && $v != (int) $v ? 1 : 0);
    $svg = "<svg viewBox='0 0 $w $h' class='chart' role='img' aria-label='" . e($opt['title'] ?? 'Chart') . "'>";
    for ($g = 0; $g <= 4; $g++) {
        $y = $h - $pb - ($h - $pb - $pt) * $g / 4;
        $svg .= "<line x1='$pl' x2='" . ($w - 4) . "' y1='$y' y2='$y' class='grid'/><text x='" . ($pl - 6) . "' y='" . ($y + 4) . "' class='axis' text-anchor='end'>" . $fmt($max * $g / 4) . "</text>";
    }
    foreach ($labels as $i => $l) {
        foreach ($series as $si => $s) {
            $v = (float) ($s['data'][$i] ?? 0); $bh = ($h - $pb - $pt) * $v / $max;
            $x = $pl + $i * $gw + $gw * 0.15 + $si * $bw; $y = $h - $pb - $bh;
            $c = $s['color'] ?? CHART_COLORS[$si % 5];
            $svg .= "<rect x='" . round($x, 1) . "' y='" . round($y, 1) . "' width='" . round($bw - 1.5, 1) . "' height='" . round($bh, 1) . "' fill='$c' rx='2'><title>" . e($s['name'] . ' · ' . $l . ': ' . ($money ? 'GH₵ ' . number_format($v, 2) : $v)) . "</title></rect>";
        }
        $svg .= "<text x='" . round($pl + $i * $gw + $gw / 2, 1) . "' y='" . ($h - $pb + 16) . "' class='axis' text-anchor='middle'>" . e($l) . "</text>";
    }
    $svg .= '</svg>';
    if (count($series) > 1) {
        $svg .= '<div class="legend">';
        foreach ($series as $si => $s) $svg .= '<span><i style="background:' . ($s['color'] ?? CHART_COLORS[$si % 5]) . '"></i>' . e($s['name']) . '</span>';
        $svg .= '</div>';
    }
    return $svg;
}

/** Donut with legend; $parts = [label => value]. */
function svg_donut(array $parts, array $opt = []): string
{
    $tot = array_sum($parts); $r = 52; $c = 2 * M_PI * $r; $off = 0; $i = 0;
    $svg = "<div class='donut'><svg viewBox='0 0 140 140' role='img' aria-label='" . e($opt['title'] ?? 'Breakdown') . "'><circle cx='70' cy='70' r='$r' fill='none' stroke='var(--line)' stroke-width='18'/>";
    foreach ($parts as $label => $v) {
        if ($tot <= 0 || $v <= 0) { $i++; continue; }
        $len = $c * $v / $tot; $col = $opt['colors'][$i] ?? CHART_COLORS[$i % 5];
        $svg .= "<circle cx='70' cy='70' r='$r' fill='none' stroke='$col' stroke-width='18' stroke-dasharray='" . round($len, 2) . ' ' . round($c - $len, 2) . "' stroke-dashoffset='" . round(-$off, 2) . "' transform='rotate(-90 70 70)'><title>" . e($label . ': ' . $v) . "</title></circle>";
        $off += $len; $i++;
    }
    $center = $opt['center'] ?? number_format($tot);
    $svg .= "<text x='70' y='68' text-anchor='middle' class='dn-big'>" . e($center) . "</text><text x='70' y='86' text-anchor='middle' class='axis'>" . e($opt['sub'] ?? 'total') . "</text></svg><ul class='legend-list'>";
    $i = 0;
    foreach ($parts as $label => $v) { $svg .= '<li><i style="background:' . ($opt['colors'][$i] ?? CHART_COLORS[$i % 5]) . '"></i>' . e($label) . ' <b>' . e(number_format($v)) . '</b> <small>' . pct($v, $tot, 0) . '%</small></li>'; $i++; }
    return $svg . '</ul></div>';
}

function meter(float $pct, string $label = ''): string
{
    $p = max(0, min(100, $pct)); $cls = $p >= 85 ? 'ok' : ($p >= 60 ? 'warn' : 'bad');
    return '<div class="mbar ' . $cls . '" role="meter" aria-valuenow="' . $p . '" aria-valuemin="0" aria-valuemax="100" aria-label="' . e($label) . '"><span style="width:' . $p . '%"></span></div>';
}

/** Pupil chooser that works without JavaScript: a <select> grouped by class, with a type-to-filter box when JS is on. */
function pupil_select(string $name, $selected = '', string $id = '', bool $required = true): string
{
    static $list = null;
    $list ??= rows("SELECT p.id, p.first_name, p.last_name, p.pupil_no, c.name AS class_name FROM pupils p JOIN classes c ON c.id=p.class_id JOIN levels l ON l.id=c.level_id WHERE p.status='Active' AND " . scope_sql('p.class_id') . " ORDER BY l.ord, c.stream, p.last_name, p.first_name");
    $id = $id ?: 'ps_' . preg_replace('/\W/', '', $name);
    $h = '<input type="search" class="pick-filter" data-filter-select="#' . $id . '" placeholder="Type to filter…" aria-label="Filter pupils" hidden>';
    $h .= '<select id="' . $id . '" name="' . e($name) . '"' . ($required ? ' required' : '') . '><option value="">— choose pupil —</option>';
    $grp = null;
    foreach ($list as $p) {
        if ($p['class_name'] !== $grp) { if ($grp !== null) $h .= '</optgroup>'; $grp = $p['class_name']; $h .= '<optgroup label="' . e($grp) . '">'; }
        $h .= '<option value="' . $p['id'] . '"' . ((string) $p['id'] === (string) $selected ? ' selected' : '') . '>' . e($p['last_name'] . ', ' . $p['first_name'] . ' · ' . $p['pupil_no']) . '</option>';
    }
    return $h . ($grp !== null ? '</optgroup>' : '') . '</select>';
}

/**
 * A record's header, as the specification draws a pupil or staff profile: "← back" link, then a card
 * holding the photo frame (initials — no photos are stored), the name, status pill(s), a gold
 * identity pill and a row of actions; $side sits at the right (e.g. siblings).
 */
function profile_head(array $o): string
{
    $o += ['back' => null, 'backLabel' => 'Back', 'initials' => '', 'pav' => '', 'female' => false, 'title' => '', 'badges' => '', 'idpill' => '', 'actions' => '', 'side' => '', 'after' => ''];
    $h = $o['back'] ? '<p class="noprint backlink"><a href="' . e(url($o['back'])) . '">← ' . e($o['backLabel']) . '</a></p>' : '';
    $h .= '<div class="card profhead"><div class="row phdr">';
    if ($o['pav'] !== '') $h .= '<img class="pbig" src="' . e($o['pav']) . '" alt="">';
    elseif ($o['initials'] !== '') $h .= '<span class="pbig ini' . ($o['female'] ? ' f' : '') . '">' . e($o['initials']) . '</span>';
    $h .= '<div style="flex:1;min-width:220px"><div class="phead"><h1 class="pg">' . e($o['title']) . '</h1><span class="sub">' . $o['badges']
        . ($o['idpill'] !== '' ? ' <span class="idpill">' . e($o['idpill']) . '</span>' : '') . '</span></div>';
    if ($o['actions'] !== '') $h .= '<div class="row phdr-act">' . $o['actions'] . '</div>';
    return $h . '</div>' . $o['side'] . '</div>' . $o['after'] . '</div>';
}

/* ---------- read-only details + Edit dialog (the specification's record pattern) ---------- */
/** A two-column key/value list. $pairs is [label => value-html]; null/'' shows a dash. A key starting with '*' spans the row. */
function kv_list(array $pairs): string
{
    $h = '<dl class="kv kv2">';
    foreach ($pairs as $k => $v) {
        $wide = $k !== '' && $k[0] === '*';
        $h .= '<dt' . ($wide ? ' class="w1"' : '') . '>' . e(ltrim($k, '*')) . '</dt><dd' . ($wide ? ' class="wide2"' : '') . '>' . (($v === null || $v === '') ? '<span class="muted">—</span>' : $v) . '</dd>';
    }
    return $h . '</dl>';
}

/** Button that opens an edit dialog. */
function edit_btn(string $id, string $label = '✎ Edit'): string
{
    return '<button type="button" class="btn sm" data-dlg="' . e($id) . '">' . e($label) . '</button>';
}

/** A modal dialog wrapping a POST form: header, scrolling body, Cancel / Save footer. */
function edit_dialog(string $id, string $title, string $body, string $action = '', string $submit = 'Save changes', string $size = '', string $attrs = '', string $add = ''): string
{
    return '<div class="dlg" id="' . e($id) . '" hidden role="dialog" aria-modal="true" aria-labelledby="' . e($id) . '-t"' . ($add !== '' ? ' data-add="' . e($add) . '"' : '') . '>'
        . '<form class="box' . ($size ? ' ' . e($size) : '') . '" method="post"' . ($action !== '' ? ' action="' . e($action) . '"' : '') . ($attrs !== '' ? ' ' . $attrs : '') . '>' . csrf_field()
        . '<div class="mh"><b id="' . e($id) . '-t">' . e($title) . '</b><button type="button" class="btn sm ghost dlgx" data-dlg-close aria-label="Close">✕</button></div>'
        . '<div class="mb">' . $body . '</div>'
        . '<div class="mf"><button type="button" class="btn" data-dlg-close>Cancel</button><button class="btn pri">' . e($submit) . '</button></div>'
        . '</form></div>';
}

/* ---------- person portraits (the specification's U.avatar) ----------
   A small drawn portrait for anyone without a photo: Ghana-colour backdrop chosen from the person's
   id, a face, hair by sex, a shirt and the initials — the same picture on lists, profiles and cards. */
function avatar_uri(string $name, ?string $sex, $seed = null): string
{
    static $cache = [];
    $k = (string) ($seed ?? $name) . '|' . $sex . '|' . $name;
    if (isset($cache[$k])) return $cache[$k];
    $pals = [['#006B3F', '#FCD116'], ['#CE1126', '#FCD116'], ['#1b1b1b', '#FCD116'], ['#7a3b00', '#ffe7a3'], ['#004d2d', '#ffffff'], ['#5b1020', '#ffd6db']];
    $h = 0; $s = (string) ($seed ?? $name);
    for ($i = 0, $n = strlen($s); $i < $n; $i++) $h = ($h * 31 + ord($s[$i])) & 0xFFFFFFFF;
    [$bg, $fg] = $pals[$h % 6]; $skin = ['#5a3a22', '#6b4429', '#7b4f2f', '#4a2f1b'][$h % 4];
    $hair = $sex === 'F'
        ? '<path d="M18 38c0-16 8-24 22-24s22 8 22 24c-3-8-9-12-22-12s-19 4-22 12z" fill="#1a1a1a"/><circle cx="40" cy="12" r="7" fill="#1a1a1a"/>'
        : '<path d="M22 32c0-12 7-18 18-18s18 6 18 18c-4-6-10-8-18-8s-14 2-18 8z" fill="#1a1a1a"/>';
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="' . $bg . '"/><circle cx="40" cy="36" r="17" fill="' . $skin . '"/>' . $hair
        . '<path d="M12 80c2-16 13-24 28-24s26 8 28 24z" fill="' . $fg . '"/><text x="40" y="76" font-size="11" text-anchor="middle" font-family="Arial" font-weight="700" fill="' . $bg . '">'
        . htmlspecialchars(initials($name), ENT_QUOTES | ENT_XML1) . '</text></svg>';
    if (count($cache) > 600) $cache = [];
    return $cache[$k] = 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
}

/** The portrait as an <img class="pav"> (a stored photo wins when there is one). */
function pav(string $name, ?string $sex, $seed = null, string $cls = 'pav', ?string $photo = null): string
{
    return '<img class="' . e($cls) . '" src="' . e($photo ?: avatar_uri($name, $sex, $seed)) . '" alt="" loading="lazy" decoding="async">';
}
